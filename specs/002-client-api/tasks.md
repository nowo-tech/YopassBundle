# Tasks: client API for device tokens (2.5.0)

**Input**: [`spec.md`](spec.md), [`plan.md`](plan.md), [`payload-contract.md`](payload-contract.md)
**Status**: not started — blocked on the owner's answers to Q-YC-1 … Q-YC-16 (spec §Open questions)

Format: `[ID] [P?] [Story] Description` — `[P]` can run in parallel (different files).

## Phase 0: Decisions

- [ ] T000 Record the owner's Q-YC answers in `spec.md` (Clarifications section) and adjust FR / JSON where an answer
      differs from the recommendation

## Phase 1: Setup

- [ ] T001 `client_api` configuration node, extension wiring (services only when on), container parameter
      `nowo_yopass.client_api.v1_path_prefix`, build-time checks (resolver interface, rate limiter present)
- [ ] T002 [P] Route loader `nowo_yopass_client_api` with the seven-route allowlist (FR-YC-002 – FR-YC-004)

## Phase 2: Foundational

- [ ] T010 [P] Ports and values: `YopassClientPrincipalResolverInterface`, `YopassClientContextPolicyInterface`,
      `YopassClientAudiencePolicyInterface`, `YopassClientPrincipal`, `YopassClientRequest`, `YopassClientCall`,
      `YopassClientContext`, `YopassClientAudience`, `YopassClientShareLabels`, `YopassModuleForbiddenException`
- [ ] T011 [P] `ShareClientOrigin`, `YopassClientApiDeniedEvent`, `YopassEvents` constant; optional origin on the four
      lifecycle events (BC)
- [ ] T012 Thread `?ShareClientOrigin` through `ShareCreator`, `ShareExtender`, `ShareRevoker`, `ShareDeleter`,
      `ShareCommands` (internal signatures only)
- [ ] T013 `YopassClientApiGuard` (FR-YC-049 order, budgets FR-YC-050, context rules FR-YC-013, denied events
      FR-YC-061), `YopassClientCallAccessor`
- [ ] T014 Error rendering: `YopassClientApiException`, exception listener, `YopassClientRequestId`, hardening headers;
      `YopassConflictListener` mapping for the API (FR-YC-043)
- [ ] T015 `ConfigurableYopassAccessChecker` decides on `UserRef::$roles` without a token user (Q-YC-9 A) + tests that
      the web behaviour is unchanged

## Phase 3: User Story 1 — create from a device (P1) 🎯 MVP

- [ ] T020 [US1] `YopassClientPayload`: raw body cap, JSON shape, secret-material names, field allowlist, strict
      base64 (`sodium_base642bin` ORIGINAL + canonical re-encode), min 41 bytes, salt 16 bytes, canonical envelope
- [ ] T021 [P] [US1] Unit tests over `vectors/test-vectors.json` (vectors and negative cases; envelope bytes)
- [ ] T022 [US1] `POST /shares` + `GET /options` (`features`, expirations, max reads, limits, encryption, audiences)
- [ ] T023 [US1] Functional refusal tests for create (SC-001 create rows) and the PHPUnit round trip (SC-002)

## Phase 4: User Story 2 — password mode (P2)

- [ ] T030 [US2] Password mode gate (`allow_custom_password`), salt rules, `features.passwordMode`; tests incl. V3/V4

## Phase 5: User Story 3 — manage from the device (P2)

- [ ] T040 [US3] `YopassClientShareRows` (guard actions, `describe()` batch, URL without fragment)
- [ ] T041 [US3] `GET /shares` (lister + `includes()`, paging, state filter), `GET /shares/{id}`
- [ ] T042 [US3] `POST /shares/{id}/extend`, `POST /shares/{id}/revoke`, `DELETE /shares/{id}` with the 404 rules
      (FR-YC-048) and the 409 mapping
- [ ] T043 [P] [US3] Functional tests: foreign / out-of-context / unusable ids 404 on every share route; concurrent
      revoke and delete; query budget 1 vs 50 (SC-004)

## Phase 6: User Story 4 — permission lost (P2)

- [ ] T050 [US4] `module_forbidden` path (token budget first, no `WWW-Authenticate`, `module` from config) + tests;
      `401` for `null`; no oracle test (unknown token never 403)

## Phase 7: User Story 5 — integrator (P3) and cross-cutting

- [ ] T060 [P] Worker loop test (FR-YC-070, 500 rounds, flat memory)
- [ ] T061 [P] SC-005: no `box` / `salt` / key / plaintext in answers, events or captured logs
- [ ] T062 [P] Not-routed test: preview, delete-all, created, access log under the prefix (FR-YC-004)
- [ ] T063 Demo: test resolver + token in `demo/symfony8`, stateless firewall, route import
- [ ] T064 Playwright round trip (SC-003): key mode and password mode, consumed on second open, logs grepped
- [ ] T065 [P] `docs/openapi/yopass-client-v1.yaml` + OpenAPI parity test (SC-007)
- [ ] T066 [P] Docs: `docs/API.md`, `docs/PAYLOAD.md` (from `payload-contract.md`), CONFIGURATION, USAGE (events,
      accessor), SECURITY (threat model, body-logging MUST), CONCURRENCY (409 per route), FRANKENPHP-WORKER-AUDIT,
      UPGRADING 2.5.0, CHANGELOG
- [ ] T067 Baseline traceability: `specs/001-baseline/code-inventory.md` rows for the new classes
- [ ] T068 Coverage 100 % of new classes, PHPStan max, CS; house REQ audit GO; release 2.5.0 through the house flow

## Dependencies

- T000 before everything. Phase 1 → Phase 2 → stories. US1 is the MVP; US2 depends on T020; US3 needs T013/T014;
  T064 needs T022 and T063.
