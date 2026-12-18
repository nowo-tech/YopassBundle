# Tasks: client API for device tokens (2.5.0) and the web password fix (2.4.1)

**Input**: [`spec.md`](spec.md), [`plan.md`](plan.md), [`payload-contract.md`](payload-contract.md)
**Status**: not started — blocked on the owner's answers to Q-YC-1 … Q-YC-17 (spec §Open questions)

Format: `[ID] [P?] [Story] Description` — `[P]` can run in parallel (different files).

## Phase 0: Decisions

- [ ] T000 Record the owner's Q-YC answers in `spec.md` (Clarifications) and adjust FR / JSON where an answer differs
      from the recommendation

## Phase 1: 2.4.1 patch — web password bug and the release gate (Q-YC-16 A)

- [ ] T001 [P] Vitest suite over `tests/vectors/yopass-v1.json` in `yopass-crypto.test.ts`: decrypt every vector,
      re-encrypt with the fixed nonce (`box`, `envelope` byte-equal), Argon2id gives `keyHex` (FR-YC-095)
- [ ] T002 [P] PHPUnit suite over the same file: `ShareEncryptionService` decrypts key-mode vectors, `sodium_crypto_pwhash`
      gives `keyHex`, canonical re-encoding equals `envelope`
- [ ] T003 CI: both suites required on the release SHA; a change of the vector file needs a CHANGELOG entry;
      SHA-256 published in `docs/PAYLOAD.md` (SC-009)
- [ ] T004 `yopass-create-controller.ts`: refuse a password with leading or trailing white space (translated message in
      the 7 locales, no submit); Vitest
- [ ] T005 `share-reveal-controller.ts`: try the password as typed, then trimmed; keep the consumed ciphertext in
      memory so a retry does not call `consume` again; Vitest + Playwright (one-read share, wrong password, then right
      password reveals)
- [ ] T006 CHANGELOG *Fixed* / UPGRADING note on unrevealable shares created with surrounding white space; release 2.4.1
      through the house flow

## Phase 2: Setup (2.5.0)

- [ ] T010 `client_api` configuration node, extension wiring (services only when on), container parameter
      `nowo_yopass.client_api.v1_path_prefix`, build-time checks (resolver interface, rate limiter present)
- [ ] T011 [P] Route loader `nowo_yopass_client_api` with the eight-route allowlist (FR-YC-002 – FR-YC-004)
- [ ] T012 [P] Idempotency store: entity / document, mappings for both drivers, migration notes, purge hook (FR-YC-065)

## Phase 3: Foundational

- [ ] T020 [P] Ports and values: resolver, context policy, audience policy, token revoker, principal, request, call,
      context, audience, share labels, `YopassModuleForbiddenException`
- [ ] T021 [P] `ShareClientOrigin`, `YopassClientApiDeniedEvent`, `YopassEvents` constant; optional origin on the four
      lifecycle events (BC)
- [ ] T022 Thread `?ShareClientOrigin` through `ShareCreator`, `ShareExtender`, `ShareRevoker`, `ShareDeleter`,
      `ShareCommands` (internal signatures only)
- [ ] T023 `YopassClientApiGuard` (FR-YC-092 order, budgets FR-YC-050, context FR-YC-013, read-only FR-YC-049, denied
      events FR-YC-061), `YopassClientCallAccessor`
- [ ] T024 Error rendering (FR-YC-090), request id, hardening headers; `YopassConflictListener` for the API (FR-YC-091)
- [ ] T025 `ConfigurableYopassAccessChecker` decides on `UserRef::$roles` without a token user (Q-YC-7 A); web
      unchanged (tests)
- [ ] T026 `ShareEnvelopeV1` strict validator and canonical encoder (FR-YC-020 – FR-YC-024) — PHPUnit over every vector,
      size vector and `invalid` case of `tests/vectors/yopass-v1.json`

## Phase 4: User Story 1 — create from a device (P1) 🎯 MVP

- [ ] T030 [US1] `YopassClientBody` (raw body, forbidden members, allowlist) and `POST /shares` with idempotency
- [ ] T031 [US1] `GET /options` (all FR-YC-040 members)
- [ ] T032 [US1] Functional refusal tests for create (SC-001 create rows) and the PHPUnit round trip over every vector
      (SC-002)

## Phase 5: User Story 2 — password mode (P2)

- [ ] T040 [US2] Password-mode gate (`allow_custom_password`), `modes`, optional `sharing.min_password_length`
      (Q-YC-15) published in `/options` and enforced by the web create page

## Phase 6: User Story 3 — manage from the device (P2)

- [ ] T050 [US3] `YopassClientShareRows` (guard actions incl. `extend` options, `describe()` batch, plain URL)
- [ ] T051 [US3] `GET /shares` (lister, `includes()`, `audience` filter, paging), `GET /shares/{id}`
- [ ] T052 [US3] Extend, revoke, delete with the 404 rules (FR-YC-048), the extend mapping and the 409 mapping
- [ ] T053 [P] [US3] Functional tests: foreign / out-of-context / unusable ids 404 on every share route; concurrent revoke
      and delete; query budget 1 vs 50 (SC-004)

## Phase 7: User Stories 4–5 — read-only, module forbidden, logout (P2)

- [ ] T060 [US4] Read-only principal: `/options` flags, row actions, `403 insufficient_scope` on every write before any
      body work (FR-YC-049)
- [ ] T061 [US5] `module_forbidden` path; `401` for `null`; no-oracle test; `POST /logout` with and without a revoker

## Phase 8: Reveal safety and data minimisation

- [ ] T070 Show / consume refuse a malformed stored ciphertext without spending a read (FR-YC-096, Q-YC-17 A)
- [ ] T071 Blank the ciphertext on revoke, last read and (purge) expiry (Q-YC-14 A), both drivers, CONCURRENCY note

## Phase 9: Cross-cutting

- [ ] T080 [P] Worker loop test (FR-YC-070)
- [ ] T081 [P] SC-005: no `box` / `salt` / key / plaintext in answers, events or logs; member-name scrub list (FR-YC-030)
- [ ] T082 [P] Not-routed test: preview, delete-all, created, access log (FR-YC-004)
- [ ] T083 Demo: test resolver + revoker + token in `demo/symfony8`, stateless firewall, route import
- [ ] T084 Playwright round trip (SC-003), key and password mode
- [ ] T085 [P] `docs/openapi/yopass-client-v1.yaml` + parity test (SC-007)
- [ ] T086 [P] Docs: `docs/API.md`, `docs/PAYLOAD.md` (from `payload-contract.md`, with the vector SHA-256),
      CONFIGURATION, USAGE, SECURITY, CONCURRENCY, FRANKENPHP-WORKER-AUDIT, UPGRADING 2.5.0, CHANGELOG
- [ ] T087 Baseline traceability: `specs/001-baseline/code-inventory.md` rows for the new classes
- [ ] T088 **Release gate** (SC-009) green, coverage 100 % of new classes, PHPStan max; house REQ audit GO; release
      2.5.0 through the house flow

## Dependencies

- T000 first. Phase 1 (2.4.1) can ship before the rest; T001–T003 are reused by 2.5.0. Phase 2 → Phase 3 → stories.
  US1 is the 2.5.0 MVP; T040 needs T026; Phase 6 needs T023 / T024; T084 needs T030 and T083; T088 last.
