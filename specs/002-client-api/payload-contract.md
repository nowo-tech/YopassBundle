# Payload contract: how a client encrypts a share (envelope v1)

**Part of**: [`spec.md`](spec.md) (FR-YC-020 – FR-YC-024) · **Becomes**: `docs/PAYLOAD.md` in 2.5.0
**Derived from**: `src/Resources/assets/src/yopass-crypto.ts` (2.4.0, `libsodium-wrappers-sumo` 0.8.4),
`src/Resources/assets/src/yopass-share-url.ts`, `src/Controller/PublicShareController.php`,
`src/Security/ShareEncryptionService.php`
**Test vectors**: [`vectors/test-vectors.json`](vectors/test-vectors.json) — computed with php-sodium (PHP 8.4,
libsodium 1.0.22) by [`vectors/generate.php`](vectors/generate.php), and checked byte for byte with the bundle's own JS
library by [`vectors/check.mjs`](vectors/check.mjs) (all 4 identical).

A client that follows this document produces shares the bundle's reveal page opens, exactly as if the web page had
created them. The server never needs, receives or derives the key, the password or the plaintext.

## 1. Primitives

| Item | Value |
|---|---|
| Cipher | libsodium `crypto_secretbox_easy` = XSalsa20-Poly1305 |
| Key | 32 bytes (`crypto_secretbox_KEYBYTES`) |
| Nonce | 24 bytes (`crypto_secretbox_NONCEBYTES`), random per share (`randombytes_buf`) |
| MAC | 16 bytes (`crypto_secretbox_MACBYTES`), prefixed to the ciphertext by `_easy` |
| Key derivation (password mode) | libsodium `crypto_pwhash`, algorithm Argon2id v1.3 (`crypto_pwhash_ALG_ARGON2ID13`, which is `ALG_DEFAULT`, value 2) |
| Argon2id cost | `crypto_pwhash_OPSLIMIT_INTERACTIVE` = **2** passes, `crypto_pwhash_MEMLIMIT_INTERACTIVE` = **67 108 864** bytes (64 MiB), parallelism 1 (libsodium fixed), output 32 bytes |
| Salt | 16 bytes (`crypto_pwhash_SALTBYTES`), random per share |

Non-libsodium implementations: Argon2id with *t = 2*, *m = 65 536 KiB*, *p = 1*, version 0x13, tag length 32, no secret,
no associated data gives the same key as `crypto_pwhash` above.

## 2. Plaintext

The secret is wrapped in JSON before encryption, UTF-8 encoded:

```json
{"kind":"text","text":"<the secret>"}
```

- The web produces it with `JSON.stringify({kind: 'text', text})`: key order `kind`, `text`; no whitespace; `/` and
  non-ASCII characters **not** escaped. The reveal page uses `JSON.parse`, so any valid JSON object with `kind: "text"`
  and a string `text` reveals; matching the web byte for byte is recommended (PHP: `JSON_UNESCAPED_SLASHES |
  JSON_UNESCAPED_UNICODE`).
- The web trims nothing inside `text`; it refuses an empty (after trim) secret and more than `max_secret_chars` code
  points (`GET /options` → `limits.maxSecretChars`). Clients should apply the same checks: the server cannot.
- File payloads (`kind: "file"`) are not accepted by the client API v1.

## 3. Box

```
box_bytes = nonce (24) ‖ crypto_secretbox_easy(plaintext, nonce, key)   // = nonce ‖ MAC (16) ‖ cipher
box       = base64_standard_with_padding(box_bytes)
```

- **Base64 variant**: the standard alphabet (`A–Z a–z 0–9 + /`) **with** `=` padding — libsodium
  `sodium_base64_VARIANT_ORIGINAL`. No line breaks, no whitespace, no URL-safe characters.
- Decoded length = 24 + 16 + len(plaintext). The API refuses a box under 41 decoded bytes.

## 4. Key mode

1. `key = randombytes_buf(32)`.
2. Build the box (§3).
3. Send `{"mode": "key", "box": "<box>", …}` to `POST /shares`.
4. The server stores the envelope `{"v":1,"mode":"key","box":"<box>"}`.
5. The link is `<url from the answer>#decrypt_key=<key_b64url>` where
   `key_b64url = base64_urlsafe_no_padding(key)` — libsodium `sodium_base64_VARIANT_URLSAFE_NO_PADDING` (`-` and `_`
   instead of `+` and `/`, no `=`; always 43 characters for 32 bytes).
   The fragment is never sent to a server by browsers. Never put the key in the query string: legacy `?decrypt_key=`
   links are still read, but the server sees them before redirecting (`ShareKeyQueryRedirectListener`).

## 5. Password mode

1. `salt = randombytes_buf(16)`.
2. `key = crypto_pwhash(32, password_utf8, salt, OPSLIMIT_INTERACTIVE, MEMLIMIT_INTERACTIVE, ALG_ARGON2ID13)`.
   The password is the UTF-8 encoding of what the person typed, **without** Unicode normalisation and without trimming
   (the web passes the JS string as is; libsodium-wrappers encodes it as UTF-8). A client that normalises would derive
   another key for passwords with combining characters.
3. Build the box (§3) with that key.
4. Send `{"mode": "password", "salt": "<base64_standard_with_padding(salt)>", "box": "<box>", …}`. The salt is always
   24 characters (16 bytes, standard alphabet, `==` padding).
5. The server stores `{"v":1,"mode":"password","salt":"<salt>","box":"<box>"}`.
6. The link is the bare `url` (no fragment). The recipient types the password on the reveal page.

## 6. Envelope (what the server stores)

The client API builds it; clients do not send it. Exact bytes (`JSON.stringify` order, `/` not escaped):

```
{"v":1,"mode":"key","box":"<box>"}
{"v":1,"mode":"password","salt":"<salt>","box":"<box>"}
```

The reveal page reads `mode` from the stored envelope to show a key or a password input, then `POST /share/{id}/consume`
returns this string as `ciphertext`, and the browser decrypts it.

## 7. Decrypting (for tests and future clients)

1. Parse the envelope; `box_bytes = base64_standard_decode(box)`.
2. `nonce = box_bytes[0..24)`, `c = box_bytes[24..)`.
3. Key mode: `key = base64_urlsafe_no_padding_decode(fragment value)`. Password mode: derive as in §5 with the
   envelope's salt.
4. `plaintext = crypto_secretbox_open_easy(c, nonce, key)`; failure = wrong key or password.
5. `JSON.parse(plaintext).text`.

## 8. Test vectors

Fixed keys, nonces and salts so any implementation can reproduce them (real clients MUST use random ones).
Full data, hex dumps and the negative cases: [`vectors/test-vectors.json`](vectors/test-vectors.json).

### V1 `key-ascii`

| Field | Value |
|---|---|
| text | `correct horse battery staple` |
| plaintext | `{"kind":"text","text":"correct horse battery staple"}` (53 bytes) |
| key (hex) | `000102030405060708090a0b0c0d0e0f101112131415161718191a1b1c1d1e1f` |
| `#decrypt_key=` | `AAECAwQFBgcICQoLDA0ODxAREhMUFRYXGBkaGxwdHh8` |
| nonce (hex) | `404142434445464748494a4b4c4d4e4f5051525354555657` |
| box (93 bytes decoded) | `QEFCQ0RFRkdISUpLTE1OT1BRUlNUVVZXYbgSu5SwrNKx9GpZ6esONjE1PhBUNZkQ5C0UGRyrdtO6Uj4gT3l9q4unUK+araM8u0YadM7Vp3AtKW4AEYEuTvDYRk/a` |

### V2 `key-utf8`

| Field | Value |
|---|---|
| text | `pässwörd ✓ 🔐 a/b+c` |
| plaintext (hex) | `7b226b696e64223a2274657874222c2274657874223a2270c3a4737377c3b6726420e29c9320f09f949020612f622b63227d` |
| key (hex) | `a0a1a2a3a4a5a6a7a8a9aaabacadaeafb0b1b2b3b4b5b6b7b8b9babbbcbdbebf` |
| `#decrypt_key=` | `oKGio6SlpqeoqaqrrK2ur7CxsrO0tba3uLm6u7y9vr8` |
| nonce (hex) | `000102030405060708090a0b0c0d0e0f1011121314151617` |
| box (90 bytes decoded) | `AAECAwQFBgcICQoLDA0ODxAREhMUFRYX+B+XhqBr0sIozPH+7jaCJ/y83iG+W3NKXvCJEwUtUjZ9/IAV4X6u5wdIfrY/9G2nZNnm8aKcsgzzsm1LFThSeJ9j` |

### V3 `password-ascii`

| Field | Value |
|---|---|
| text | `db: s3cr3t` |
| password | `correct horse battery staple` |
| salt (hex / base64) | `101112131415161718191a1b1c1d1e1f` / `EBESExQVFhcYGRobHB0eHw==` |
| derived key (hex) | `0be384fb4d3f1fe71cd986af0ffd7652da210c2eb7528e4ec61d95b53e47aa0a` |
| nonce (hex) | `606162636465666768696a6b6c6d6e6f7071727374757677` |
| box (75 bytes decoded) | `YGFiY2RlZmdoaWprbG1ub3BxcnN0dXZ3Oj8O293nPqZF2fTNPMgi2rzU8mrJU8esfEq31qDeu0iCDyVTROZNPSks9Vtc60kA94zk` |
| envelope | `{"v":1,"mode":"password","salt":"EBESExQVFhcYGRobHB0eHw==","box":"YGFiY2RlZmdoaWprbG1ub3BxcnN0dXZ3Oj8O293nPqZF2fTNPMgi2rzU8mrJU8esfEq31qDeu0iCDyVTROZNPSks9Vtc60kA94zk"}` |

### V4 `password-utf8`

| Field | Value |
|---|---|
| text | `línea 1` LF `línea 2` (plaintext JSON escapes the line feed as `\n`) |
| password | `pässwörd` (UTF-8 hex `70c3a4737377c3b67264`, NFC) |
| salt (hex / base64) | `202122232425262728292a2b2c2d2e2f` / `ICEiIyQlJicoKSorLC0uLw==` |
| derived key (hex) | `f19885f6d26bb11e774ed4331a7b8000c3f40a7ded661d54787a621b22f2dd39` |
| nonce (hex) | `808182838485868788898a8b8c8d8e8f9091929394959697` |
| box (83 bytes decoded) | `gIGCg4SFhoeIiYqLjI2Oj5CRkpOUlZaXSE6ziaU1Yf3VUmpqrghnd29fkl27X4z+2pLLivjl3NrguqNL7a1Lik1fFjFD/XRQzNHIRn3cldrMmNY=` |

### Negative cases (the API answers `422 invalid_payload`)

`too-short` (39 bytes), `exactly-mac` (40 bytes: empty plaintext), `urlsafe-variant`, `no-padding`, `whitespace`
(a line break inside), `not-base64`, `salt-short` (15-byte salt). While writing this contract, PHP's
`base64_decode($s, true)` was found to **accept** `no-padding` and `whitespace`; `sodium_base642bin(…,
SODIUM_BASE64_VARIANT_ORIGINAL)` refuses both, so the API must use it (plus the canonical re-encode check).

### Reproducing

```bash
docker run --rm -v "$PWD/specs/002-client-api/vectors":/w -w /w php:8.4-cli-alpine php generate.php > test-vectors.json
docker run --rm -v "$PWD/specs/002-client-api/vectors":/w -w /w node:24-alpine \
  sh -c 'npm i --no-save libsodium-wrappers-sumo@0.8.4 >/dev/null && node check.mjs test-vectors.json'
# libsodium-wrappers-sumo 1.0.22: 4/4 vectors identical (opslimit 2, memlimit 67108864, alg default 2 = argon2id13 2)
```
