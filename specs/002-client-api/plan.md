# Implementation Plan: client API for device tokens (2.5.0)

**Branch**: `spec/client-api` (spec only; implementation on its own branch after the owner answers Q-YC-1 … Q-YC-17)
**Date**: 2026-12-18 · **Spec**: [`spec.md`](spec.md) · **Tasks**: [`tasks.md`](tasks.md)

## Summary

Add a stateless bearer JSON API at `<prefix>/yopass/v1`, modelled on ChatKitBundle's client API v1 (guard, call
attribute, ports, error envelope, OpenAPI parity test), calling the bundle's existing share services so the access
rules and the units of work stay those of the web. The plan assumes every Q-YC is answered as recommended; a
different answer changes only the unit named in the question.

## Technical context

- **Language / runtime**: PHP 8.2+ (bundle floor), Symfony 7.4 / 8.x, FrankenPHP worker mode with kernel reset off.
- **Dependencies**: none new. `symfony/rate-limiter` becomes a suggested dependency, needed only when the API is on
  (the extension fails the build with a clear message when the API is configured without it). `ext-sodium` is already
  required by the bundle's test helper; the API needs only `sodium_base642bin` / `sodium_bin2base64`.
- **Storage**: one additive table / collection, the idempotency store (FR-YC-065); nothing else changes.
- **Testing**: PHPUnit (unit, functional on the test kernel, worker loop), Playwright on the `demo/symfony8` stack
  for the round trip, the OpenAPI parity test.
- **Constraints**: REQ-ARCH-001 rule 3 (ports framework-free: scalars and readonly values only), REQ-RUNTIME-003,
  worker statelessness, 100 % coverage of new classes, PHPStan max.

## Constitution check

- Deny by default: API off without a resolver; no route outside the allowlist; per-share refusals are 404.
- Zero knowledge kept: no route returns a ciphertext; secret-looking fields refused first; the server never builds a
  keyed link.
- No second copy of the rules: policy, guard, lister and commands are the web's.
- Backward compatible: new optional constructor arguments only; `ShareCommandsInterface` unchanged.

## Units

### New: `src/ClientApi/`

- `YopassClientApiRouteLoader` — routing type `nowo_yopass_client_api`; registers the seven allowlisted routes under
  `<prefix>/yopass/v1`, nothing while off.
- `YopassClientApiGuard` — the check chain of FR-YC-049 (IP budget, Bearer, resolver, token budget, scope, context,
  policy feature, write / create budgets), stores `YopassClientCall` in the request attribute, dispatches
  `YopassClientApiDeniedEvent`, `notFound()` helper that audits and throws.
- `YopassClientApiController` — `options`, `list`, `create`, `show`, `extend`, `revoke`, `delete`; builds `ShareRow`s.
- `YopassClientBody` — FR-YC-042 steps 1–2: body cap, JSON shape, forbidden member names, member allowlist.
- `Envelope\ShareEnvelopeV1` (`src/Envelope/`, shared with the web) — FR-YC-020 – FR-YC-024: strict envelope parse
  (members, duplicates, `v`, `mode`, salt iff password), `box` / `salt` decoding with `sodium_base642bin(ORIGINAL)` +
  canonical re-encode, length rules, canonical re-encoding. Also used by the show / consume check (FR-YC-096).
- `YopassClientShareRows` — `ShareView` + guard answers + `describe()` labels + router URL → row array (batched).
- `YopassClientApiException` — status, code, headers, optional extra keys; rendered by a `kernel.exception` listener
  scoped to the API controller (error envelope, `X-Request-Id`, hardening headers).
- `YopassClientRequestId` — keep / make the request id; prefers a registered `CorrelationIdProviderInterface`.
- `YopassModuleForbiddenException` — FR-YC-012.
- `YopassClientIdempotency` — FR-YC-065: claim, replay, reuse check; repository for ORM and MongoDB; purge hook.
- `YopassClientCallAccessor` — reads the call from the main request (no state).

### New: ports and values (`src/ClientApi/Contract`, `src/ClientApi/Model`)

- `YopassClientPrincipalResolverInterface`, `YopassClientContextPolicyInterface`, `YopassClientAudiencePolicyInterface`,
  `YopassClientTokenRevokerInterface`.
- `YopassClientPrincipal`, `YopassClientRequest`, `YopassClientCall`, `YopassClientContext`, `YopassClientAudience`,
  `YopassClientShareLabels`.

### New: events

- `Event\ShareClientOrigin` (value), `Event\YopassClientApiDeniedEvent` (+ constant in `YopassEvents`).

### Changed

- `Configuration` / `YopassExtension`: `client_api` node, services only when on, limiter factories, container parameter
  `nowo_yopass.client_api.v1_path_prefix`, build-time checks (resolver service exists and implements the interface;
  rate limiter component present).
- `ShareCreatedEvent`, `ShareExtendedEvent`, `ShareRevokedEvent`, `ShareDeletedEvent`: trailing optional
  `?ShareClientOrigin $clientOrigin = null`, `getClientOrigin()`, `getChannel()`.
- `ShareCreator`, `ShareExtender`, `ShareRevoker`, `ShareDeleter`, `ShareCommands` (internal): optional
  `?ShareClientOrigin` parameter threaded to the events. The public `ShareCommandsInterface` keeps its signatures
  (an origin-aware method can come in 3.0).
- `ConfigurableYopassAccessChecker`: decide on `UserRef::$roles` when the security token holds no user (Q-YC-9 A).
- `YopassConflictListener`: the API controller in the JSON set, answering the API error envelope.
- `PublicShareController::show()` / `consume()`: refuse a stored ciphertext that is neither a valid v1 envelope nor a
  legacy box, without spending a read (Q-YC-17 A).
- Web assets (2.4.1, Q-YC-16 A): `yopass-create-controller.ts` refuses a password with surrounding white space;
  `share-reveal-controller.ts` tries the password as typed, then trimmed, and keeps the consumed ciphertext for
  retries; optional `sharing.min_password_length` (Q-YC-15).
- Retention / revoke / consume (Q-YC-14 A): blank the ciphertext in the same conditional writes.
- Translations: none new for the API (labels reuse `yopass.expires.*`); `module_forbidden` message is English in the
  body (clients show their own text), as ChatKit.

## Decisions

- **The payload is the web's envelope**, validated strictly and stored as the bundle's canonical re-encoding: the
  reveal page's `mode` is always right, and the API cannot store arbitrary JSON.
- **Strict base64**: `sodium_base642bin` with `SODIUM_BASE64_VARIANT_ORIGINAL` and a re-encode comparison; never
  `base64_decode()` (accepts unpadded input, line breaks and non-zero unused bits — see `tests/vectors/yopass-v1.json` `invalid`).
- **Secret-material check before anything else**, on normalised top-level key names; refusal carries no value; the
  controller never logs the body.
- **Same access path as the web**: `YopassAccessDecider` with a `UserRef` from the principal, then
  `ShareAccessGuardInterface::canManageId()` per share and action, then the context policy's `includes()`.
- **List = the web's lister** with a `UserRefSecurityUser` viewer, so host listeners scope it as on the web; they read
  the tenant from `YopassClientCallAccessor` on API requests.
- **Idempotency store** (Q-YC-10 A): the claim is the first statement of the create's unit of work; 409 semantics
  documented per route.
- **One vector file, two suites**: `tests/vectors/yopass-v1.json` read by Vitest and PHPUnit is the release gate
  (FR-YC-095).
- **Response hardening** reuses `PublicShareController::hardenSecretResponse()` plus `X-Request-Id`.

## Project structure

```text
specs/002-client-api/
├── spec.md
├── plan.md
├── tasks.md
├── payload-contract.md          # becomes docs/PAYLOAD.md
└── vectors/
    ├── generate.php             # php-sodium, deterministic vectors -> tests/vectors/yopass-v1.json
    └── check.mjs                # cross-check with libsodium-wrappers-sumo 0.8.4

tests/vectors/yopass-v1.json     # release gate, read by Vitest and PHPUnit

src/ClientApi/                   # new (see Units)
src/ClientApi/Contract/          # ports
src/ClientApi/Model/             # values
src/Event/ShareClientOrigin.php
src/Event/YopassClientApiDeniedEvent.php
docs/API.md                      # new
docs/PAYLOAD.md                  # new
docs/openapi/yopass-client-v1.yaml   # new
tests/Unit/ClientApi/…           # payload, principal, guard, rows
tests/Integration/ClientApi/…    # functional routes, refusals, round trip, worker loop, OpenAPI parity, query budget
demo/symfony8/…                  # test resolver + token for the demo, Playwright round trip
```

## Test plan

- **Release gate (Vitest + PHPUnit)**: FR-YC-095 over `tests/vectors/yopass-v1.json`.
- **Unit**: `ShareEnvelopeV1` and `YopassClientBody` against every vector, negative case and forbidden name;
  principal / context / request id patterns; member-name scrub list (FR-YC-030).
- **Functional (test kernel, ORM + MongoDB)**: every row of SC-001; happy paths; 409 mapping with a forced lock
  conflict (`CONFLICT_001` on extend / revoke / delete / create-before-insert, `CONFLICT_002` after a committed purge).
- **Round trip (PHPUnit)**: SC-002 over the four vectors.
- **Round trip (Playwright)**: SC-003 — Node encrypts with the bundle's `libsodium-wrappers-sumo`, creates through the
  API with a demo token, Chromium opens `url#decrypt_key=…` and reveals; password mode types the password; a second
  open shows consumed; demo logs grepped for the key and plaintext.
- **Worker**: 500 rounds, two principals, two contexts, a grant flip, a token revoked mid-way, flat memory.
- **Query budget**: list of 1 vs 50 shares, same query count.
- **OpenAPI parity**: routes and error codes both ways.

## Rollout

- 2.4.1 patch first (Q-YC-16 A): web password white-space refusal, reveal as-typed-then-trimmed, ciphertext kept
  for retries; the vector file and its Vitest suite land with it.
- 2.5.0 minor; UPGRADING: run the migration (idempotency store); nothing else to do unless you turn the API on;
  hosts that scope lists or access by tenant in listeners read the API's context from `YopassClientCallAccessor`.
- House REQ audit (bundle-req-audit) before the tag; audit GO required as for the other client APIs.

## Complexity tracking

| Item | Why needed | Simpler alternative rejected because |
|---|---|---|
| Three ports (resolver, context, audience) | Token store, tenant and audience are host concepts | Folding context and audience into the resolver would make the principal carry per-request choices and duplicate the web's list rules |
| Origin threaded through internal services | Events must carry the channel without request-state in services | A request-scoped holder service would hold state in worker mode |
