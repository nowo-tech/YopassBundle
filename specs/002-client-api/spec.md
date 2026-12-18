# Feature Specification: client API for device tokens (2.5.0)

**Feature Branch**: `spec/client-api`
**Created**: 2026-12-18 · **Revised**: 2026-12-18 (client contract points Q-SEC-1 … 30, envelope correction, owner
decisions OD-2 / OD-9, web password trim bug); 2026-12-18 desktop client review Y-1 … Y-13 and RustCrypto vector
check folded in
**Status**: Draft — design decided: the owner accepted Q-YC-1 … Q-YC-17 as recommended on 2026-12-18
([§Decisions](#owner-decisions-on-the-q-yc-questions-2026-12-18)); 2.4.1 (Q-YC-16) built first
**Package**: `nowo-tech/yopass-bundle` (current release 2.4.0; this spec targets **2.5.0**, a minor: the API is off by
default and no public signature changes; a **2.4.1** patch for the web password bug is proposed in
[Q-YC-16](#q-yc-16--241-patch-for-the-web-password-bug))
**Input**: host request YP-CLIENT-API (2026-12-18): "a stateless bearer API so a native client holding a device token
can share a secret like the web does; the plaintext and the key never reach the server". Client contract points
Q-SEC-1 … 30 (desktop client plan, 2026-12-18), answered in [§Q-SEC map](#q-sec-map).
**House references**: the house's other bearer client API v1 (guard, call attribute, ports, error envelope, OpenAPI
parity test); the house API versioning rule (`/<segment>/v<N>`); REQ-RUNTIME-003
([`docs/CONCURRENCY.md`](../../docs/CONCURRENCY.md)); REQ-ARCH-001 rule 3 (framework-free ports).
**Plan**: [`plan.md`](plan.md) · **Tasks**: [`tasks.md`](tasks.md) · **Payload contract**:
[`payload-contract.md`](payload-contract.md) · **Test vectors (release gate)**:
[`tests/vectors/yopass-v1.json`](../../tests/vectors/yopass-v1.json)

---

## Summary

A versioned, stateless JSON API at **`<client_api.prefix>/yopass/v1`** (default `/api/yopass/v1`) for native clients
holding a host-issued bearer token. It offers what the manage page offers, minus anything that would hand out a
ciphertext: the options, the share list (metadata only, with this viewer's actions), create from a
**client-encrypted envelope**, show one share, extend, revoke, delete, and logout.

The bundle issues and stores no token. The host validates each token through a **principal resolver port** and names
the tenant per request through a **context policy port**; the "shared with" choice comes through an **audience port**.
The access rules are the web's (`YopassAccessPolicyInterface`, `nowo_yopass.share_access_check`). The API is **off**
(no route at all) until the host names a resolver.

The share format does not change: the API takes the web's own envelope `{"v":1,"mode",…,"box"}`, validates it
strictly, and stores its canonical bytes, so the existing reveal page opens an API share in any browser. The format is
a written contract ([`payload-contract.md`](payload-contract.md)) with shared test vectors that gate every release.

---

## Owner decisions already taken (2026-12-18, host D-20261218-03, client decisions OD-1 … 14)

- **OD-2 — Password mode has no direct link.** The client shows the plain share link and tells the person to send the
  password by another channel. The API needs nothing about fragments for password mode: it returns the plain `url` in
  both modes and never builds a link with key material.
- **OD-9 — Password rules on the client.** The client refuses a password with leading or trailing white space and one
  under 8 characters. The server never sees the password and cannot enforce either; the web minimum (8, setting
  `sharing.min_password_length`) was decided in [Q-YC-15](#q-yc-15--minimum-password-length-on-the-web).
- **Web password trim bug — direction decided: refuse surrounding white space on create.** See
  [§Web password bug](#web-password-bug-found-while-writing-this-spec); only the release vehicle and the rescue of
  existing shares were open, decided 2026-12-18 ([Q-YC-16](#q-yc-16--241-patch-for-the-web-password-bug)).

---

## What exists today (2.4.0)

| Found in 2.4.0 | Consequence for this spec |
|---|---|
| Manage routes are HTML and session-based: create (`POST /tools/yopass/create`, CSRF + `Sec-Fetch-Site`), extend (JSON + `X-CSRF-TOKEN`), revoke / delete / delete-all (CSRF forms), preview (JSON, **returns the ciphertext** to the creator) | A device token has nothing to call; preview and delete-all stay off the API |
| The browser stores a JSON **envelope** in `ciphertext`: `{"v":1,"mode":"key","box":…}` or `{"v":1,"mode":"password","salt":…,"box":…}`; `box` = standard padded base64 of `nonce(24) ‖ mac(16) ‖ cipher`; the inner plaintext is `{"kind":"text","text":…}` (`yopass-crypto.ts` `encryptPayload`) | The API's `payload` **is** this envelope; `mode` is read from it (FR-YC-020 – 026) |
| `PublicShareController::show()` reads `mode` from the stored envelope to render a key or a password input; a non-JSON ciphertext is treated as a legacy key-mode box | The stored envelope must be exact; the API stores its canonical re-encoding |
| The web create validates only `ciphertext` non-blank and ≤ `max_ciphertext_bytes` (700 000), `payloadKind`, `expiresIn` / `maxReads` choices; no shape check | The API adds the strict check; the web create is unchanged apart from the password fix |
| `ShareCreateData::resolveExpiresAt()` silently falls back to the first option for an unknown id; `ShareCommands::create()` refuses it (`invalid_expiration`) | The API goes through `ShareCommands` (no silent fallback) |
| The public consume spends a read **before** the browser decrypts; the reveal controller calls `consume` again on every click of *Reveal* | A format mismatch or a wrong password burns a read (§Release gate, Q-YC-16, Q-YC-17) |
| Access: `YopassAccessPolicyInterface` + `ShareAccessGuardInterface::canManageId()` with `ShareAccessCheckEvent` (actions `view`, `preview`, `extend`, `revoke`, `delete`) | Asked by the API with a `UserRef` built from the principal |
| List scope: `ShareLister` with `share_list_query` / `share_list_result` | The API lists through the same lister and events |
| Lifecycle events carry metadata and actor ids | They gain an optional client origin (channel, token id, context, audience) |
| No rate limit on the web create | The API brings its own budgets |
| `YopassConflictListener` maps lock conflicts to 409 `CONFLICT_001` / `CONFLICT_002` | It covers the API controller in the API's error shape |
| Revoke, the last read and expiry keep the ciphertext until retention deletes the row | [Q-YC-14](#q-yc-14--blank-the-ciphertext-when-a-share-can-no-longer-be-read) |

### Web password bug (found while writing this spec)

`yopass-create-controller.ts` (around line 250) encrypts with `this.customPasswordTarget.value` **as typed**;
`share-reveal-controller.ts` (line 232) decrypts with `this.passwordTarget.value.trim()`. A password with leading or
trailing white space derives a different key on reveal: the share can **never** be revealed, and each attempt spends a
read (the reveal calls `consume` again on every click). Existing shares created with such a password are unrevealable
today. Decided direction: the web create refuses a password with surrounding white space (the OD-9 rule). Fix details
and release vehicle: [Q-YC-16](#q-yc-16--241-patch-for-the-web-password-bug).

---

## User Scenarios & Testing *(mandatory)*

### User Story 1 — Share a secret from a device (Priority: P1)

A person on a paired desktop (token with write access) types a secret, picks an expiry and a number of reads, and
creates. The client encrypts locally, posts the envelope, gets the share row with the plain `url`, adds
`#decrypt_key=<key>` itself (key mode) and copies the link. The recipient opens it in any browser once.

**Independent test**: API create with a locally kept key, then the web reveal page shows the plaintext; a second open
shows "consumed".

**Acceptance scenarios**:

1. **Given** a principal with write access, **when** it posts `{payload: <key-mode envelope>, expiry: "24h",
   max_reads: 1}` with an `Idempotency-Key`, **then** `201` with the share row, `url` and `public_path`, and the
   stored `ciphertext` equals the canonical envelope.
2. **Given** the same body with a `secret`, `plaintext`, `key`, `password`, `decrypt_key` or `mode` member, **then**
   `422 forbidden_field`, nothing stored, the value never echoed or logged.
3. **Given** any `invalid` payload of the test vectors, **then** `422 invalid_payload`.
4. **Given** the same `Idempotency-Key` and body again, **then** the same `201` answer (no second share).

### User Story 2 — Password mode (Priority: P2)

The person picks a password (≥ 8 characters, no surrounding white space: OD-9). The client derives the key with
Argon2id, posts the password-mode envelope, and shows the plain link with "send the password separately" (OD-2).

### User Story 3 — Manage from the device (Priority: P2)

The client lists the shares the person may see in the request's context (the web list), with the actions allowed per
row, and extends, revokes or deletes one. A share the person may not act on is `404`, never `403`.

### User Story 4 — Read-only device (Priority: P2)

A token approved without write access lists shares only: `/options` says `can_create: false`, every row's actions are
false, and create, extend, revoke and delete answer `403 insufficient_scope`.

### User Story 5 — Permission lost after pairing, sign-out (Priority: P2)

The host switches the module off: `403 module_forbidden` everywhere, the client hides the module and keeps its token. A
revoked token is `401 invalid_token`. `POST /logout` revokes the presented token.

### Edge cases

- API off: no route under the prefix (router 404).
- Bearer missing, blank, not `Bearer`, over 4096 bytes: `401 invalid_token`. A cookie session alone: `401`.
- Context header malformed (400 `invalid_context`), missing (400 `context_required`), refused (403
  `context_forbidden`), sent without a policy (403 `context_forbidden`).
- Path id not a usable share id: same `404` as unknown.
- Body over the cap, not JSON, not an object: 413 / 400 / 400.
- Concurrent revoke / delete of one share: one writes and dispatches the event; the other answers the state after it
  (revoke) or `404` (delete).
- Lock conflict mid-write: `409 conflict` + `CONFLICT_001` + `Retry-After` when nothing committed.

---

## Requirements *(mandatory)*

### Activation and routing

- **FR-YC-001** Configuration `nowo_yopass.client_api` (the bundle has no profiles): `principal_resolver` (service id,
  default `null`), `context_policy`, `audience_policy`, `token_revoker` (all optional), `prefix` (default `/api`),
  `context_header` (default `X-Yopass-Context`; a host sets its shared header), `module_name` (default `yopass`),
  `idempotency_ttl` (default `24 hours`), `limits.*`. Off while `principal_resolver` is `null`.
- **FR-YC-002** Route loader type `nowo_yopass_client_api`; no route while off. Prefix `<prefix>/yopass/v1`, exposed
  as `%nowo_yopass.client_api.v1_path_prefix%`. The bundle registers nothing else under `<prefix>/yopass*`, now or
  later; a v2 would be `<prefix>/yopass/v2` (Q-SEC-3).
- **FR-YC-003** Route **allowlist**, exactly these eight routes:

  | Method | Path | Needs | Policy feature | Share action |
  |---|---|---|---|---|
  | `GET` | `/options` | read | `access` | — |
  | `GET` | `/shares` | read | `access` + `list` | per row: `extend` / `revoke` / `delete` |
  | `POST` | `/shares` | write | `access` + `create` | — |
  | `GET` | `/shares/{id}` | read | `access` + `list` | `view` |
  | `POST` | `/shares/{id}/extend` | write | `access` + `revoke` | `extend` |
  | `POST` | `/shares/{id}/revoke` | write | `access` + `revoke` | `revoke` |
  | `DELETE` | `/shares/{id}` | write | `access` + `revoke` | `delete` |
  | `POST` | `/logout` | a token the resolver accepts | — | — |

  `{id}` is the share's UUID. `extend` and `delete` use the policy feature `revoke` as the web does; the host's
  delete permission is enforced per share through the access event (action `delete`). No `PUT`, `PATCH` or other
  method (405).
- **FR-YC-004** **Not exposed**, by construction: the creator preview (returns the ciphertext), delete-all, the created
  page, the access log, file shares. A test asserts no route under the prefix matches them.
- **FR-YC-005** Bearer only: no session, cookie or CSRF. The host gives the path a stateless firewall with
  `security: false`. No CORS. No realtime channel in v1 (Q-SEC-24): clients refresh on open, on a context switch,
  after their own actions and on focus.

### Ports (host-implemented, framework-free)

- **FR-YC-010** `YopassClientPrincipalResolverInterface::resolve(string $bearer, YopassClientRequest $request):
  ?YopassClientPrincipal` — asked on **every** request with the token as sent (1–4096 bytes); `YopassClientRequest`
  carries method, path, client IP and the raw context header only. `null` → `401 invalid_token`
  (`WWW-Authenticate: Bearer error="invalid_token"`): unknown, expired, revoked, another client family, a disabled or
  deleted account. Nothing is cached across requests.
- **FR-YC-011** `YopassClientPrincipal` (readonly):
  - `userId` — the person, as a creator id (`CreatorId` rules);
  - `tokenId` — stable, non-secret (`^[A-Za-z0-9][A-Za-z0-9._:-]{0,127}$`); keys budgets, idempotency and audits;
  - `canRead`, `canWrite` — the host maps its scope names (e.g. a `…:read` / `…:write` pair) to these flags;
  - `channel` — `^[a-z][a-z0-9._-]{0,31}$` (e.g. `desktop`), for audits only;
  - `contextKey` — the tenant the token is bound to, or `null`;
  - `identifier`, `roles` — optional, fill the `UserRef` given to the policy (Q-YC-7).
- **FR-YC-012** `YopassModuleForbiddenException` — the token is valid but the module is closed to the person now. The
  resolver throws it only after it validated the token (no oracle). Every route except logout answers
  `403 {"ok":false,"error":"module_forbidden","message":"Secret sharing is not available for this account.","module":<module_name>,"request_id":…}`,
  no `WWW-Authenticate`; the token's budget is spent first; the client keeps its token.
- **FR-YC-013** `YopassClientContextPolicyInterface` (optional): `contextsFor(principal)`, `allows(principal,
  contextKey)`, `includes(principal, contextKey, ShareView)`, each per request. With a policy the context header is
  **required on every route** except logout, bound tokens included (`400 context_required`, never a default), and a
  bound token's header must equal its bound key (Q-YC-13). `allows()` false → `403 context_forbidden`. `includes()`
  false → the share is left out of lists and is `404` directly. A bound token without a policy, or a header without a
  policy → `403 context_forbidden` (fail closed). Key syntax 1–128 of `[A-Za-z0-9._:-]`, alphanumeric first.
- **FR-YC-014** The checked call `YopassClientCall{principal, contextKey, audienceFilter}` is a request attribute
  (`_nowo_yopass_client`), readable through `YopassClientCallAccessor::current()` (reads the main request each time).
  Host listeners on `share_list_query` / `share_access_check` read the tenant from it on API requests instead of their
  web session context. The API never writes the person's web context.
- **FR-YC-015** `YopassClientTokenRevokerInterface` (optional) — `revoke(YopassClientPrincipal)`, used by `POST
  /logout` (Q-YC-11).
- **FR-YC-016** `YopassClientAudiencePolicyInterface` (optional, Q-YC-3):
  - `choices(YopassClientCall): list<YopassClientAudience{value, label, kind, extra}>` and `defaultChoice(call):
    ?string` — the web form's choices in this context. `extra` is a map of host scalars flattened into the JSON object
    (e.g. `project_uuid`). Each `extra` key MUST match `^[a-z][a-z0-9_]{0,31}$`, MUST NOT normalise (lower-cased,
    without `_` / `-`) to a FR-YC-030 name, and MUST NOT equal a member of `ShareRow`, of `/options` or of the
    audience object (`value`, `label`, `kind`). A key that breaks a rule is dropped and logged as a warning (key name
    only, never the value); in the test environment it throws. The FR-YC-030 walk test covers `extra`.
  - `describe(YopassClientCall, list<ShareView>): array<string shareId, YopassClientShareLabels{sharedWith?,
    creatorId?, creatorName?}>` — one batched call per page; `creatorId` is the **host's** public id of the person
    (the bundle's stored creator id is never sent).
  - The bundle stores no audience. A create `audience` must equal one of `choices()` byte for byte (else `422
    invalid_field`, `field: audience`); missing → `defaultChoice()`. The chosen value reaches the host on
    `share_created` (client origin), where the host persists it as it does for the web form. A list `audience` filter
    is validated the same way and handed to the host's list listener through `YopassClientCall::$audienceFilter`.
  - Without the port: `audience_choices: []`, `default_audience: null`, rows `shared_with: null`; an `audience` field or
    filter is `422` / `400 invalid_field`.

### Payload (FR-YC-020 – FR-YC-026)

- **FR-YC-020** `payload` is the **envelope string** of [`payload-contract.md`](payload-contract.md) §6. There is no
  `mode` member in the body: the mode is the envelope's (Q-SEC-5).
- **FR-YC-021** Strict envelope check, `422 invalid_payload` on any failure: a JSON object; members exactly `v`,
  `mode`, `box`, plus `salt` if and only if `mode` is `password`; no duplicate member; `v` is the JSON number `1`;
  `mode` ∈ `key` | `password`. `v` must be the JSON **integer literal** `1` (`1.0`, `1e0`, `true`, `"1"` refused).
  Legacy bare boxes are refused.
- **FR-YC-022** `box` decoded with `sodium_base642bin(…, SODIUM_BASE64_VARIANT_ORIGINAL)` (standard alphabet, padding
  required, no white space), re-encoded and compared (canonical), decoded length ≥ **41** (Q-YC-5).
- **FR-YC-023** `salt` (password mode) decoded the same way, exactly 16 bytes.
- **FR-YC-024** The stored `ciphertext` is the bundle's canonical re-encoding (`json_encode` with
  `JSON_UNESCAPED_SLASHES`, member order `v`, `mode`, `salt`?, `box`) — byte-identical to what the web writes.
  The **canonical** envelope longer than `max_ciphertext_bytes` (= `/options` `max_payload_bytes`) → `413
  payload_too_large`. This is the real size limit: `max_secret_chars` counts characters and does not bound the envelope
  (4-byte characters give about 2.8 MB at the default 524 288); clients check their envelope against
  `max_payload_bytes` before sending ([`payload-contract.md`](payload-contract.md) §10).
- **FR-YC-025** Password mode while `sharing.allow_custom_password` is false → `422 invalid_field` (`field: payload`,
  `reason: password_mode_disabled`) (Q-YC-4).
- **FR-YC-026** The server never sees, accepts or stores a key, a key hash, a password, a password hint or a secret
  length (Q-SEC-20). Text only: the share's payload kind is `text`; there is no `kind` member.

### Endpoints and exact JSON

All bodies `application/json; charset=utf-8`; field names snake_case (Q-YC-6). Every answer carries `Cache-Control:
no-store, private`, `Pragma: no-cache`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: no-referrer` and
`X-Request-Id`. Dates are RFC 3339 in UTC with `Z` (`2026-12-18T10:00:00Z`).

- **FR-YC-030 Member names**: no member, at any depth, whose name lower-cased without `_` and `-` equals `token`,
  `accesstoken`, `refreshtoken`, `sessiontoken`, `idtoken`, `bearer`, `secret`, `clientsecret`, `apikey`, `jwt`,
  `password`, or `ticket` with a string value (the client scrubs those to `null`, Q-SEC-19). A test walks every answer
  of the OpenAPI examples and the functional tests.

**Share row** (`ShareRow`, every share answer):

```json
{
  "id": "6f1c2b9e-3d4a-4f5b-8c6d-7e8f9a0b1c2d",
  "created_at": "2026-12-18T10:00:00Z",
  "expires_at": "2026-12-19T10:00:00Z",
  "revoked_at": null,
  "max_reads": 1,
  "reads_left": 1,
  "state": "active",
  "shared_with": { "value": "project:3f9a…", "label": "Ops", "kind": "project" },
  "creator": { "id": "u_81c2…", "name": "Ana", "is_me": true },
  "public_path": "/share/6f1c2b9e-3d4a-4f5b-8c6d-7e8f9a0b1c2d",
  "url": "https://host.example/share/6f1c2b9e-3d4a-4f5b-8c6d-7e8f9a0b1c2d",
  "actions": {
    "extend": { "expiry_options": ["24h", "7d"], "max_reads_options": [3, 10] },
    "revoke": true,
    "delete": false
  }
}
```

- `state` ∈ `active` | `expired` | `consumed` | `revoked` (`ShareView::$state`). Every state is listed until retention
  removes the row. No `mode`, no payload kind, no ciphertext, no box, no salt, no access log.
- `shared_with`, `creator.id`, `creator.name` — from `describe()`; `null` without the port. `creator.is_me` — the
  bundle's constant-time id compare (always present).
- `url` — absolute: the **API request's origin** (scheme, host, port, as the framework resolves them) followed by
  `public_path`; no query, no fragment (Q-YC-8). The host MUST make that origin trustworthy: `framework.trusted_hosts`
  for the API path, or a fixed `router.request_context` / `default_uri` used for these URLs (documented in SECURITY).
  A client refuses any `url` whose origin differs from the API base it was configured with.
- **`public_path` format** (desktop question 2026-12-18): always `<host prefix>/<id>` — the host's
  `web_ui.path_prefix` and `routes.public_show.path` (default `/share/{id}`), so the prefix differs per host; the last
  segment is the lower-case id. Enforced twice: the container build refuses to turn the API on when
  `routes.public_show.path` does not end with `/{id}` as its only share placeholder (`{_locale}` allowed in the prefix)
  or holds `?`, `#` or `%`; and every row is checked before it is sent (plain segments only, no query, fragment,
  `%`-escape, userinfo or dot segment, `url` = origin + `public_path`) — a link that breaks a rule is a `500`, never a
  row. A client still checks the invariants itself.
- **Row invariants** (every `ShareRow`, tested on every answer): `public_path` is always present; `url` = origin +
  `public_path`; the last path segment of both is the `id`; `id` is a **lower-case canonical UUID**
  (`^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$`); `public_path` and `url` carry no query, fragment,
  userinfo, `%`-escape or `.` / `..` segment. Every id in every answer (`Location`, `items[].id`, idempotent replays)
  is lower-case.
- `actions` — each `false` unless the principal `canWrite` **and** the policy `canRevoke` **and** the guard grants the
  action for this share. `extend` is `false` or the options that would really extend now: expiry ids whose new expiry
  (from now) is later than `expires_at`, max-reads options greater than `max_reads`; `false` when both lists are empty
  or the share is revoked, or its ciphertext was blanked (consumed, or purged after expiry; ZMT-M2). `preview` is never
  reported.

**FR-YC-040 `GET /options`** — the API's `me`:

```json
{
  "api_version": 1,
  "context": "org:9b2f…",
  "contexts": [ { "key": "personal", "label": "Personal" }, { "key": "org:9b2f…", "label": "Acme" } ],
  "scopes": { "read": true, "write": true },
  "can_list": true,
  "can_create": true,
  "can_extend": true,
  "can_revoke": true,
  "can_delete": true,
  "modes": ["key", "password"],
  "default_mode": "key",
  "allow_custom_password": true,
  "min_password_length": 8,
  "allow_embed_in_url": true,
  "default_embed_in_url": false,
  "show_remember_notice": true,
  "expiry_options": [
    { "id": "1h", "seconds": 3600, "label": "1 hour" },
    { "id": "24h", "seconds": 86400, "label": "24 hours" },
    { "id": "7d", "seconds": 604800, "label": "7 days" }
  ],
  "default_expiry": "1h",
  "max_reads_options": [1, 3, 10],
  "default_max_reads": 1,
  "audience_choices": [
    { "value": "personal", "label": "Only me", "kind": "personal" },
    { "value": "project:3f9a…", "label": "Ops", "kind": "project", "project_uuid": "3f9a…" }
  ],
  "default_audience": "personal",
  "max_payload_bytes": 700000,
  "max_secret_chars": 524288,
  "min_box_bytes": 41,
  "envelope_version": 1,
  "key_fragment_param": "decrypt_key",
  "page_size": 20,
  "server_logout": true,
  "idempotency": { "create": "required", "other_writes": "optional", "ttl_seconds": 86400 },
  "limits": { "per_ip_per_minute": 300, "per_token_per_minute": 60, "writes_per_token_per_minute": 30, "creates_per_person_per_minute": 10, "logout_per_token_per_minute": 10 }
}
```

- `can_list` = policy `canList` ∧ `canRead`; `can_create` = policy `canCreate` ∧ `canWrite`; `can_extend` /
  `can_revoke` / `can_delete` = policy `canRevoke` ∧ `canWrite` (rows still decide per share).
- `modes` lists `password` only while `allow_custom_password` is true; `default_mode` from `default_encryption`
  (`auto` → `key`). `allow_embed_in_url` / `default_embed_in_url` concern key mode only (OD-2).
- `min_password_length`: `sharing.min_password_length` (default 8, Q-YC-15).
- `context` / `contexts`: the request's context key and `contextsFor()`. Without a context policy: `context: null`,
  `contexts: []`.
- `key_fragment_param`: informational; fixed to `decrypt_key` in v1 (the reveal page reads only that name). A client
  builds `url#decrypt_key=<key>` and does not take the name from the server.
- `limits`: the five budgets of FR-YC-050 (`0` = that budget is off).
- `expiry_options[].seconds` = the interval measured from now. Labels: the bundle's translations
  (`yopass.expires.<id>`) negotiated from `Accept-Language`, fallback `en`.
- `max_secret_chars` (desktop question 2026-12-18): published for clients only and **not enforced by the server**,
  which never sees the text. It counts **Unicode code points of the trimmed text**, exactly as the web does
  (`[...text.trim()].length`, the create form's counter and submit check). The only server-side size limit is
  `max_payload_bytes` on the canonical envelope (`413`, FR-YC-024); an envelope whose text has more than
  `max_secret_chars` code points but fits `max_payload_bytes` is accepted (tested with the `size-at-limit` vector).
- `max_payload_bytes` = `max_ciphertext_bytes`; `max_secret_chars` = `max_secret_chars` (client-side only);
  `page_size` = `shares.list_page_size`. Values follow the 2.3 runtime settings on every request.

**FR-YC-041 `GET /shares?page=1&state=any&audience=…`** — `page` ≥ 1 (clamped), `state` ∈ `any` | `active` |
`inactive`, optional `audience` (FR-YC-016). Newest first. `ShareLister` with the principal as viewer (the host's list
listeners scope it exactly as the web list, Q-YC-1), then `includes()`, then `describe()` once.

```json
{ "items": [ ShareRow ], "page": 1, "last_page": 1, "total": 12, "page_size": 20 }
```

`total` and `last_page` come from the lister's count query, **before** `includes()`: they are upper bounds, and a page
may hold fewer rows than `page_size` when `includes()` drops some. The host's list listener scopes the query to the
context (Q-YC-1), so `includes()` normally drops nothing; a row it drops is logged as a warning (share id and context
only) because it means the listener and the context policy disagree. Query count constant in the page size.

**FR-YC-042 `POST /shares`** — header `Idempotency-Key` (Q-YC-10); body, a flat JSON object:

```json
{
  "payload": "{\"v\":1,\"mode\":\"key\",\"box\":\"QEFCQ0RFRkdISUpLTE1OT1BRUlNUVVZXYbgSu5SwrNKx9GpZ6esONjE1PhBUNZkQ5C0UGRyrdtO6Uj4gT3l9q4unUK+araM8u0YadM7Vp3AtKW4AEYEuTvDYRk/a\"}",
  "expiry": "24h",
  "max_reads": 1,
  "audience": "project:3f9a…"
}
```

`201`, `Location: <prefix>/yopass/v1/shares/<id>`, body = the `ShareRow` (with `public_path`, as every row). A replay
with the same key and body answers `201` again with the share's **current** row (`Idempotent-Replayed: true` header).
Processing order, each step refusing before the next:

1. **Raw body**: media type `application/json`, with or without parameters (`; charset=utf-8` accepted; a `charset`
   other than `utf-8` → `415`), else `415 unsupported_media_type`; ≤ `2 × max_ciphertext_bytes + 4096` bytes on
   `Content-Length` and on the bytes read (else `413 payload_too_large`) — a coarse transport cap only: the envelope is
   a JSON string inside the body, and escaping (`\"`, `\/`) can nearly double it; valid JSON, an object, depth ≤ 2
   (else `400 invalid_json`). The size that counts is the **canonical envelope** (step 4, FR-YC-024).
2. **Forbidden members** (`422 forbidden_field`, `field` = the member name when it matches
   `^[A-Za-z][A-Za-z0-9_-]{0,31}$`, never its value): any member whose name, lower-cased without `_` / `-`, is
   `secret`, `plaintext`, `text`, `key`, `decryptkey`, `decryptionkey`, `password`, `passphrase`, `passwordhint`,
   `hint`, `keyhash`, `length`, `mode`, `kind`, `data`, `file`, `content`; then any member outside `payload`,
   `expiry`, `max_reads`, `audience`. Nothing is stored, logged or put in an event.
3. **Idempotency** (Q-YC-10): missing or malformed key (`^[A-Za-z0-9_-]{16,128}$`) → `400 idempotency_key_required` /
   `idempotency_key_invalid`; a key this token already used with another body hash → `422 idempotency_key_reused`;
   same body → replay.
4. **Payload**: FR-YC-020 – FR-YC-026.
5. **Options**: `expiry` (missing → `default_expiry`) and `max_reads` (missing → `default_max_reads`; a JSON integer,
   never coerced) must be configured values, else `422 invalid_field` with `field`; `audience` per FR-YC-016.
6. **Write** through `ShareCommands::create()` (retention purge of the creator's old shares first, then the insert; no
   silent fallback), creator `CreatorId(principal.userId)`, payload kind `text`, client origin attached.

**FR-YC-043 `GET /shares/{id}`** — the `ShareRow`. Unknown or unusable id, guard refuses `view`, `includes()` false →
`404 not_found` (one body).

**FR-YC-044 `POST /shares/{id}/extend`** — body `{"expiry"?: "7d", "max_reads"?: 3}` (at least one; other members →
`422 forbidden_field`); optional `Idempotency-Key`. `200` the `ShareRow`. The new expiry is computed from now.
`ShareExtendException` mapping: `not_found` → `404 not_found`; `revoked` → `409 share_revoked`; `unreadable` (the
ciphertext was blanked: consumed, or purged after expiry; owner decision 2026-12-18, ZMT-M2) → `409 share_unreadable`;
`invalid_expiration` /
`invalid_max_reads` → `422 invalid_field` (`field`); `nothing_to_extend` → `422 invalid_field` (`reason:
nothing_to_extend`); `expiration_not_extended` / `max_reads_not_increased` → `409 not_extended` (`field`).

**FR-YC-045 `POST /shares/{id}/revoke`** — no body (`{}` accepted); optional `Idempotency-Key`. `200` the row with
`state: "revoked"`. Idempotent: a revoked share answers the same `200` and dispatches no event. The row stays until
retention or delete.

**FR-YC-046 `DELETE /shares/{id}`** — optional `Idempotency-Key`. `204`, no body; refused by the host's delete rule
(guard action `delete`) → `404`; a second delete → `404` (with the same `Idempotency-Key` → `204` replay).

**FR-YC-046a Cleaning up a share the client cannot use** (desktop question 2026-12-18). A client that refuses the
`url` of a `201` (another origin than its API base, or a row that breaks the invariants) holds no usable link; it
discarded the key, so the stored envelope can never be read by anyone. There is **no** unconditional delete for the
creator: `DELETE` keeps every check (write flag, policy `canRevoke`, the host's `delete` rule, `includes()`), because a
host may forbid deletions (retention, audit) and the API never bypasses the web's rules. The `201` row's `actions` are
authoritative for the request's context: `actions.delete: true` means an immediate `DELETE shares/{id}` with the same
token and context answers `204` (budgets aside); `false` means it would be refused. The client then: `DELETE` when
`actions.delete`; else `POST …/revoke` when `actions.revoke` (blanks the ciphertext, Q-YC-14); else leaves the share
to expire. It never retries the create with the same `Idempotency-Key` to "fix" the link (a replay returns the same
row). Tested: create then delete at once; a host rule that refuses `delete` makes the row's `actions.delete` false and
the `DELETE` a `404`; a principal without `canRevoke` gets `actions.delete: false` and `403 feature_forbidden`.

**FR-YC-047 `POST /logout`** (Q-YC-11) — `204` for any presented token, valid or not (no oracle); only a token the
resolver accepts (or answers with `YopassModuleForbiddenException`) reaches the revoker; no scope or context check;
per-IP and a per-token logout budget; `401` only without a Bearer header. Without a revoker: `204` and
`/options.server_logout: false`.

**FR-YC-048** Share routes check, in this order: guard (`canManageId()` with the route's action) → `includes()` →
command. Any refusal is the same `404`, audited (reason `not_found`). No `403` per share.

### Read-only principals (Q-SEC-25)

- **FR-YC-049** A principal without `canWrite`: `/options` `scopes.write: false` and `can_create`, `can_extend`,
  `can_revoke`, `can_delete` all `false`; every row's `actions` all `false`; `POST /shares`, extend, revoke and
  `DELETE` answer `403 insufficient_scope` (`WWW-Authenticate: Bearer error="insufficient_scope"`) before any body
  parsing, idempotency or write budget. A principal without `canRead` gets the same `403` on the read routes.

### Errors

- **FR-YC-090** Envelope `{"ok": false, "error": "<code>", "request_id": "<id>"}`, plus `field` / `reason` where noted,
  `code` on 409 conflicts, `message` and `module` on `module_forbidden`. `X-Request-Id` on every answer: an incoming
  8–128 `[A-Za-z0-9._-]` value is kept, else a random one; a registered `CorrelationIdProviderInterface` wins. No error
  body carries a submitted value.

| Status | Codes |
|---|---|
| 400 | `invalid_json`, `invalid_context`, `context_required`, `invalid_field` (query parameters), `idempotency_key_required`, `idempotency_key_invalid` |
| 401 | `invalid_token` (with `WWW-Authenticate`) |
| 403 | `insufficient_scope` (with `WWW-Authenticate`), `context_forbidden`, `module_forbidden`, `feature_forbidden` (the policy denies `list` / `create` / `revoke` to this person) |
| 404 | `not_found` |
| 405 | `method_not_allowed` (with `Allow`), the JSON envelope |
| 409 | `conflict` (`code: CONFLICT_001`, `Retry-After`), `conflict_committed` (`code: CONFLICT_002`), `share_revoked`, `share_unreadable`, `not_extended` |
| 413 | `payload_too_large` |
| 415 | `unsupported_media_type` |
| 422 | `forbidden_field`, `invalid_payload`, `invalid_field`, `idempotency_key_reused` |
| 429 | `rate_limited` (with `Retry-After` in seconds) |

- **FR-YC-093 Unmatched requests**: with the API on, any path under `<prefix>/yopass/v1` that matches no route
  answers `404 not_found` and a known path with another method `405 method_not_allowed` + `Allow`, both in the JSON
  envelope (no HTML error page). With the API off there is no route: the `404` is the host's own page. The OpenAPI
  parity test covers both answers.
- **FR-YC-091 REQ-RUNTIME-003**: `YopassConflictListener` covers the API controller. `409 conflict` + `CONFLICT_001` +
  `Retry-After` when nothing committed (retry the same request with the same `Idempotency-Key`); `409
  conflict_committed` + `CONFLICT_002` when part may have committed (re-read before retrying). Create: the retention
  purge commits before the insert, so a conflict on the insert after a purge is `CONFLICT_002`; with the idempotency
  claim as the insert's first statement, a retry with the same key never creates a second share. Extend, revoke,
  delete: the existing conditional writes. Reads never answer 409. `503` when the host configured the conflict policy
  so.
- **FR-YC-092** Check order: API on → per-IP budget → Bearer → resolver (module forbidden: token budget, then 403) →
  per-token budget → read / write flag (`insufficient_scope`) → context → policy feature (`module_forbidden` for
  `canAccess` false, `feature_forbidden` otherwise) → write and create budgets → route.

### Rate limits (Q-SEC-17)

- **FR-YC-050** Framework rate limiters (fixed window, cache pool shared across workers), published in `/options`
  `limits` (numbers: Q-YC-2):

  | Budget | Default | Key |
  |---|---|---|
  | per IP (IPv4, IPv6 per /64), before the token | 300/min | `client_api.limits.per_ip_per_minute` |
  | per token | 60/min | `client_api.limits.per_token_per_minute` |
  | per token, writes (create, extend, revoke, delete) | 30/min | `client_api.limits.writes_per_token_per_minute` |
  | per person, creates | 10/min | `client_api.limits.creates_per_person_per_minute` |
  | per token, logout | 10/min | `client_api.limits.logout_per_token_per_minute` |

  `0` disables one budget. Spent → `429 rate_limited` + `Retry-After` (seconds). Behind a proxy the host sets
  `trusted_proxies` for the API path.

### Events and audit (Q-SEC-29)

- **FR-YC-060** `ShareClientOrigin{channel, tokenId, contextKey, audience}` (scalars) on `ShareCreatedEvent`,
  `ShareExtendedEvent`, `ShareRevokedEvent`, `ShareDeletedEvent`: `getClientOrigin(): ?ShareClientOrigin` and
  `getChannel(): ?string` (null for web and console), as a trailing optional constructor argument (BC). With the
  existing getters (actor id, share id, expiry, max reads, old / new values) the host writes "actor, action, share,
  expiry, max reads, audience, via <channel>, device <token id>". The events never carry the ciphertext, its length,
  the client IP or the user agent.
- **FR-YC-061** `YopassClientApiDeniedEvent{reason, tokenId?, userId?, ipPrefix?, route}` for every refusal from the
  resolver step on, `404`s included; never the token, the raw header, a body value or a full IP (IPv4 /24, IPv6 /64).
- **FR-YC-062** The bundle never logs API bodies.

### Idempotency (Q-SEC-16, Q-YC-10)

- **FR-YC-065** New store `yopass_client_idempotency` (ORM table and MongoDB collection): `(token_id, key)` unique, body
  SHA-256, route, share id, status, created at; rows older than `client_api.idempotency_ttl` are removed by the
  existing purge command and opportunistically on create. The claim is the first statement of the create's unit of
  work, so two concurrent requests with one key produce one share (REQ-RUNTIME-003). It holds no secret and no body.
- **FR-YC-066 Idempotency rules**:
  - (a) **Nothing is stored** for an answer that is not a success: a `4xx` before the insert, a `429`, a `409` or a
    `5xx` leaves no row (the claim rolls back with the unit of work). Retrying with the same key and body is allowed
    and is processed as new.
  - (b) **Concurrent requests with one key**: the second blocks on the unique claim; once the first commits it
    replays the first's `201`; if the wait times out or the first is still open it answers `409 conflict`
    (`CONFLICT_001`, `Retry-After`). Never a second share, never a `500`.
  - (c) The **body hash** is the SHA-256 of the canonical JSON of the **parsed members after defaults** (`payload`
    as its canonical envelope, `expiry`, `max_reads`, `audience`, keys sorted, no white space), not of the raw bytes:
    the same request with different white space or member order is a replay; omitting a member equals sending its
    default.
  - (d) A replay **after delete** answers `404 not_found`; a replay **after revoke** answers `201` with the current row
    (`state: "revoked"`).

### Worker mode, GDPR

- **FR-YC-070** Stateless (FrankenPHP worker mode, kernel reset false): nothing request-specific in service properties;
  the call in request attributes; limiters in the cache pool. Worker test: two principals, two contexts, 500 rounds,
  a grant flip and a logout mid-way, flat memory.
- **FR-YC-071** Writes use the existing units of work; the only schema change is the idempotency store (FR-YC-065).
- **FR-YC-072** GDPR: no new personal data beyond the idempotency rows (pseudonymous token id, a hash, a share id,
  24 h). Answers carry metadata and host-supplied labels. Erasure (`deleteAllOf()`) also removes the person's
  idempotency rows; retention and export unchanged. Denied events carry an IP prefix only.

### Documentation

- **FR-YC-080** `docs/API.md`, `docs/openapi/yopass-client-v1.yaml` (parity test), `docs/PAYLOAD.md` (from
  [`payload-contract.md`](payload-contract.md)), and CONFIGURATION, USAGE, SECURITY (threat model; body logging MUST be
  off on the API path; `trusted_hosts` or a fixed request context for the API path so `url` cannot be steered by a
  `Host` header; links with `#decrypt_key=` in clipboards and chat tools — Q-SEC-30), CONCURRENCY,
  FRANKENPHP-WORKER-AUDIT, UPGRADING 2.5.0, CHANGELOG.

### Release gate (shared test vectors)

- **FR-YC-095** [`tests/vectors/yopass-v1.json`](../../tests/vectors/yopass-v1.json) is the single source of the share
  format. **Both** the Vitest suite (`yopass-crypto.test.ts`: decrypt every vector, re-encrypt with the fixed nonce and
  compare `box` and `envelope` byte for byte, derive `keyHex` in password mode) **and** PHPUnit (the envelope
  validator accepts every vector and refuses every `invalid` case; the canonical re-encoding equals `envelope`;
  `ShareEncryptionService` decrypts key-mode vectors; Argon2id gives `keyHex`; the size vectors hit the limit) read it.
  A release is blocked when either suite fails, or when the file changes without a CHANGELOG entry (a format change is
  an envelope `v` bump). Its SHA-256 is published in `docs/PAYLOAD.md` so clients can pin it. From the 2.5.0 tag the file is **immutable**: any
  change to the format is envelope `"v":2` and a new file (`yopass-v2.json`); v1 and its file stay as they are. The
  file is shipped first in 2.4.1 (Vitest gate) and may still gain cases until 2.5.0.
- **FR-YC-096** Reveal never spends a read on a share it cannot reveal by construction (Q-YC-17): the show page and
  the consume refuse, without a consume, a stored ciphertext that is neither a valid v1 envelope nor a legacy box.

### Key entities

- Values: `YopassClientPrincipal`, `YopassClientRequest`, `YopassClientCall`, `YopassClientContext`,
  `YopassClientAudience`, `YopassClientShareLabels`, `ShareClientOrigin`.
- Persisted: the idempotency record (FR-YC-065).

---

## Security analysis

### Assets and trust boundaries

Plaintext and key exist only on the client. The ciphertext is stored by the bundle and handed out only by the public
consume (once per read), never by this API. Share metadata is visible per the web's rules. Device tokens are the
host's.

### Threats and mitigations

| Threat | Mitigation |
|---|---|
| Server sees plaintext or key | Body allowlist of four members; key / password / hint / length names refused first (`forbidden_field`) and never logged; the payload is checked as an envelope and stored as the bundle's own re-encoding; answers carry the plain URL only; the server never builds a keyed link. Not verifiable by the server: that the client really encrypted — the client's contract. Host: no request-body logging on the API path (documented MUST) |
| Ciphertext exfiltration with a stolen token | No route returns a ciphertext (preview not routed) |
| Token theft | Revocation checked on every request; read-only tokens change nothing; a write token can create (rate-limited), revoke or delete manageable shares (availability), all audited with channel and token id; logout revokes |
| Enumeration | UUID v4 ids (122 random bits); foreign, unknown, out-of-context and unusable ids give one `404`, audited; per-IP and per-token budgets |
| Oracle on token validity | Only a validated token produces `module_forbidden`; logout answers `204` for any token |
| Replay | TLS (host). Create requires an `Idempotency-Key`: a replay returns the same share; revoke and delete are idempotent; extend refuses a non-increasing change (`not_extended`) |
| Size DoS | Body cap before and while reading; JSON depth 2; only `box` / `salt` decoded, with `sodium_base642bin`; the server never runs Argon2id; per-IP budget before the resolver |
| CSRF / ambient authority | No cookie or session read; no CORS |
| Tenant confusion | Context required per request with a policy; bound tokens fail closed; `includes()` filters every share answer |
| Host-header poisoning of `url` | `url` is the request origin + `public_path`: hosts MUST set `trusted_hosts` (or a fixed `router.request_context` / `default_uri`) for the API path (SECURITY); clients refuse a `url` on another origin than their API base; row invariants (FR-YC-040 rows) are tested |
| Client scrubbing hides fields | No member name collides with the client's credential names (FR-YC-030) |
| Format mismatch burns the recipient's read | Shared vectors gate the release (FR-YC-095); the API refuses malformed envelopes; the show page refuses a malformed stored ciphertext before any consume (FR-YC-096); the web reveal keeps the consumed ciphertext for password retries (Q-YC-16) |
| Weak password | Argon2id interactive as the web; clients refuse < 8 characters (OD-9); web minimum: Q-YC-15 |
| Key in clipboard / chat previews | Documented in SECURITY; chat tools should not unfurl share links and should mask `#decrypt_key=` in previews (the chat tool's side, outside this spec) |

### Worker-mode statelessness

FR-YC-070. The accessor reads the request stack each time; limiter keys are hashes of the token id, the person id and
the IP prefix.

### GDPR

FR-YC-072.

---

## Success Criteria *(mandatory)*

- **SC-001 Refusal tests** (one functional test per row): API off → 404; no / blank / oversized Bearer → 401; resolver
  `null` → 401; `module_forbidden` → 403 with `module`; read-only principal on create, extend, revoke, delete → 403
  `insufficient_scope`, `/options` `can_create: false`, rows' actions all false; policy denies `create` → 403
  `feature_forbidden`; context missing / malformed / refused / bound-without-policy → 400 / 400 / 403 / 403; foreign
  or out-of-context share on show, extend, revoke, delete → 404; each forbidden member name (case and separator
  variants) → 422 with nothing stored; unknown member → 422; every `invalid` vector → 422 `invalid_payload`;
  `size-over-limit` → 413; password mode while disabled → 422; missing / reused `Idempotency-Key` → 400 / 422; wrong
  content type → 415; budgets → 429 + `Retry-After`; preview, delete-all, created and access-log paths under the
  prefix → 404 (not routed); an unknown path under the prefix → JSON `404 not_found`; a wrong method → JSON `405
  method_not_allowed` + `Allow`; `"v":1.0` / `"v":true` → 422 `invalid_payload`; the `min-box-41` edge case → 201.
- **SC-002 Round trip (PHPUnit)**: every vector of `tests/vectors/yopass-v1.json` created through the API; the public
  consume returns a `ciphertext` byte-equal to the vector's `envelope`; decryption gives the vector's `text`.
- **SC-003 Round trip (Playwright, demo stack)**: Node encrypts a fresh secret with the bundle's own
  `libsodium-wrappers-sumo`, creates it through the API with a demo token, Chromium opens `url#decrypt_key=…`, reveals
  and reads it; a second open shows consumed. Password mode: the test types the password on the plain link. The demo
  logs contain neither key nor plaintext.
- **SC-004** List query count constant from 1 to 50 shares.
- **SC-005** No answer, event or log line contains `box`, `salt`, a key or plaintext; no answer member name collides
  with FR-YC-030.
- **SC-006** Worker test passes with flat memory.
- **SC-007** OpenAPI parity (routes and error codes, both ways).
- **SC-008** 100 % statement coverage of new classes; PHPStan max; house REQ audit GO.
- **SC-009 Release gate**: the FR-YC-095 suites are green in CI on the release SHA, and the SHA-256 in
  `docs/PAYLOAD.md` equals the file's.

---

## Assumptions

- The host issues device tokens, maps its scopes to `canRead` / `canWrite`, and keeps its tenant and audience rules in
  its list / access listeners, reading the API's context through `YopassClientCallAccessor`.
- Host-side pieces stay host-side: the capabilities document and its module / link entries (Q-SEC-23, 26), the device
  family and its refusals (Q-SEC-27).
- Text shares only in v1.
- Version **2.5.0** (the idempotency store is an additive migration in a minor, documented in UPGRADING).

---

## Q-SEC map

How each client contract point (Q-SEC-1 … 30) is answered.

| Q-SEC | Topic | Answered by |
|---|---|---|
| 1 | Route table | FR-YC-003 (eight routes incl. logout, UUID ids, nothing else); list `audience` filter FR-YC-041 / FR-YC-016 |
| 2 | Logout | FR-YC-047, FR-YC-015; Q-YC-11 |
| 3 | Prefix | FR-YC-002 |
| 4 | Payload = envelope, strict | FR-YC-020 – FR-YC-024; minimum length Q-YC-5 (41 vs 40) |
| 5 | `mode` twice | FR-YC-020: no body `mode` (sending one is `forbidden_field`) |
| 6 | Inner format | payload-contract §3; text only, FR-YC-026 (no `kind` member, hence no `invalid_payload_kind`) |
| 7 | Argon2id pinned | payload-contract §2 ("pinned for v1", change ⇒ `v:2`) |
| 8 | Password white space | §Owner decisions (OD-9, web direction decided); Q-YC-16 (release and rescue); Q-YC-15 (minimum length) |
| 9 | Test vectors | FR-YC-095, SC-009, `tests/vectors/yopass-v1.json` (SHA-256 in the payload contract) |
| 10 | Size | FR-YC-040 (`max_secret_chars`, `max_payload_bytes`), FR-YC-042 step 1 and FR-YC-024 (`413 payload_too_large`, cap + 4096) |
| 11 | Expiry / reads | FR-YC-042 steps 5–6 (`ShareCommands::create`, `422 invalid_field` + `field`), FR-YC-040 (`expiry_options [{id, seconds, label}]`, defaults) |
| 12 | Extend | FR-YC-044 (mapping, from now, returns the row), ShareRow `actions.extend` options |
| 13 | Revoke vs delete | FR-YC-045, FR-YC-046; blanking the ciphertext: Q-YC-14 |
| 14 | Create answer | FR-YC-042 (row + `url` + `public_path`; the path follows the host's route config) |
| 15 | Link options | FR-YC-040 (`allow_custom_password`, `allow_embed_in_url`, `default_mode`, `show_remember_notice`) |
| 16 | Idempotency | FR-YC-065, FR-YC-042 step 3; Q-YC-10 |
| 17 | Rate limits | FR-YC-050 (published in `/options`); numbers Q-YC-2 |
| 18 | Errors | FR-YC-090 (shape, `insufficient_scope`, `forbidden_field`, `invalid_field`, `invalid_payload`, 413) |
| 19 | Key names | FR-YC-030 |
| 20 | Key never on server | FR-YC-026, FR-YC-042 step 2 |
| 21 | Shared with | FR-YC-016 (`audience_choices [{value, label, kind, …extra}]`, `default_audience`, create `audience`, rows `shared_with`); model Q-YC-3; context from the header FR-YC-013 |
| 22 | List | FR-YC-041 (`{items, page, last_page, total}`, 20 per page from `list_page_size`, newest first, all states), ShareRow (`creator {id, name, is_me}`, no mode) |
| 23 | Web link | Host (capabilities document); the bundle adds no per-share web URL |
| 24 | Realtime | FR-YC-005 (none in v1) |
| 25 | No write scope | FR-YC-049 |
| 26 | Capabilities | Host; bundle side FR-YC-012 (`module_forbidden`) |
| 27 | Device family | Host |
| 28 | Context | FR-YC-013 (required on every route with a policy); Q-YC-13; organisation-only accounts: the host policy's `allows()` |
| 29 | Audit | FR-YC-060, FR-YC-061 |
| 30 | Clipboard / chat | FR-YC-080 (SECURITY) and the security table; chat unfurl / masking belongs to the chat tool |

---

## Owner decisions on the Q-YC questions (2026-12-18)

The owner accepted every question below as recommended on 2026-12-18. Each question keeps its options for the record;
the line **Decided** under it is binding.

| Q-YC | Decision (owner, 2026-12-18) |
|---|---|
| 1 | A — the web's list in the request's context |
| 2 | A — FR-YC-050 defaults, configurable, published |
| 3 | A — optional audience port; the bundle stores no audience |
| 4 | A — password mode while `allow_custom_password` is true |
| 5 | A — minimum 41 decoded box bytes |
| 6 | A — snake_case |
| 7 | A — `UserRef` from the principal; the default checker decides on its roles without a token user |
| 8 | A — plain URL on every row |
| 9 | A — `ShareClientOrigin{channel, tokenId, contextKey, audience}` |
| 10 | A — `Idempotency-Key` required on create, new store |
| 11 | A — `POST /logout` with the optional revoker |
| 12 | A — `client_api.module_name`, default `yopass` |
| 13 | A — context header required on every route with a policy |
| 14 | A — blank the ciphertext on revoke, last read and (purge) expiry |
| 15 | A — `sharing.min_password_length`, default 8 |
| 16 | A — 2.4.1 now: refuse surrounding white space on create, reveal as typed then trimmed, keep the first read's ciphertext for retries |
| 17 | A — show / consume refuse a malformed stored envelope without spending a read (2.5.0) |

## Questions as asked (decided 2026-12-18)

### Q-YC-1 — What `GET /shares` lists

**Decided** 2026-12-18 (owner): **A**, as recommended.

- **A** The web's list (`ShareLister` with the host's list listeners: own shares plus those shared with the person's
  organisation / projects), then `includes()`. *(recommended: one rule, no drift)*
- **B** Only the principal's own shares.

### Q-YC-2 — Rate-limit numbers

**Decided** 2026-12-18 (owner): **A**, as recommended.

- **A** FR-YC-050 defaults (300/min IP, 60/min token, 30/min writes per token, 10 creates/min per person, 10
  logouts/min per token), configurable, published. *(recommended)*
- **B** Same plus a per-person create budget on the web create (web behaviour change, separate spec).
- **C** Only per-IP and per-token.

### Q-YC-3 — Audience model

**Decided** 2026-12-18 (owner): **A**, as recommended.

- **A** Optional audience port; the bundle validates against the choices and hands the value to the host on
  `share_created`; it stores nothing. *(recommended: the audience is a host concept today)*
- **B** A stored audience column and a generic model in the bundle (migration, both drivers).

### Q-YC-4 — Password mode through the API

**Decided** 2026-12-18 (owner): **A**, as recommended.

- **A** Allowed while `sharing.allow_custom_password` is true (the web's switch), listed in `modes`. *(recommended)*
- **B** Key mode only in v1.
- **C** A separate switch `client_api.allow_password_mode`.

### Q-YC-5 — Minimum box length

**Decided** 2026-12-18 (owner): **A**, as recommended.

- **A** 41 decoded bytes (nonce + MAC + at least one plaintext byte). *(recommended: an empty plaintext can never
  reveal; any real text payload is ≥ 66 bytes)*
- **B** 40 bytes (the client plan's figure).

### Q-YC-6 — JSON field names

**Decided** 2026-12-18 (owner): **A**, as recommended.

- **A** snake_case (`max_reads`, `expires_at`, `can_create`). *(recommended: the consuming client's contract and the
  host's other device APIs use it)*
- **B** camelCase.

### Q-YC-7 — The access policy without a security token

**Decided** 2026-12-18 (owner): **A**, as recommended.

The role-based default `ConfigurableYopassAccessChecker` reads the security token's roles; the stateless API has none.

- **A** The API passes a `UserRef` from the principal (`userId`, `identifier`, `roles`); the default checker decides on
  `UserRef::$roles` when the security token holds no user (web unchanged). *(recommended)*
- **B** The API skips the policy (resolver + guard only).
- **C** A separate client access policy port.

### Q-YC-8 — `url` on list rows

**Decided** 2026-12-18 (owner): **A**, as recommended.

- **A** Every row carries the plain public URL. *(recommended: it opens nothing without the key or password, and lets
  the client copy a password-mode link again)*
- **B** Only on the create answer.

### Q-YC-9 — What the events carry

**Decided** 2026-12-18 (owner): **A**, as recommended.

- **A** `ShareClientOrigin{channel, tokenId, contextKey, audience}`. *(recommended: the audit needs "via …", the
  device and the audience)*
- **B** `channel` only; the rest through the accessor.

### Q-YC-10 — Idempotency on create

**Decided** 2026-12-18 (owner): **A**, as recommended.

- **A** `Idempotency-Key` **required** on create, optional on extend / revoke / delete; per token, 24 h; same body →
  replay `201` with the current row; another body → `422 idempotency_key_reused`; a new bundle table / collection
  (FR-YC-065). *(recommended: what the client asks for, and the only safe answer to a lost `201`)*
- **B** Same, stored in the cache pool (no migration; no atomic claim across workers on every adapter).
- **C** None in v1.

### Q-YC-11 — Logout route

**Decided** 2026-12-18 (owner): **A**, as recommended.

- **A** `POST /logout` with the optional revoker port, `204` for any token. *(recommended: the client plan asks for
  it, as the other device APIs have)*
- **B** No route; the host's sign-out cascade only.

### Q-YC-12 — `module_forbidden` module name

**Decided** 2026-12-18 (owner): **A**, as recommended.

- **A** `client_api.module_name`, default `yopass`. *(recommended)*
- **B** Fixed `yopass`.

### Q-YC-13 — Context header for bound tokens

**Decided** 2026-12-18 (owner): **A**, as recommended.

- **A** With a policy the header is required on every route, bound tokens included (it must equal the bound key).
  *(recommended: the client sends it always; one rule)*
- **B** Bound tokens may omit it.

### Q-YC-14 — Blank the ciphertext when a share can no longer be read

**Decided** 2026-12-18 (owner): **A**, as recommended.

- **A** Revoke and the last read set `ciphertext` to `''` in the same conditional write; expired shares are blanked by
  the purge command; the row (metadata) stays until retention. *(recommended: data minimisation; nothing can read it
  any more)*
- **B** Keep as today (until retention deletes the row).
- **C** Only on revoke.

### Q-YC-15 — Minimum password length on the web

**Decided** 2026-12-18 (owner): **A**, as recommended.

The server never sees the password; only the web page and clients can check it. Clients refuse < 8 (OD-9).

- **A** New setting `sharing.min_password_length` (default **8**), enforced by the web create page and published in
  `/options` `min_password_length`. *(recommended: one rule for web and clients; affects new shares only)*
- **B** The setting with default `0` (off); hosts opt in.
- **C** No web minimum.

### Q-YC-16 — 2.4.1 patch for the web password bug

**Decided** 2026-12-18 (owner): **A**, as recommended.

The fix direction is decided (refuse surrounding white space on create). Open: when, and whether to rescue existing
shares.

- **A** Ship **2.4.1 now**, before 2.5.0: (1) the create page refuses a password with leading or trailing white space
  (message, no submit); (2) the reveal page tries the password **as typed** first and the trimmed value second (the
  read is already spent, so the second derivation costs nothing), which rescues existing shares when the recipient
  types the password exactly; (3) the reveal page keeps the consumed ciphertext in memory, so a mistyped password can
  be retried without spending another read. CHANGELOG *Fixed*; no GHSA (availability, no confidentiality).
  *(recommended: today every such share burns its reads and can never be opened)*
- **B** 2.4.1 with (1) only; (2) and (3) in 2.5.0.
- **C** Everything in 2.5.0.

### Q-YC-17 — Validate the stored envelope before a read is spent

**Decided** 2026-12-18 (owner): **A**, as recommended.

- **A** In 2.5.0, the show page and the consume refuse, **without** spending a read, a stored ciphertext that is
  neither a valid v1 envelope (FR-YC-021 – 023) nor a legacy bare box; the page says the share is damaged.
  *(recommended: a cheap server-side check that guards against any future writer bug. A wrong key or password cannot be
  detected before decryption; Q-YC-16 (3) covers retries)*
- **B** No server-side check (the API's strict create and the vectors suffice).
