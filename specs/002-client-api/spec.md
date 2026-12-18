# Feature Specification: client API for device tokens (2.5.0)

**Feature Branch**: `spec/client-api`
**Created**: 2026-12-18
**Status**: Draft — waiting for the owner's answers to [Q-YC-1 … Q-YC-16](#open-questions-for-the-owner)
**Package**: `nowo-tech/yopass-bundle` (current release 2.4.0; this spec targets **2.5.0**, a minor: every addition is
off by default and no public signature changes)
**Input**: host request YP-CLIENT-API (2026-12-18): "a stateless bearer API so a native client holding a device token
can share a secret like the web does; the plaintext and the key never reach the server".
**House references**: ChatKitBundle client API v1 (`src/ClientApi`, `docs/API.md`, `docs/openapi/chat-client-v1.yaml`,
`specs/003-client-api-v1`); the house API versioning rule (`/<segment>/v<N>`); REQ-RUNTIME-003 (safe writes under
contention, [`docs/CONCURRENCY.md`](../../docs/CONCURRENCY.md)); REQ-ARCH-001 rule 3 (framework-free ports).
**Plan**: [`plan.md`](plan.md) · **Tasks**: [`tasks.md`](tasks.md) · **Payload contract**:
[`payload-contract.md`](payload-contract.md) · **Test vectors**: [`vectors/test-vectors.json`](vectors/test-vectors.json)

---

## Summary

A versioned, stateless JSON API at **`<client_api.prefix>/yopass/v1`** (default prefix `/api`, so `/api/yopass/v1`) for
native clients that hold a host-issued bearer token (a desktop app, a CLI). It offers what the manage page offers,
minus anything that would hand out a ciphertext:

- the create options;
- the share list (metadata only, with the actions this viewer may take);
- create from a **client-encrypted** payload;
- show one share's metadata, extend, revoke and delete.

The bundle issues and stores no token. The host validates each token through a **principal resolver port** and names
the tenant per request through an optional **context policy port**. The access rules are the web's: the configured
`YopassAccessPolicyInterface` and the `nowo_yopass.share_access_check` event. The API is **off** (no route at all)
until the host names a resolver.

The share format does not change. An API share is byte-for-byte the share the web create would have stored, so the
existing reveal page (`/share/{id}#decrypt_key=…`) opens it in any browser. The format is written down as a contract
in [`payload-contract.md`](payload-contract.md), with test vectors computed with php-sodium and checked against the
bundle's own JS library.

---

## What exists today (2.4.0) and what this spec builds on

| Found in 2.4.0 | Consequence for this spec |
|---|---|
| Manage routes are HTML and session-based: create (`POST /tools/yopass/create`, CSRF + `Sec-Fetch-Site` same-origin, optional JSON answer), extend (JSON, `X-CSRF-TOKEN`), revoke / delete / delete-all (CSRF forms), preview (JSON, **returns the ciphertext** to the creator) | A device token has nothing to call; preview and delete-all must stay off the API |
| The browser encrypts with libsodium `crypto_secretbox_easy` and stores a JSON **envelope** `{"v":1,"mode":"key"\|"password","salt"?,"box"}` in `ciphertext`; `box` = standard base64 (with padding) of `nonce ‖ secretbox`; the key travels only in `#decrypt_key=` (base64url without padding); password mode derives the key with Argon2id (interactive limits) and a 16-byte salt kept in the envelope | The API takes the parts (`mode`, `box`, `salt`) and builds the same envelope itself (FR-YC-020); the reveal page reads `mode` from the stored envelope, so it must be exact |
| The web create validates only: `ciphertext` non-blank and ≤ `max_ciphertext_bytes` (default 700 000), `payloadKind` ∈ `text`/`file`, `expiresIn` and `maxReads` from the configured options. No shape check of the ciphertext | The API adds a strict shape check (FR-YC-021 – FR-YC-024); the web create is unchanged |
| `ShareCommandsInterface` / `ShareQueryInterface` (2.1.0) are id-based ports with stable error codes (`ShareCommandException`, `ShareExtendException`) | The API controllers call the same services; error codes are reused |
| Access: `YopassAccessPolicyInterface` (`canAccess`, `canCreate`, `canList`, `canRevoke` on a `UserRef`) + `ShareAccessGuardInterface::canManageId()` with the `ShareAccessCheckEvent` (owner by default, listeners may grant or deny per action `view` / `preview` / `extend` / `revoke` / `delete`) | The API asks exactly these, with a `UserRef` built from the principal |
| List scope: `ShareLister` dispatches `share_list_query` / `share_list_result` (hosts scope lists to a tenant or audience there) | The API lists through the same lister and events |
| Lifecycle events (`share_created`, `share_extended`, `share_revoked`, `share_deleted`) carry metadata and actor ids only | They gain an optional *client origin* (channel, context, audience, token id) — FR-YC-060 |
| No rate limit on the web create; a per-IP fixed-window limiter on the public show / consume only | The API brings its own budgets (FR-YC-050) |
| `YopassConflictListener` maps lock conflicts on the bundle's controllers to 409 `CONFLICT_001` / `CONFLICT_002` | It covers the API controller too, in the API's error shape (FR-YC-043) |
| The *audience* (who besides the creator may see a share) is not a bundle concept: a host adds it with a form type extension and its own listeners | The API gets an optional **audience port** (FR-YC-030) instead of a bundle-side audience model |

---

## User Scenarios & Testing *(mandatory)*

### User Story 1 — Share a secret from a device (Priority: P1)

A person uses a desktop app paired with the host (device token with write access). They type a secret, pick an expiry
and a number of reads, and create. The app encrypts locally, posts only the encrypted box, gets back the share URL
without a fragment, adds `#decrypt_key=<key>` itself and copies the link. The recipient opens it in any browser once.

**Independent test**: API create with a locally kept key, then the web reveal page shows the plaintext; a second open
shows "consumed".

**Acceptance scenarios**:

1. **Given** a principal with `write`, **when** it posts `{mode: "key", box, expiresIn: "24h", maxReads: 1}`, **then** it
   gets `201` with the share's metadata, `url` and `path`, and the stored `ciphertext` equals the canonical envelope of
   that box.
2. **Given** the same body with a `secret`, `plaintext`, `key` or `password` field, **then** `422
   secret_material_refused`, nothing stored, the value never echoed or logged.
3. **Given** a malformed `box` (URL-safe alphabet, missing padding, whitespace, under 41 decoded bytes), **then** `422
   invalid_payload`.

### User Story 2 — Password mode (Priority: P2)

The person picks a password instead of a generated key. The app derives the key with Argon2id and a random salt and
posts `{mode: "password", salt, box}`. The link carries no key; the recipient types the password on the reveal page.
Offered only while `sharing.allow_custom_password` is true (see [Q-YC-6](#q-yc-6--password-mode-through-the-api)).

### User Story 3 — Manage shares from the device (Priority: P2)

The app lists the shares the person may see in the request's context, as the web list shows them (own shares, plus
what the host's list listeners add), with the actions allowed per row. The person extends, revokes or deletes one. A
share the person may not act on answers `404`, never `403`.

### User Story 4 — Permission lost after pairing (Priority: P2)

The host switches the module off for the person (plan, instance switch, role). The resolver throws
`YopassModuleForbiddenException`; every route answers `403 module_forbidden`. The app hides the module but keeps its
token. A revoked token answers `401 invalid_token`, and the app signs out.

### User Story 5 — Host integrator (Priority: P3)

An integrator turns the API on with a resolver (and optionally a context policy and an audience policy), imports the
route loader, adds a stateless firewall, and gets the OpenAPI document and the payload contract to hand to client
developers.

### Edge cases

- The API is off: every path under the prefix is unrouted (`404` from the router); nothing is registered.
- Bearer header missing, blank, not `Bearer`, or longer than 4096 bytes: `401 invalid_token`.
- A cookie session alone (no Bearer header): `401` (the API never reads the session).
- Context header malformed (`invalid_context`, 400), required but missing (`context_required`, 400), refused by the
  policy (`context_forbidden`, 403), sent while no policy exists (`context_forbidden`, 403).
- Share id in the path that is not a usable share id (`ShareCriteria::isUsableShareId()` false): `404`, same body as
  an unknown id.
- Body larger than the cap, not JSON, a JSON array or scalar, nested objects: refused before any work (413 / 400 / 422).
- Two concurrent revokes or deletes of one share: one writes and dispatches the event, the other answers the state
  after the first (revoke) or `404` (delete).
- A lock conflict mid-write: `409 conflict` with `code: CONFLICT_001` and `Retry-After` when nothing was committed.
- `expiresIn` / `maxReads` missing on create: the configured defaults, as the web form.

---

## Requirements *(mandatory)*

### Activation and routing

- **FR-YC-001**: Configuration root `nowo_yopass.client_api` (the bundle has no profiles; this is the equivalent of
  ChatKit's per-profile `client_api`). Keys: `principal_resolver` (service id, default `null`), `context_policy`
  (default `null`), `audience_policy` (default `null`), `prefix` (default `/api`), `context_header` (default
  `X-Yopass-Context`), `module_name` (default `yopass`), `limits.*` (FR-YC-050). The API is **off** while
  `principal_resolver` is `null`.
- **FR-YC-002**: Routes come from a route loader type `nowo_yopass_client_api` (the host imports it once). While the
  API is off, the loader adds no route. Path prefix `<prefix>/yopass/v1`, exposed as the container parameter
  `%nowo_yopass.client_api.v1_path_prefix%` so the host's stateless firewall follows it.
- **FR-YC-003**: Route **allowlist**. The loader registers exactly these seven routes and nothing else:

  | Method | Path | Scope | Policy feature | Share action |
  |---|---|---|---|---|
  | `GET` | `/options` | read | `access` | — |
  | `GET` | `/shares` | read | `access` + `list` | per row: `extend` / `revoke` / `delete` (for `actions`) |
  | `POST` | `/shares` | write | `access` + `create` | — |
  | `GET` | `/shares/{id}` | read | `access` + `list` | `view` |
  | `POST` | `/shares/{id}/extend` | write | `access` + `revoke` | `extend` |
  | `POST` | `/shares/{id}/revoke` | write | `access` + `revoke` | `revoke` |
  | `DELETE` | `/shares/{id}` | write | `access` + `revoke` | `delete` |

  `extend` and `delete` use the policy feature `revoke`, as the web routes do (2.4.0 `ShareManageController`).
- **FR-YC-004**: **Not exposed**, by construction (no route): the creator preview (`/tools/yopass/{id}/preview`, it
  returns the ciphertext), *delete all*, the created page, the access log listing, file shares. A test asserts that no
  route under the prefix matches them.
- **FR-YC-005**: Bearer only. The API never reads the session, cookies or CSRF tokens; the host gives the path a
  stateless firewall with `security: false` (documented, as ChatKit). No CORS.

### Ports (host-implemented, framework-free)

- **FR-YC-010** `YopassClientPrincipalResolverInterface::resolve(string $bearer, YopassClientRequest $request):
  ?YopassClientPrincipal` — asked on **every** request, before any share data is read, with the token as sent (trimmed,
  1–4096 bytes). `YopassClientRequest` carries the method, path, client IP and the raw context header only (no other
  header, no cookie, no body). `null` → `401 invalid_token` (`WWW-Authenticate: Bearer error="invalid_token"`): unknown,
  expired, revoked, another client family, a disabled or deleted account. The bundle never stores a token or a
  principal across requests.
- **FR-YC-011** `YopassClientPrincipal` (readonly value):
  - `userId` — the person, as a creator id (`CreatorId` rules: non-empty, ≤ 128 bytes, no whitespace / control /
    invisible characters). It is the creator of new shares and the `UserRef` id for the policy and the guard.
  - `tokenId` — a stable, non-secret id of the token (`^[A-Za-z0-9][A-Za-z0-9._:-]{0,127}$`); keys the per-token
    budget and the audit events. Never the secret.
  - `canRead`, `canWrite` — the host maps its own scope names to these flags (see [Q-YC-1](#q-yc-1--scopes-flags-and-the-error-code)).
    `canWrite` without `canRead` is treated as no access to read routes.
  - `channel` — a short label of the client family for audits, `^[a-z][a-z0-9._-]{0,31}$` (for example `desktop`,
    `cli`). Not shown to clients.
  - `contextKey` — the tenant the token is bound to at approval, or `null` (same pattern as `tokenId`).
  - `identifier`, `roles` — optional; fill the `UserRef` handed to `YopassAccessPolicyInterface`
    (see [Q-YC-9](#q-yc-9--the-access-policy-without-a-security-token)).
  The constructor refuses values that break these patterns (InvalidArgumentException: a host bug, 500).
- **FR-YC-012** `YopassModuleForbiddenException` — "the token is valid but this person may not use the module now"
  (plan, switch, role). The resolver throws it **only after** it validated the token (never for an unknown token: no
  oracle). Every route answers `403 {ok: false, error: "module_forbidden", message: "Secret sharing is not available
  for this account.", module: <client_api.module_name>, request_id}`, no `WWW-Authenticate`. The token's budget is spent
  first. The client keeps its token.
- **FR-YC-013** `YopassClientContextPolicyInterface` (optional), every method called per request:
  - `contextsFor(principal): list<YopassClientContext{key, label}>` — for `GET /options`;
  - `allows(principal, contextKey): bool` — false → `403 context_forbidden`;
  - `includes(principal, contextKey, ShareView): bool` — a share outside the context is left out of lists and answers
    `404` directly. Applied after the access guard, as a final filter.
  Rules copied from ChatKit (audits ZBW-L1, ZBW-L3): with a policy the header is required unless the token is bound;
  a bound token may omit it, and if sent it must equal the bound key; `allows()` is asked for bound tokens too; a bound
  token **without** a policy is refused (`403 context_forbidden`, reason `context_unverifiable`); without a policy a
  request naming a context is refused. Key syntax 1–128 of `[A-Za-z0-9._:-]` starting alphanumeric.
- **FR-YC-014** The checked call (`YopassClientCall{principal, contextKey}`) is stored as a request attribute
  (`_nowo_yopass_client`) and is readable through `YopassClientCallAccessor::current(): ?YopassClientCall` (reads the
  main request each time; holds no state). Host listeners that scope lists or grant access per tenant
  (`share_list_query`, `share_access_check`) read the tenant from it on API requests instead of their web
  session context. The API never writes the person's web context.

### Audience (optional port)

- **FR-YC-030** `YopassClientAudiencePolicyInterface` (optional; see [Q-YC-4](#q-yc-4--audience-model)):
  - `choices(YopassClientCall): list<YopassClientAudience{key, label, default}>` — the audience choices of this person
    in this context (the web form's choices);
  - `describe(YopassClientCall, list<ShareView>): array<string shareId, YopassClientShareLabels{audienceKey?,
    audienceLabel?, creatorLabel?}>` — one batched call per list page (constant query count).
  The bundle stores no audience. On create, `audience` must equal one of `choices()` byte for byte (else `422
  invalid_audience`); missing → the choice flagged `default`, else none. The chosen key reaches the host on the
  `share_created` event's client origin (FR-YC-060), where the host persists it as it does for the web form.
  Without the port: `options.audiences` is `[]`, rows carry `audience: null`, and an `audience` field is refused
  (`422 unsupported_field`).

### Endpoints and exact JSON

All bodies are JSON (`application/json; charset=utf-8`). Every answer carries `Cache-Control: no-store, private`,
`Pragma: no-cache`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: no-referrer` and `X-Request-Id`. Dates are
RFC 3339 with offset (`DateTimeInterface::ATOM`). Keys are camelCase (house client-API style, see
[Q-YC-8](#q-yc-8--json-field-names-and-the-body-shape)).

**Share row** (`ShareRow`, used by every share answer):

```json
{
  "id": "6f1c2b9e-3d4a-4f5b-8c6d-7e8f9a0b1c2d",
  "createdAt": "2026-12-18T10:00:00+00:00",
  "expiresAt": "2026-12-19T10:00:00+00:00",
  "maxReads": 1,
  "readsLeft": 1,
  "state": "active",
  "revokedAt": null,
  "kind": "text",
  "own": true,
  "creator": { "label": "Ana" },
  "audience": { "key": "project:42", "label": "Ops" },
  "url": "https://host.example/share/6f1c2b9e-3d4a-4f5b-8c6d-7e8f9a0b1c2d",
  "actions": { "extend": true, "revoke": true, "delete": false }
}
```

- `state` ∈ `active` | `expired` | `consumed` | `revoked` (`ShareView::$state`).
- `own` — the principal is the creator (constant-time id compare, as `canManageId()`).
- `creator` / `audience` — from `describe()`; `null` without the audience port or when the host gives no label. The
  creator's id is never sent.
- `url` — the public share URL, absolute, **without any fragment or query**, generated by the router (route
  `public_show`, honouring `route_prefix` and extra placeholders). See [Q-YC-10](#q-yc-10--url-on-list-rows).
- `actions` — `ShareAccessGuardInterface::canManageId()` for `extend`, `revoke`, `delete`, each AND the policy's
  `canRevoke` AND the principal's `canWrite`. `preview` is never reported.
- Never present: `ciphertext`, `box`, `salt`, any key, the creator id, the access log.

**FR-YC-040 `GET /options`** — the API's `me`: what this principal may do in this context.

```json
{
  "apiVersion": 1,
  "context": "org:9b2f…",
  "contexts": [ { "key": "personal", "label": "Personal" }, { "key": "org:9b2f…", "label": "Acme" } ],
  "scopes": { "read": true, "write": true },
  "features": {
    "list": true, "create": true, "extend": true, "revoke": true, "delete": true,
    "passwordMode": true, "audience": true, "files": false
  },
  "expirations": [
    { "id": "1h", "label": "1 hour", "default": true },
    { "id": "24h", "label": "24 hours", "default": false },
    { "id": "7d", "label": "7 days", "default": false }
  ],
  "maxReads": { "options": [1, 3, 10], "default": 1 },
  "audiences": [ { "key": "personal", "label": "Only me", "default": true }, { "key": "project:42", "label": "Ops", "default": false } ],
  "limits": { "maxEnvelopeBytes": 700000, "minBoxBytes": 41, "maxSecretChars": 524288, "maxBodyBytes": 704096 },
  "encryption": {
    "envelopeVersion": 1,
    "modes": ["key", "password"],
    "defaultMode": "key",
    "keyFragmentParam": "decrypt_key",
    "embedKeyInUrl": { "allowed": true, "default": false }
  }
}
```

- `features.create` = policy `canCreate` ∧ `canWrite`; `extend`/`revoke`/`delete` = policy `canRevoke` ∧ `canWrite`
  (per-share answers still come from the guard); `list` = policy `canList` ∧ `canRead`; `passwordMode` =
  `sharing.allow_custom_password`; `files` is always `false` in v1.
- `expirations` / `maxReads` — `shares.expiration_options`, `shares.max_reads_options`, the defaults (runtime settings
  of 2.3 honoured, per request). Labels are the bundle's translations (`yopass.expires.<id>`) in the request locale
  (`Accept-Language` negotiated against the bundle's seven locales, fallback `en`).
- `limits.maxEnvelopeBytes` = `max_ciphertext_bytes`; `maxSecretChars` = `max_secret_chars` (a client-side limit the
  server cannot check); `minBoxBytes` = 41 (FR-YC-022).
- `encryption.defaultMode` from `sharing.default_encryption` (`auto` → `key`), `embedKeyInUrl` from
  `sharing.allow_embed_in_url` / `default_embed_in_url` (the client decides whether to show the link with the key).

**FR-YC-041 `GET /shares?page=1&limit=50&state=any`** — `limit` 1–100 (default 50), `page` ≥ 1 (clamped as
`ShareListQueryEvent::MAX_PAGE`), `state` ∈ `any` | `active` | `inactive` (default `any`). Runs `ShareLister` with the
principal as viewer, so the host's `share_list_query` / `share_list_result` listeners scope it exactly as the web list
(see [Q-YC-2](#q-yc-2--what-get-shares-lists)); then the context policy's `includes()`.

```json
{ "shares": [ ShareRow, … ], "page": 1, "limit": 50, "total": 12, "hasMore": false }
```

A page may hold fewer rows than `limit` when `includes()` drops some (documented, as ChatKit). Query count constant
in the page size (one `describe()` call, guard checks without per-row queries beyond what the web list does).

**FR-YC-042 `POST /shares`** — body (flat JSON object, no other field):

```json
{
  "mode": "key",
  "box": "QEFCQ0RFRkdISUpLTE1OT1BRUlNUVVZXYbgSu5SwrNKx9GpZ6esONjE1PhBUNZkQ5C0UGRyrdtO6Uj4gT3l9q4unUK+araM8u0YadM7Vp3AtKW4AEYEuTvDYRk/a",
  "expiresIn": "24h",
  "maxReads": 1,
  "audience": "project:42"
}
```

Password mode adds `"salt": "EBESExQVFhcYGRobHB0eHw=="` and sets `"mode": "password"`. Optional `"kind": "text"`
(only `text` in v1). Answer `201`, `Location: <prefix>/yopass/v1/shares/<id>`:

```json
{
  "share": ShareRow,
  "url": "https://host.example/share/6f1c2b9e-3d4a-4f5b-8c6d-7e8f9a0b1c2d",
  "path": "/share/6f1c2b9e-3d4a-4f5b-8c6d-7e8f9a0b1c2d",
  "keyFragmentParam": "decrypt_key"
}
```

The client builds the direct link as `url + "#decrypt_key=" + base64url(key)` (key mode only). The answer never echoes
the box. Processing order (each step refuses before the next runs):

1. **FR-YC-020 Raw body**: `Content-Type` must be `application/json` (else `415 unsupported_media_type`); body ≤
   `max_ciphertext_bytes + 4096` bytes, checked on `Content-Length` and on the bytes read (else `413
   body_too_large`); valid JSON, a JSON object, depth ≤ 2 (else `400 invalid_json`).
2. **FR-YC-021 Secret material**: if any top-level key, compared case-insensitively after removing `_` and `-`, is one
   of `secret`, `plaintext`, `text`, `key`, `decryptkey`, `decryptionkey`, `password`, `passphrase`, `data`, `file`,
   `content` → `422 secret_material_refused`. Nothing is stored, logged, echoed or put in an event; the refusal event
   carries the code only. Then any other key outside `mode`, `box`, `salt`, `expiresIn`, `maxReads`, `audience`,
   `kind` → `422 unsupported_field` (with `field` = the key name only when it matches `^[A-Za-z][A-Za-z0-9_]{0,31}$`).
3. **FR-YC-022 Payload shape**: `mode` ∈ `key` | `password` (else `422 invalid_mode`); `password` while
   `allow_custom_password` is false → `422 password_mode_disabled`. `box` is a string decoded with
   **`sodium_base642bin($box, SODIUM_BASE64_VARIANT_ORIGINAL)`** (standard alphabet, `=` padding required, no
   whitespace, no ignore characters), re-encoded and compared with the input (canonical form only), decoded length ≥
   **41** (24-byte nonce + 16-byte MAC + at least one plaintext byte) → else `422 invalid_payload`. Note: PHP's
   `base64_decode($s, true)` accepts missing padding and line breaks and must not be used (checked while writing this
   spec, see `vectors/test-vectors.json` `invalid`).
4. **FR-YC-023 Salt**: password mode requires `salt`, same decoding rules, exactly 16 decoded bytes
   (`crypto_pwhash_SALTBYTES`); key mode refuses a `salt` → `422 invalid_payload`.
5. **FR-YC-024 Envelope**: the bundle builds `{"v":1,"mode":"key","box":…}` or
   `{"v":1,"mode":"password","salt":…,"box":…}` with `json_encode(…, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)`, key
   order as shown — byte-identical to what `yopass-crypto.ts` (`JSON.stringify`) produces. Envelope length >
   `max_ciphertext_bytes` → `422 ciphertext_too_large`.
6. **Options**: `expiresIn` (missing → `shares.default_expiration`) and `maxReads` (missing →
   `shares.default_max_reads`) must be configured values (`422 invalid_expiration` / `invalid_max_reads`; a non-integer
   `maxReads` is `invalid_max_reads`, never coerced); `kind` other than `text` → `422 file_not_supported`; `audience`
   per FR-YC-030.
7. **Write**: `ShareCommands` path (retention purge of the creator's old shares first, then the insert, as the web
   create since 1.21.0), creator = `CreatorId(principal.userId)`, payload kind `text`.

**FR-YC-044 `GET /shares/{id}`** — `{ "share": ShareRow }`. Unknown id, unusable id, guard refuses `view`, or
`includes()` false → `404 not_found` (one body for all).

**FR-YC-045 `POST /shares/{id}/extend`** — body `{"expiresIn"?: "7d", "maxReads"?: 3}` (at least one; same field
rules as create, no other key → `422 unsupported_field`). `200 { "share": ShareRow }`. Refusals reuse
`ShareExtendException` codes: `422 revoked`, `invalid_expiration`, `invalid_max_reads`, `max_reads_not_increased`,
`expiration_not_extended`, `nothing_to_extend`; `not_found` (deleted meanwhile) → `404`.

**FR-YC-046 `POST /shares/{id}/revoke`** — no body (an empty object is accepted). `200 { "share": ShareRow }` with
`state: "revoked"`. Idempotent: revoking a revoked share answers the same `200` and dispatches no event (2.1.1
conditional write). Deleted meanwhile → `404`.

**FR-YC-047 `DELETE /shares/{id}`** — `204`, no body. A second delete, or one that lost the race, → `404`.

**FR-YC-048** For every share route the order is: guard (`canManageId()` with the route's action) → context
`includes()` → command. A refusal at either check is the same `404` as an unknown id, and is audited (reason
`not_found`). There is no `403` per share.

### Errors

- **FR-YC-090** Error envelope `{ "ok": false, "error": "<code>", "request_id": "<id>" }` (+ `message` and `module`
  for `module_forbidden`, `code` for 409, `field` for `unsupported_field` when safe). `X-Request-Id` on every answer:
  an incoming 8–128 `[A-Za-z0-9._-]` value is kept, else a random one; when the host registers
  `CorrelationIdProviderInterface` (nowo-tech/correlation-contract) its id wins. Error bodies never contain submitted
  values.

| Status | Codes |
|---|---|
| 400 | `invalid_json`, `invalid_context`, `context_required`, `invalid_page`, `invalid_limit`, `invalid_state` |
| 401 | `invalid_token` (with `WWW-Authenticate`) |
| 403 | `insufficient_scope` (with `WWW-Authenticate: Bearer error="insufficient_scope"`), `context_forbidden`, `module_forbidden`, `feature_forbidden` (the policy denies `list` / `create` / `revoke` for this person) |
| 404 | `not_found` |
| 405 | a method the route does not take |
| 409 | `conflict` (`code: CONFLICT_001`, `Retry-After`) / `conflict_committed` (`code: CONFLICT_002`, no `Retry-After`) |
| 413 | `body_too_large` |
| 415 | `unsupported_media_type` |
| 422 | `secret_material_refused`, `unsupported_field`, `invalid_mode`, `password_mode_disabled`, `invalid_payload`, `ciphertext_too_large`, `invalid_expiration`, `invalid_max_reads`, `file_not_supported`, `invalid_audience`; extend: `revoked`, `max_reads_not_increased`, `expiration_not_extended`, `nothing_to_extend` |
| 429 | `rate_limited` (with `Retry-After`) |

- **FR-YC-043 REQ-RUNTIME-003**: `YopassConflictListener` covers the API controller. A lock conflict (deadlock, lock
  wait timeout, serialization failure, transient storage failure, lost savepoint) answers `409`:
  - `{"ok":false,"error":"conflict","code":"CONFLICT_001","request_id":…}` + `Retry-After` when nothing of the request
    committed — the client retries the same request;
  - `{"ok":false,"error":"conflict_committed","code":"CONFLICT_002","request_id":…}` when part may have committed — the
    client re-reads (`GET /shares/{id}` or the list) before retrying.
  Relevant routes: create (the retention purge commits before the insert: a conflict on the insert after a purge is
  `CONFLICT_002`; documented — the client lists before retrying so it never creates a second share it cannot see),
  extend (atomic raise), revoke, delete. Reads never produce 409. `503` when the host configured the conflict policy
  so (unchanged).
- **FR-YC-049** Order of checks (as ChatKit's guard, audits ZDF-L1 / ZCG-L2): API on → per-IP budget → Bearer present →
  resolver (module-forbidden: token budget, then 403) → per-token budget → scope (`insufficient_scope`) → context →
  policy feature (`module_forbidden` for `canAccess` false, `feature_forbidden` for the rest) → write and create
  budgets (writes only) → route. A token without `write` is refused before it spends any write budget.

### Rate limits

- **FR-YC-050** Limiters (framework rate limiter, fixed window, cache pool shared across workers), defaults to be
  confirmed in [Q-YC-3](#q-yc-3--rate-limits):

  | Budget | Default | Key |
  |---|---|---|
  | per IP (IPv4, IPv6 per /64), before the token | 300/min | `client_api.limits.per_ip_per_minute` |
  | per token (`tokenId`) | 60/min | `client_api.limits.per_token_per_minute` |
  | per token, writes (create, extend, revoke, delete) | 30/min | `client_api.limits.writes_per_token_per_minute` |
  | per person (`userId`), creates | 10/min | `client_api.limits.creates_per_person_per_minute` |

  `0` disables one budget. A spent budget answers `429 rate_limited` with `Retry-After`. Behind a proxy the host sets
  `trusted_proxies` for the API path (documented, ChatKit audit ZBW-I5).

### Events and audit

- **FR-YC-060** New readonly value `ShareClientOrigin{channel, tokenId, contextKey, audienceKey}` (all scalars, no
  token). `ShareCreatedEvent`, `ShareExtendedEvent`, `ShareRevokedEvent` and `ShareDeletedEvent` gain
  `getClientOrigin(): ?ShareClientOrigin` (null for web and console actions) and a convenience
  `getChannel(): ?string`. Added as a trailing optional constructor argument (BC). The events stay metadata-only (no
  ciphertext). The host writes "via <channel>" in its audit from it, and the chosen audience from `audienceKey`.
  See [Q-YC-11](#q-yc-11--what-the-events-carry).
- **FR-YC-061** `YopassClientApiDeniedEvent{reason, tokenId?, userId?, ipPrefix?, route}` for every refusal from the
  resolver step on, `404`s included (reason `not_found`), so probing leaves a trace. Never the token, the raw header, a
  body value or a full IP (IPv4 /24, IPv6 /64).
- **FR-YC-062** The bundle logs nothing about API bodies. Refusal logs (if any) carry the code and the request id only.

### Worker mode, concurrency, GDPR

- **FR-YC-070** Stateless (FrankenPHP worker mode, kernel reset false): no principal, token, context, audience or
  request data in a service property; the call lives in the request attributes; limiters in the cache pool. A worker
  test serves two principals in two contexts for 500 rounds on one kernel, flips a grant and revokes a token mid-way,
  and checks flat memory.
- **FR-YC-071** Writes use the existing units of work (`ShareCommands`, `ShareExtender`, `ShareRevoker`,
  `ShareDeleter`): no new transaction code. No new table, column or migration.
- **FR-YC-072** GDPR: the API adds no stored personal data. Answers carry metadata only; `creator.label` comes from the
  host and the creator id is never sent. Existing erasure (`deleteAllOf()`) and retention cover API shares. The denied
  event carries an IP prefix, not an IP.

### Documentation

- **FR-YC-080** `docs/API.md` (turning it on, firewall, authentication, context, routes, errors, limits, worker mode,
  implementing the ports), `docs/openapi/yopass-client-v1.yaml` (OpenAPI 3.1, kept in step with the routes by a test),
  `docs/PAYLOAD.md` (the contract of [`payload-contract.md`](payload-contract.md) with the test vectors), and updates to
  CONFIGURATION, USAGE (events), SECURITY, CONCURRENCY, FRANKENPHP-WORKER-AUDIT, UPGRADING (2.5.0) and CHANGELOG.

### Key entities

- `YopassClientPrincipal`, `YopassClientRequest`, `YopassClientCall`, `YopassClientContext`, `YopassClientAudience`,
  `YopassClientShareLabels`, `ShareClientOrigin` — readonly values, no entity or framework type in the ports.
- No new persisted entity.

---

## Security analysis

### Assets and trust boundaries

- **Plaintext and key**: exist only on the client. The server must never receive them and never be able to derive
  them. **Ciphertext**: stored by the bundle; handed out only by the public consume (once per read) — never by this
  API. **Share metadata**: visible per the web's rules. **Device token**: host-owned.

### Threats and mitigations

| Threat | Mitigation |
|---|---|
| Server sees plaintext or key | The body is an allowlist of seven fields; secret-looking fields are refused first (`secret_material_refused`) and never logged; the API builds the envelope from `box`/`salt` only; the answer URL has no fragment; the server never builds a keyed link. What the server cannot verify: that the client really encrypted (a client could encrypt with a key it then leaks). That is the client's contract ([`payload-contract.md`](payload-contract.md)). Host side: the API path must be excluded from request-body logging (HttpLog or proxy) — documented as a MUST in API.md |
| Ciphertext exfiltration with a stolen token | No route returns a ciphertext (preview not routed, FR-YC-004). A thief would still need the key, which never reached the server |
| Token theft | Host-owned revocation, checked on every request (resolver per request, no cache). Damage bounded: metadata of visible shares, creating shares (rate-limited), revoking or deleting shares the person may manage (availability, audited with channel and token id). A read-only token (`canWrite` false) cannot change anything |
| Enumeration of share ids | Ids are random UUID v4 (122 bits). Foreign, unknown, out-of-context and unusable ids all answer the same `404` body; every 404 is audited; per-IP and per-token budgets |
| Oracle on token validity | Only a validated token can produce `module_forbidden` (resolver contract); everything else is `401` |
| Replay of a request | Bearer over TLS only (host). Create is not idempotent in v1 ([Q-YC-12](#q-yc-12--idempotency-key-on-create)): a replay creates one more unreadable share (the replayer has no key), bounded by the create budget; revoke and delete are idempotent; extend refuses a non-increasing `maxReads` and recomputes expiry from now |
| Size DoS | Body cap checked before reading (`Content-Length`) and while reading; JSON depth 2; decode only the two base64 fields with `sodium_base642bin`; no Argon2id on the server (the server never derives keys); per-IP budget before the resolver so a flood never reaches the host's token store |
| CSRF / ambient authority | No cookie or session is read; a browser cannot attach the Bearer header cross-site without CORS, which is not enabled |
| Context confusion (tenant A token reading tenant B) | Context checked per request by the host policy; bound tokens fail closed without a policy; `includes()` filters every share answer |
| Weak password in password mode | The server cannot see it. Argon2id interactive (ops 2, mem 64 MiB) as the web; the contract documents it and the client should enforce a minimum length (CLIENT side) |
| Header / log injection via ids | Path ids validated by `ShareCriteria::isUsableShareId()`; context keys and token ids by pattern; request ids by pattern |

### Worker-mode statelessness

Nothing request-specific is kept in services (FR-YC-070). The accessor reads the request stack each time. The
limiters are keyed by hashes of the token id, the person id and the IP prefix.

### GDPR

No new personal data is stored. The API exposes metadata only and labels the host supplies. Erasure, retention and
export of shares are unchanged. The denied event carries only pseudonymous ids and an IP prefix; the host decides its
retention.

---

## Success Criteria *(mandatory)*

### Measurable outcomes

- **SC-001 Refusal tests** (functional, one test per row): API off (no route, 404 from the router); no Bearer, blank,
  over 4096 bytes → 401; resolver `null` → 401; `module_forbidden` → 403 with `module`; read-only principal on each
  write route → 403 `insufficient_scope`; policy denies `create` → 403 `feature_forbidden`; context missing / malformed
  / refused / bound-without-policy → 400 / 400 / 403 / 403; foreign share (`view`, `extend`, `revoke`, `delete`) →
  404; out-of-context share → 404; each secret-material field name (and its case / separator variants) → 422 with
  nothing stored; unknown field → 422; every `invalid` case of `vectors/test-vectors.json` → 422 `invalid_payload`;
  password mode while disabled → 422; body over the cap → 413; wrong content type → 415; budgets → 429 with
  `Retry-After`; preview, delete-all, created, access-log paths under the prefix → 404 (not routed).
- **SC-002 Round trip (PHPUnit)**: for each vector of `vectors/test-vectors.json`, API create with its `box`/`salt`,
  then the public consume returns a `ciphertext` byte-equal to the vector's `envelope`, and
  `ShareEncryptionService::decryptEnvelope()` (key mode) or a test-side Argon2id derivation (password mode) gives back
  the vector's `text`.
- **SC-003 Round trip (Playwright, demo stack)**: a test encrypts a fresh secret in Node with the bundle's own
  `libsodium-wrappers-sumo`, creates it through the API with a test token, opens `url + "#decrypt_key=" + key` in
  Chromium, reveals and reads the plaintext; opening it again shows the consumed state. Same for password mode (types
  the password). The key and the plaintext appear in no server log of the run (grep on the demo's logs).
- **SC-004** List query count constant from 1 to 50 shares (one `describe()` call).
- **SC-005** No API answer, event or log line contains `box`, `salt`, a key or plaintext (asserted on the stored row,
  the events and the captured logs).
- **SC-006** Worker test (FR-YC-070) passes with flat memory over 500 rounds.
- **SC-007** OpenAPI parity test: every route and every error code in the document exists, and vice versa.
- **SC-008** 100 % statement coverage of the new `src/` classes; PHPStan max; the house REQ audit GO for the release.

---

## Assumptions

- The host issues device tokens and decides which are valid; it maps its own scope names to `canRead` / `canWrite`.
- The host keeps its tenant and audience rules in its existing `share_list_query` / `share_access_check` listeners and
  reads the API's context through `YopassClientCallAccessor` (the host needs a small change for this).
- Text shares only in v1; file shares stay web-only.
- Native clients implement the payload contract with a libsodium binding (or any XSalsa20-Poly1305 + Argon2id
  implementation that matches the vectors).
- Version **2.5.0**: additive, off by default, no migration.

---

## Open questions for the owner

Each question lists the options and a recommendation. "As recommended" for all is a valid answer.

### Q-YC-1 — Scopes: flags and the error code

The request names `read` / `write` flags and a `403 scope_missing`; the house client APIs (ChatKit) use scope strings
on the principal and `403 insufficient_scope` (RFC 6750 name, with `WWW-Authenticate`).

- **A** Flags `canRead` / `canWrite` on the principal (host maps `secrets:read` / `secrets:write` or any names);
  error `insufficient_scope`. *(recommended: flags keep the bundle free of the host's scope vocabulary; the error code
  matches ChatKit, TaskBoard and RFC 6750, so a desktop client handles one code everywhere. The host spec text
  `scope_missing` would be updated.)*
- **B** Flags, error `scope_missing` (as the request wrote).
- **C** Scope strings `yopass:read` / `yopass:write` on the principal, as ChatKit.

### Q-YC-2 — What `GET /shares` lists

- **A** The web's list: `ShareLister` with the host's `share_list_query` / `share_list_result` listeners (own shares
  plus what the host adds: shared with the organization, with a project), then `includes()`. *(recommended: the request
  asks for "the same list as the web index in that context"; one rule, no drift)*
- **B** Only the principal's own shares (`ShareQueryInterface::page(ShareCriteria::ofCreator())`), whatever the web
  shows. Simpler, but a device would not see team shares it may manage on the web.
- **C** A query parameter `mine=1` on top of A. Can be added later without breaking v1.

### Q-YC-3 — Rate limits

- **A** The four budgets of FR-YC-050 with the defaults shown (300/min per IP, 60/min per token, 30/min writes per
  token, 10 creates/min per person), configurable, `0` disables. *(recommended)*
- **B** Same, and also put the per-person create budget on the web create (a behaviour change on the web: separate
  spec).
- **C** Only per-IP and per-token (as ChatKit 2.4), no create budget.

Note: the request says "same rate limiter as the web create", but the web create has none in 2.4.0; A gives the API
its own.

### Q-YC-4 — Audience model

- **A** Optional `YopassClientAudiencePolicyInterface` (choices + batched labels); the bundle validates the key
  against the choices and hands it to the host on `share_created` (client origin); the bundle stores nothing.
  *(recommended: the audience is a host concept today, set by a form type extension; this keeps it there)*
- **B** The bundle gets a stored audience column and a generic model. Larger change (migration, both drivers); not
  needed by the request.
- **C** No audience in v1: every API share gets the host's default audience.

### Q-YC-5 — Audience default when the field is missing

- **A** The choice flagged `default` by the port (the web form's default); none if no default. *(recommended)*
- **B** Require `audience` whenever the port exists (`422 audience_required`).

### Q-YC-6 — Password mode through the API

- **A** Allowed when `sharing.allow_custom_password` is true (same switch as the web), reported in
  `features.passwordMode`. *(recommended: same rules as the web; the server never sees the password)*
- **B** Key mode only in v1 (simpler for clients; password mode later).
- **C** A separate switch `client_api.allow_password_mode`.

### Q-YC-7 — Minimum box length

- **A** 41 decoded bytes (nonce 24 + MAC 16 + at least one plaintext byte): an empty plaintext can never reveal.
  *(recommended)*
- **B** 40 bytes as the request wrote (nonce + MAC).
- **C** 65 bytes: the shortest valid text payload `{"kind":"text","text":"x"}` (26 bytes) — ties the server to the
  plaintext format, which it cannot see anyway.

### Q-YC-8 — JSON field names and the body shape

- **A** camelCase (`expiresIn`, `maxReads`, `readsLeft`) and the payload as parts (`mode`, `box`, `salt`); the bundle
  builds the envelope. *(recommended: house client-API style; the server controls the stored envelope byte for byte, so
  the reveal page's `mode` is always right and no extra key can be smuggled into the stored JSON)*
- **B** snake_case as the request sketch (`max_reads`, `expiry`).
- **C** The client sends the whole envelope string as `payload`; the bundle parses and re-validates it.

### Q-YC-9 — The access policy without a security token

`ConfigurableYopassAccessChecker` (the role-based default) decides on the current security token's roles and ignores
the `UserRef`. On the stateless API there is no token, so it would deny everything.

- **A** The API asks the configured policy with a `UserRef` built from the principal (`userId`, `identifier`,
  `roles`); the default checker decides on `UserRef::$roles` when the security token has no user (web behaviour
  unchanged: a signed-in web user always has a token). *(recommended)*
- **B** The API skips the policy and relies on the resolver (module forbidden) plus the share guard. Less parity with
  the web.
- **C** A separate `YopassClientAccessPolicyInterface`.

### Q-YC-10 — `url` on list rows

- **A** Every row carries the public URL (no fragment). *(recommended: without the key or password it opens nothing; the
  web manage page already links each share it lists)*
- **B** Only on `own` rows.
- **C** Only on the create answer.

### Q-YC-11 — What the events carry

- **A** `ShareClientOrigin{channel, tokenId, contextKey, audienceKey}` on created / extended / revoked / deleted.
  *(recommended: the host needs the channel for "via …", the audience to persist it, and the token id to say which
  device)*
- **B** Only `channel` (the request's minimum); the host reads the rest from `YopassClientCallAccessor`.

### Q-YC-12 — `Idempotency-Key` on create

- **A** Not in v1: a lost answer may lead to a second share; the client lists after a network error and `409
  CONFLICT_001` guarantees nothing was written. *(recommended: an idempotency store needs a new table and a migration;
  a duplicate share is unreadable without the client's key)*
- **B** Optional `Idempotency-Key` header with a new table (as ChatKit 2.5 writes).

### Q-YC-13 — Logout route

- **A** No logout route; the host's own sign-out cascade (the device session) revokes the token. *(recommended for v1:
  the host already has it for its device families)*
- **B** `POST /logout` with an optional `YopassClientTokenRevokerInterface`, as ChatKit 2.4.1.

### Q-YC-14 — `module_forbidden` module name

- **A** Configurable `client_api.module_name`, default `yopass`. *(recommended: the host may want its family name,
  e.g. `secrets`)*
- **B** Fixed `yopass`.

### Q-YC-15 — Context header default name

- **A** Default `X-Yopass-Context`, configurable (a host sets its shared header). *(recommended, as ChatKit's
  `X-Chat-Context` default)*
- **B** Default `X-Context`.

### Q-YC-16 — Pagination style

- **A** `page` / `limit` with `total` and `hasMore` (the bundle's lister is page-based). *(recommended)*
- **B** An opaque cursor as ChatKit (needs a keyset query in both drivers; lists are small).
