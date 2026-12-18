# Client API (v1)

Since **2.5.0**. A stateless bearer API for device clients (a desktop app, a browser extension, a CLI): list, create,
extend, revoke and delete the person's shares without the web pages. The client encrypts locally (the server never sees
the secret, the key or the password) and sends the envelope of [PAYLOAD.md](PAYLOAD.md). Machine-readable contract:
[openapi/yopass-client-v1.yaml](openapi/yopass-client-v1.yaml) (a test keeps it in step with the code). Specification:
`specs/002-client-api/spec.md`.

## Table of contents

- [Turning it on](#turning-it-on)
- [Ports the host implements](#ports-the-host-implements)
- [Routes](#routes)
- [Creating a share](#creating-a-share)
- [Share rows](#share-rows)
- [Idempotency](#idempotency)
- [Errors](#errors)
- [Rate limits](#rate-limits)
- [Events and audit](#events-and-audit)
- [Worker mode and concurrency](#worker-mode-and-concurrency)

## Turning it on

The API is **off** and has no route until a principal resolver is configured:

```yaml
# config/packages/nowo_yopass.yaml
nowo_yopass:
    client_api:
        principal_resolver: App\Yopass\DeviceTokenResolver   # required: turns the API on
        context_policy: App\Yopass\TenantPolicy                # optional (multi-tenant hosts)
        audience_policy: App\Yopass\TenantPolicy               # optional ("shared with")
        token_revoker: App\Yopass\DeviceTokenResolver          # optional (POST /logout)
        prefix: /api                                           # routes under <prefix>/yopass/v1
        # context_header: X-Yopass-Context
        # module_name: yopass
        # idempotency_ttl: 24 hours
        # limits: { per_ip_per_minute: 300, per_token_per_minute: 60, writes_per_token_per_minute: 30,
        #           creates_per_person_per_minute: 10, logout_per_token_per_minute: 10 }
```

```yaml
# config/routes/nowo_yopass.yaml (next to the bundle's web routes)
nowo_yopass_client_api:
    resource: .
    type: nowo_yopass_client_api
```

```yaml
# config/packages/security.yaml: no session firewall on the API path (the resolver authenticates every request)
security:
    firewalls:
        yopass_api:
            pattern: ^/api/yopass/v1
            security: false
```

Requirements: `symfony/rate-limiter` and a `cache.app` pool (the budgets), a relational database or MongoDB (the
idempotency store). With `database.driver: custom` on a non-relational platform the API cannot be turned on (the build
fails). The container build also refuses an API whose `routes.public_show.path` does not end with `/{id}`.

## Ports the host implements

All in `Nowo\YopassBundle\ClientApi\Contract` (framework-free); values in `Nowo\YopassBundle\ClientApi\Model`.

| Port | Required | Role |
|---|---|---|
| `YopassClientPrincipalResolverInterface::resolve(string $bearer, YopassClientRequest $request): ?YopassClientPrincipal` | yes | Called on every request with the token as sent. `null` → `401 invalid_token`. Throw `YopassModuleForbiddenException` (after validating the token) when the person may not use the module now → `403 module_forbidden`. Nothing is cached across requests. |
| `YopassClientContextPolicyInterface` | no | `contextsFor()`, `allows()`, `includes()`: the tenant of each request (header `X-Yopass-Context`, required on every route but logout when a policy exists). Without a policy, a header or a context-bound token is refused (`403 context_forbidden`, fail closed). |
| `YopassClientAudiencePolicyInterface` | no | `choices()`, `defaultChoice()`, `describe()`: the "shared with" choices of a create, and the labels of rows (one batched `describe()` per page). The bundle stores no audience: the chosen value reaches the host on `share_created`. |
| `YopassClientTokenRevokerInterface` | no | `revoke(YopassClientPrincipal)` for `POST /logout`. Without it `/options.server_logout` is `false`. |

`YopassClientPrincipal` carries `userId` (the share creator id), `tokenId` (stable, non-secret: budgets, idempotency and
audits), `canRead` / `canWrite`, `channel` (e.g. `desktop`), an optional bound `contextKey`, and optional `identifier` /
`roles` for the web access policy. Host listeners on `share_list_query` / `share_access_check` read the request's
tenant from `YopassClientCallAccessor::current()` on API requests.

## Routes

Paths relative to `<prefix>/yopass/v1`. Every other path under it answers `404 not_found`, another method `405
method_not_allowed` (JSON, with `Allow`). The creator preview, delete-all, the created page, the access log and file
shares are not exposed.

| Method | Path | Scope | Answer |
|---|---|---|---|
| `GET` | `/options` | read | What this token may do in this context, and the create options |
| `GET` | `/shares?page=&state=any\|active\|inactive&audience=` | read | `{items, page, last_page, total, page_size}`, newest first |
| `POST` | `/shares` | write | `201` the row, `Location` |
| `GET` | `/shares/{id}` | read | the row |
| `POST` | `/shares/{id}/extend` | write | `200` the row (`{"expiry"?, "max_reads"?}`, expiry from now) |
| `POST` | `/shares/{id}/revoke` | write | `200` the row (idempotent; the ciphertext is blanked) |
| `DELETE` | `/shares/{id}` | write | `204` |
| `POST` | `/logout` | any token | `204` for any presented token (no oracle) |

`state=active|inactive` is filtered in the repository query: one page is loaded and `total` / `last_page` count the
shares in that state (before the context policy's `includes()`, so an upper bound). A host list listener that overrides
the list receives the state (see [CONFIGURATION.md](CONFIGURATION.md)).

Any share the token may not see (another person's, another context, refused by the host's access rules, unknown) is
the same `404 not_found`. A principal without `canWrite` gets `403 insufficient_scope` on every write before any body is
read; without `canRead`, on the read routes.

`/options` publishes, among others: `scopes`, `can_*`, `modes`, `default_mode`, `allow_custom_password`,
`min_password_length` (`sharing.min_password_length`, default 8), `expiry_options [{id, seconds, label}]`,
`max_reads_options`, `audience_choices`, `max_payload_bytes`, `max_secret_chars`, `min_box_bytes`, `page_size`,
`server_logout`, `idempotency` and `limits`. `max_payload_bytes` is the only size the server enforces (on the canonical
envelope, `413`); `max_secret_chars` counts Unicode code points of the trimmed text, as the web does, and is for
clients only.

## Creating a share

```http
POST /api/yopass/v1/shares
Authorization: Bearer <token>
X-Yopass-Context: org:acme
Idempotency-Key: 3f0c9a2e-7b1d-4c55-9e0f-1a2b3c4d5e6f
Content-Type: application/json

{"payload":"{\"v\":1,\"mode\":\"key\",\"box\":\"…\"}","expiry":"24h","max_reads":1,"audience":"team"}
```

`payload` is the envelope string ([PAYLOAD.md](PAYLOAD.md)), checked strictly (`422 invalid_payload`) and stored in
its canonical form. There is no `mode` member: the mode is the envelope's. Members that could carry secret material
(`secret`, `text`, `key`, `password`, `hint`, `mode`, `data`, …) and any member outside `payload`, `expiry`,
`max_reads`, `audience` answer `422 forbidden_field` (the member name only, never its value), and nothing is stored or
logged. The client builds the link itself: `url` of the answer, plus `#decrypt_key=<key>` in key mode.

If the client cannot use the returned `url` (another origin than its API base, or a row that breaks the rules below),
it cleans up with the row's `actions`: `DELETE` when `actions.delete` is true, else `POST …/revoke` when
`actions.revoke` is true, else it leaves the share to expire (nobody holds its key). It never retries the create with
the same key.

## Share rows

```json
{
  "id": "6f1c2b9e-3d4a-4f5b-8c6d-7e8f9a0b1c2d",
  "created_at": "2026-12-18T10:00:00Z", "expires_at": "2026-12-19T10:00:00Z", "revoked_at": null,
  "max_reads": 1, "reads_left": 1, "state": "active",
  "shared_with": {"value": "team", "label": "Team", "kind": "group"},
  "creator": {"id": "u_81c2", "name": "Ann", "is_me": true},
  "public_path": "/share/6f1c2b9e-3d4a-4f5b-8c6d-7e8f9a0b1c2d",
  "url": "https://secrets.example/share/6f1c2b9e-3d4a-4f5b-8c6d-7e8f9a0b1c2d",
  "actions": {"extend": {"expiry_options": ["24h", "7d"], "max_reads_options": [3, 10]}, "revoke": true, "delete": true}
}
```

- `state`: `active`, `expired`, `consumed` or `revoked`; every state is listed until retention removes the row. No
  mode, no ciphertext, no access log.
- `public_path` is always `<host prefix>/<id>` (`web_ui.path_prefix` + `routes.public_show.path`): plain segments, no
  query, fragment or `%`-escape, last segment the lower-case id. `url` is the API request's origin followed by
  `public_path`. Both are checked before every answer; a host misconfiguration is a `500`, never a bad link. Set
  `framework.trusted_hosts` (and `trusted_proxies` behind a proxy) so the origin cannot be forged by a `Host` header.
- `actions` follow the host's rules for this request's principal and context; `actions.delete: true` means an
  immediate `DELETE` with the same token and context answers `204`.

## Idempotency

`Idempotency-Key` (`^[A-Za-z0-9_-]{16,128}$`) is **required** on `POST /shares` and optional on the other writes. The
same key and body replays the first answer (`Idempotent-Replayed: true`; a create replays the share's current row); the
same key with another body is `422 idempotency_key_reused`. Records live `client_api.idempotency_ttl` (24 hours) in
the `yopass_client_idempotency` table (ORM) or collection (MongoDB) (`table_prefix` without its trailing `_`, then
`_client_idempotency`) and are removed by `nowo:yopass:purge-old-shares` and on create. With the ORM the claim is the
first statement of the insert's unit of work: two concurrent creates with one key produce one share; the second replays
the first or answers `409 conflict` (`CONFLICT_001`, `Retry-After`). A failed write leaves no record. Erasure
(`ShareCommands::deleteAllOf()`) removes the person's records.

Without a transaction around the claim and the insert (MongoDB, the custom driver), the claim is written first as
pending and completed after the insert; a request releases or completes only its own claim. A pending claim whose
request died is treated as abandoned after `YopassClientIdempotency::PENDING_LEASE_SECONDS` (60 s): until then a retry
with that key answers `409 CONFLICT_001`, afterwards the key is processed as new (a share the dead request may have
inserted stays, without its key). A `409` that persists longer than that needs the user's decision, not a new key.

**Optional keys (extend, revoke, delete) protect sequential retries only.** The key is looked up before the write and
remembered after it, not claimed first: two concurrent requests with the same key both run (the guard checks both), so
the second may answer `409 not_extended`, a second `share_extended` event, or `404` for a delete, instead of a replay.

## Errors

`{"ok": false, "error": "<code>", "request_id": "<id>"}` plus `field` / `reason` where useful, `code` on `409`, and
`message` / `module` on `module_forbidden`. Every answer carries `X-Request-Id` (an incoming 8–128 `[A-Za-z0-9._-]`
value is kept; a registered `nowo-tech/correlation-contract` provider wins), `Cache-Control: no-store, private`,
`X-Content-Type-Options: nosniff` and `Referrer-Policy: no-referrer`.

| Status | Codes |
|---|---|
| 400 | `invalid_json`, `invalid_context`, `context_required`, `invalid_field` (query), `idempotency_key_required`, `idempotency_key_invalid` |
| 401 | `invalid_token` (`WWW-Authenticate: Bearer`) |
| 403 | `insufficient_scope`, `context_forbidden`, `module_forbidden`, `feature_forbidden` |
| 404 | `not_found` |
| 405 | `method_not_allowed` (`Allow`) |
| 409 | `conflict` (`CONFLICT_001`, `Retry-After`), `conflict_committed` (`CONFLICT_002`), `share_revoked`, `share_unreadable` (extend of a share whose ciphertext was blanked: consumed or purged after expiry), `not_extended` |
| 413 | `payload_too_large` |
| 415 | `unsupported_media_type` |
| 422 | `forbidden_field`, `invalid_payload`, `invalid_field`, `idempotency_key_reused` |
| 429 | `rate_limited` (`Retry-After`) |

## Rate limits

Fixed one-minute windows in `cache.app` (shared by every worker of one server), published in `/options.limits`; `0`
turns one off. The budgets are approximate: the windows are fixed (up to twice a budget across a window boundary) and
not locked, so concurrent requests can overshoot one slightly. **On several servers, back `cache.app` with a shared pool
(Redis or similar)**; a filesystem pool counts per server. Requests whose client IP is unknown share one per-IP bucket,
and behind a proxy every client looks like the proxy: set `framework.trusted_proxies`.

| Budget | Default |
|---|---|
| per IP (IPv4, IPv6 per /64), before the token is resolved | 300 |
| per token | 60 |
| per token, writes | 30 |
| per person, creates | 10 |
| per token, logout | 10 |

## Events and audit

`ShareCreatedEvent`, `ShareExtendedEvent`, `ShareRevokedEvent` and `ShareDeletedEvent` carry
`getClientOrigin(): ?ShareClientOrigin` (`channel`, `tokenId`, `contextKey`, `audience`) and `getChannel()`; both are
`null` for the web and the console. `YopassClientApiDeniedEvent` (`nowo_yopass.client_api_denied`) reports every refusal
from the resolver step on with a reason, the token id, the person, an IP prefix (/24, /64) and the route — never the
token, a body value or a full IP. The bundle never logs API bodies.

## Worker mode and concurrency

Nothing request-specific is kept in services: the checked call is a request attribute, the budgets live in the cache
pool, and the resolver and policies are asked on every request (FrankenPHP worker mode with `kernel.reset` off is
tested with two principals in two contexts over 500 requests). Storage conflicts answer `409` through the bundle's
conflict listener, as for the web; see [CONCURRENCY.md](CONCURRENCY.md).
