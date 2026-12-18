# Payload contract: the share envelope v1

**Part of**: [`spec.md`](spec.md) (FR-YC-020 – FR-YC-026) · **Becomes**: `docs/PAYLOAD.md` in 2.5.0
**Derived from** (2.4.0): `src/Resources/assets/src/yopass-crypto.ts` (`libsodium-wrappers-sumo` 0.8.4),
`yopass-create-controller.ts`, `share-reveal-controller.ts`, `yopass-share-url.ts`,
`src/Controller/PublicShareController.php`, `src/Security/ShareEncryptionService.php`
**Test vectors (release gate)**: [`tests/vectors/yopass-v1.json`](../../tests/vectors/yopass-v1.json), SHA-256
`d2825fd062dc14e52b886b43b1217c78143990682645064376bdee1b90ea2de9` at this commit — generated with php-sodium (PHP
8.4, libsodium 1.0.22) by [`vectors/generate.php`](vectors/generate.php) and checked byte for byte with the bundle's
own JS library by [`vectors/check.mjs`](vectors/check.mjs): 7 / 7 identical. **Verified independently with RustCrypto**
(`crypto_secretbox` 0.1.1, `argon2` 0.5.3 with `Params::new(65536, 2, 1, Some(32))`, `Algorithm::Argon2id`,
`Version::V0x13`), in both directions: 5 / 5 good vectors and 2 / 2 size vectors match, every invalid payload is
refused, and 6 / 6 Rust-sealed envelopes open with the bundle's JS (desktop client check, 2026-12-18).

A client that follows this document (in any language: the reference client is written in Rust) produces shares that
the bundle's reveal page opens exactly as if the web page had created them. The server never receives the key, the
password or the plaintext.

## 1. Layers

```
secret (text the person typed, trimmed)
  └─ plaintext  = UTF-8( JSON {"kind":"text","text":<secret>} )                    §3
      └─ box    = base64_std_padded( nonce(24) ‖ mac(16) ‖ cipher )                §4
          └─ envelope = JSON {"v":1,"mode":"key","box":…}                            §6
                     or JSON {"v":1,"mode":"password","salt":…,"box":…}
```

The **envelope string** is what the API's `payload` field carries and what the bundle stores as the share's
`ciphertext`. The reveal page reads `mode` from it before it asks for a key or a password.

## 2. Primitives (libsodium names)

| Use | Primitive | Parameters |
|---|---|---|
| Encryption | `crypto_secretbox_xsalsa20poly1305` through `crypto_secretbox_easy` (the default `crypto_secretbox_*` is this primitive) | key 32 bytes (`crypto_secretbox_KEYBYTES`), nonce 24 bytes (`crypto_secretbox_NONCEBYTES`), MAC 16 bytes (`crypto_secretbox_MACBYTES`) prefixed to the cipher text |
| Key derivation, password mode | `crypto_pwhash` with `crypto_pwhash_ALG_ARGON2ID13` (= `crypto_pwhash_ALG_DEFAULT`, value **2**), i.e. `crypto_pwhash_argon2id` | `opslimit` = `crypto_pwhash_OPSLIMIT_INTERACTIVE` = **2**; `memlimit` = `crypto_pwhash_MEMLIMIT_INTERACTIVE` = **67 108 864** bytes; output **32** bytes; salt **16** bytes (`crypto_pwhash_SALTBYTES`) |
| Randomness | `randombytes_buf` | fresh key (key mode), nonce and salt for every share |

Without libsodium: XSalsa20-Poly1305 as NaCl `secretbox` (the 16-byte Poly1305 tag first, then the XSalsa20 stream
XOR); Argon2id version 0x13, *t* = 2 passes, *m* = 65 536 KiB, *p* = 1 lane, tag length 32, no secret key, no
associated data. In Rust: verified with RustCrypto `crypto_secretbox` 0.1.1 (`XSalsa20Poly1305`) and `argon2` 0.5.3
(`Algorithm::Argon2id, Version::V0x13, Params::new(65536, 2, 1, Some(32))`): every vector of
`tests/vectors/yopass-v1.json` reproduces byte for byte, and Rust-sealed envelopes open with the bundle's JS.

**Pinned for v1**: any change of primitive, parameter, layout or encoding is a new envelope version (`"v":2`); the
bundle keeps reading v1.

## 3. Plaintext and its JSON

1. The secret is trimmed of leading and trailing white space (the web does `value.trim()` before it encrypts) and must
   not be empty; it holds at most `max_secret_chars` Unicode code points (`GET /options`). The server cannot check
   either: it never sees the text.
2. The plaintext is the UTF-8 encoding of **exactly** what `JSON.stringify({kind: "text", text})` writes:
   - members in this order: `kind`, then `text`; no white space anywhere;
   - in `text`: `"` → `\"`, `\` → `\\`, U+0008 → `\b`, U+0009 → `\t`, U+000A → `\n`, U+000C → `\f`, U+000D → `\r`,
     every other code point below U+0020 → `\u00XX` with **lower-case** hex (U+0001 → `\u0001`);
   - nothing else is escaped: `/`, non-ASCII characters (é, ✓, 🔐), U+2028 / U+2029 and U+007F are written as raw
     UTF-8;
   - no BOM; no Unicode normalisation of the text.
3. The reveal page only needs valid JSON with `kind: "text"` and a string `text`, but a client that matches these rules
   byte for byte can check itself against the vectors (`plaintextHex`). PHP: `json_encode(…,
   JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_LINE_TERMINATORS)`; Rust: `serde_json` with the
   default formatter (it escapes control characters as `\u00XX` lower-case and leaves the rest raw) on a struct whose
   fields are declared `kind`, `text`.
4. `kind: "file"` payloads exist on the web; the client API v1 accepts text only.

## 4. Box

```
nonce    = randombytes_buf(24)
sealed   = crypto_secretbox_easy(plaintext, nonce, key)       // mac(16) ‖ cipher(len(plaintext))
box_raw  = nonce ‖ sealed                                      // 24 + 16 + len(plaintext) bytes
box      = base64(box_raw)                                     // see §5
```

The API refuses a box under **41** decoded bytes (spec Q-YC-5).

## 5. Encodings, field by field

| Field | Alphabet | Padding | Length | libsodium variant |
|---|---|---|---|---|
| `box` (in the envelope) | standard `A–Z a–z 0–9 + /` | `=` **required**, canonical (unused bits zero) | 4·⌈(40 + n) / 3⌉ chars | `sodium_base64_VARIANT_ORIGINAL` |
| `salt` (in the envelope, password mode) | standard `A–Z a–z 0–9 + /` | `=` **required** | 24 chars (16 bytes, ends in `==`) | `sodium_base64_VARIANT_ORIGINAL` |
| key in `#decrypt_key=` (key mode) | URL-safe `A–Z a–z 0–9 - _` | **none** | 43 chars (32 bytes) | `sodium_base64_VARIANT_URLSAFE_NO_PADDING` |

No line breaks, spaces or other characters anywhere. The server decodes with `sodium_base642bin(…,
SODIUM_BASE64_VARIANT_ORIGINAL)` and re-encodes to check the canonical form; PHP's `base64_decode($s, true)` is
**not** strict enough (it accepts unpadded input, line breaks and non-zero unused bits: see the `invalid` vectors).

## 6. Envelope

```
{"v":1,"mode":"key","box":"<box>"}
{"v":1,"mode":"password","salt":"<salt>","box":"<box>"}
```

- Exactly these members: `v` (the JSON **integer literal** `1`: `1.0`, `1e0`, `true` and `"1"` are refused), `mode` (`"key"` or `"password"`), `salt` (password mode only,
  required there, forbidden in key mode), `box`. No other member, no duplicate member, a JSON object at top level.
- The web writes them in the order shown with `JSON.stringify` (no white space, `/` unescaped). The API accepts any
  valid JSON with that structure and **stores its own canonical re-encoding** in the order shown, so stored bytes are
  always the web's.
- Legacy bare boxes (no envelope) are still read by the reveal page; the API refuses them.

## 7. Key mode

1. `key = randombytes_buf(32)`; box as in §4; envelope `{"v":1,"mode":"key","box":…}`.
2. `POST /shares` with `payload` = the envelope string.
3. The direct link is `<url from the answer>#decrypt_key=<base64url_nopad(key)>`. A browser never sends the fragment
   to a server. Never put the key in the query string (legacy `?decrypt_key=` links are still read, but the server sees
   them before it redirects).

## 8. Password mode

1. The password is the UTF-8 encoding of what the person typed, **no** Unicode normalisation, **no** trimming.
   Owner decision OD-9: clients refuse a password with leading or trailing white space and one under 8 characters; the
   web create gets the same white-space refusal (OD-9, spec §Owner decisions).
2. `salt = randombytes_buf(16)`; `key = crypto_pwhash(32, password, salt, 2, 67108864, ALG_ARGON2ID13)`.
3. Box as in §4 with that key; envelope `{"v":1,"mode":"password","salt":<base64 std padded salt>,"box":…}`.
4. The link is the plain `url` — no fragment, no key, no password (owner decision OD-2). The password travels by
   another channel; the recipient types it on the reveal page.

## 9. Decrypting

1. Parse the envelope; `box_raw = base64_std_decode(box)`; `nonce = box_raw[0..24)`, `sealed = box_raw[24..)`.
2. Key mode: `key = base64url_nopad_decode(fragment)`. Password mode: derive as in §8 with the envelope's salt.
3. `plaintext = crypto_secretbox_open_easy(sealed, nonce, key)`; a failure means a wrong key or password.
4. `JSON.parse(plaintext).text`.

Note: the public consume spends a read **before** the browser can decrypt. A malformed envelope or a wrong key burns a
read; that is why the vectors are a release gate (spec SC-009).

## 10. Test vectors

Fixed keys, nonces and salts so any implementation can reproduce them; real clients MUST use random ones. Every
vector in the JSON carries hex and base64 of each part: `plaintextHex`, `keyHex` (the derived key in password mode),
`keyFragment` (key mode), `saltHex` / `salt`, `nonceHex`, `macHex`, `cipherHex`, `boxHex`, `box`, `envelope`.

| id | mode | text | key / password | salt (hex) | nonce (hex) | box bytes |
|---|---|---|---|---|---|---|
| `key-ascii` | key | `correct horse battery staple` | key `000102…1f` | — | `404142…57` | 93 |
| `key-utf8` | key | `pässwörd ✓ 🔐 a/b+c` | key `a0a1a2…bf` | — | `000102…17` | 90 |
| `key-escapes` | key | `tab` TAB `quote"back\slash` U+0001 `end` | key `303132…4f` | — | `909192…a7` | 97 |
| `password-ascii` | password | `db: s3cr3t` | `correct horse battery staple` | `101112…1f` | `606162…77` | 75 |
| `password-utf8` | password | `línea 1` LF `línea 2` | `pässwörd` (UTF-8 `70c3a4737377c3b67264`) | `202122…2f` | `808182…97` | 83 |

`key-ascii` in full:

| Part | Value |
|---|---|
| plaintext | `{"kind":"text","text":"correct horse battery staple"}` (53 bytes) |
| key hex | `000102030405060708090a0b0c0d0e0f101112131415161718191a1b1c1d1e1f` |
| `#decrypt_key=` | `AAECAwQFBgcICQoLDA0ODxAREhMUFRYXGBkaGxwdHh8` |
| nonce hex | `404142434445464748494a4b4c4d4e4f5051525354555657` |
| mac hex | `61b812bb94b0acd2b1f46a59e9eb0e36` |
| box hex | `404142434445464748494a4b4c4d4e4f505152535455565761b812bb94b0acd2b1f46a59e9eb0e3631353e1054359910e42d14191cab76d3ba523e204f797dab8ba750af9aada33cbb461a74ced5a7702d296e0011812e4ef0d8464fda` |
| box | `QEFCQ0RFRkdISUpLTE1OT1BRUlNUVVZXYbgSu5SwrNKx9GpZ6esONjE1PhBUNZkQ5C0UGRyrdtO6Uj4gT3l9q4unUK+araM8u0YadM7Vp3AtKW4AEYEuTvDYRk/a` |

`password-ascii` in full:

| Part | Value |
|---|---|
| plaintext | `{"kind":"text","text":"db: s3cr3t"}` |
| password (UTF-8 hex) | `636f727265637420686f727365206261747465727920737461706c65` |
| salt hex / base64 | `101112131415161718191a1b1c1d1e1f` / `EBESExQVFhcYGRobHB0eHw==` |
| derived key hex | `0be384fb4d3f1fe71cd986af0ffd7652da210c2eb7528e4ec61d95b53e47aa0a` |
| box hex | `606162636465666768696a6b6c6d6e6f70717273747576773a3f0edbdde73ea645d9f4cd3cc822dabcd4f26ac953c7ac7c4ab7d6a0debb48820f255344e64d3d292cf55b5ceb4900f78ce4` |
| envelope | `{"v":1,"mode":"password","salt":"EBESExQVFhcYGRobHB0eHw==","box":"YGFiY2RlZmdoaWprbG1ub3BxcnN0dXZ3Oj8O293nPqZF2fTNPMgi2rzU8mrJU8esfEq31qDeu0iCDyVTROZNPSks9Vtc60kA94zk"}` |

**Size vectors** (too large to inline; given by rule, length and SHA-256): `size-at-limit` — text = `a` × 524 911,
key-ascii's key and nonce, envelope 699 997 bytes ≤ 700 000 (accepted); `size-over-limit` — text = `a` × 524 912,
envelope 700 001 bytes (`413 payload_too_large`). Both exceed the default `max_secret_chars` (524 288): they test the
server's byte limit, not the client's character limit.

**`max_secret_chars` does not bound the envelope.** It counts Unicode code points of the trimmed text (the web's
`[...text.trim()].length`), not bytes, and the server does not enforce it:
524 288 characters of 4-byte UTF-8 (or JSON-escaped control characters, 6 bytes each) give an envelope of roughly
2.8 MB or more. The **only** size limit is `max_payload_bytes` (= `max_ciphertext_bytes`) on the canonical envelope,
checked by the server (`413 payload_too_large`). A client MUST compute its envelope and compare its byte length with
`/options` `max_payload_bytes` before it sends it, and treat `max_secret_chars` as an input hint only.

**Negative cases** (`invalid`, each a full `payload` string, all `422 invalid_payload`): `too-short` (39 bytes),
`exactly-mac` (40 bytes, empty plaintext), `urlsafe-variant`, `no-padding`, `whitespace`, `not-base64`,
`non-canonical-bits`, `salt-short` (15 bytes), `salt-in-key-mode`, `password-without-salt`, `version-2`,
`version-string` (`"v":"1"`), `version-float` (`"v":1.0`), `version-true` (`"v":true`), `unknown-mode`, `extra-member`, `duplicate-member`, `legacy-raw-box`, `not-an-object` (19 cases).

**Accepted edge case** (`acceptedEdge`): `min-box-41` — a key-mode envelope whose `box` decodes to exactly 41 bytes
(nonce 24 + MAC 16 + one plaintext byte), the smallest box the server accepts (`201`). It is not a revealable text
payload (the plaintext is the single byte `x`); it tests the validator's lower bound.

**Hashes in the file**: `boxSha256` (size vectors) is the SHA-256 of the base64 `box` **string** (its ASCII bytes),
not of the decoded box bytes; `envelopeSha256` is the SHA-256 of the envelope string. Both are lower-case hex.

**Immutability**: from the 2.5.0 tag the file is frozen; its SHA-256 is published in `docs/PAYLOAD.md` and clients may
pin it. Any change to the share format is envelope `"v":2` with a new file (`tests/vectors/yopass-v2.json`); v1 stays
readable and its file stays unchanged.

### Reproducing

```bash
docker run --rm -v "$PWD/specs/002-client-api/vectors":/w -w /w php:8.4-cli-alpine php generate.php > tests/vectors/yopass-v1.json
cp tests/vectors/yopass-v1.json specs/002-client-api/vectors/  # check.mjs reads it next to itself
docker run --rm -v "$PWD/specs/002-client-api/vectors":/w -w /w node:24-alpine \
  sh -c 'npm i --no-save libsodium-wrappers-sumo@0.8.4 >/dev/null && node check.mjs yopass-v1.json'
# libsodium 1.0.22 via libsodium-wrappers-sumo: 7/7 vectors identical (opslimit 2, memlimit 67108864, alg default 2 = argon2id13 2)
```
