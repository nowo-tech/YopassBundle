# Feature Specification: YopassBundle baseline (100% code coverage)

**Feature Branch**: `001-baseline`  
**Created**: 2026-07-07  
**Status**: Active  
**Input**: Backfill GitHub Spec Kit baseline documenting 100% of production code in `src/`.

**Related docs**: [`docs/SPEC-DRIVEN-DEVELOPMENT.md`](../../docs/SPEC-DRIVEN-DEVELOPMENT.md), [`docs/CONFIGURATION.md`](../../docs/CONFIGURATION.md), [`docs/USAGE.md`](../../docs/USAGE.md)  
**Code inventory (traceability)**: [`code-inventory.md`](code-inventory.md)

---

## Summary

**Package**: `nowo-tech/yopass-bundle`  
**Configuration root**: `yopass`


Symfony bundle for **Yopass-style E2E encrypted secret sharing**: client-side encryption, one-time or limited reads, expiration, revoke, optional file attachments, and configurable routes/ACL.

---

## User Scenarios & Testing

The stories are those of [`docs/SPEC-DRIVEN-DEVELOPMENT.md`](../../docs/SPEC-DRIVEN-DEVELOPMENT.md#user-stories).

### US-01 — Create a share (P1)

**Given** a user that the access checker allows, **When** they submit the create form, **Then** the browser encrypts the content before it is sent, the server stores ciphertext only, and the user gets the link and the key (a one-click link with the key in the URL fragment only when `sharing.allow_embed_in_url` is true).

### US-02 — Reveal a share (P1)

**Given** a share that is not expired or revoked and has reads left, **When** the recipient opens the link and reveals it with the key, **Then** a read is consumed and the browser decrypts the content.

### US-03 — Revoke a share (P2)

**Given** a share that the user created, **When** they revoke it before it expires, **Then** it can no longer be read.

### US-04 — Integrate the bundle (P2)

**Given** route, table prefix and access settings in the configuration, **When** the application boots, **Then** the routes, the tables and the access rules follow them.

---

## Requirements

### Share lifecycle

- **FR-SHARE-001**: Shares are created, retrieved, listed and extended.
- **FR-SHARE-002**: `ShareRetriever` returns the encrypted payload and consumes a read; decryption happens in the browser.
- **FR-SHARE-003**: `ShareLister` loads the shares of the manage list and dispatches events so the application can change the query and filter the results.
- **FR-SHARE-004**: `ShareExtender` extends the expiration and the read limit of a share and refuses revoked shares, invalid options and changes that change nothing.
- **FR-SHARE-005**: The create Stimulus controller encrypts the content in the browser before the form is sent.
- **FR-SHARE-006**: The created Stimulus controller shows the short link, the key and, only when `sharing.allow_embed_in_url` is true, the one-click link with the key in the URL fragment.
- **FR-SHARE-007**: The manage preview Stimulus controller lets the creator preview a share and extend its limits without consuming a read.
- **FR-SHARE-008**: `yopass-share-url.ts` builds share links with the key in the URL fragment and still reads the older query-string form.
- **FR-CRYPT-002**: Browser `yopass-crypto.ts` E2E encrypt/decrypt (server stores ciphertext only).
- **FR-SEC-001 / FR-SEC-002**: Access checker and public endpoint rate limiter. The limiter MUST receive `cache.app` (and `logger`) as optional references resolved on the merged container, never via `has()` inside the extension (isolated container); `PublicRateLimitCachePass` MUST warn when `public_rate_limit.enabled` is true and `cache.app` is missing.
- **FR-AUDIT-001**: Access logging via `ShareAccessLogger`.
- **FR-RET-001**: `ShareRetentionPurger` + `PurgeOldSharesCommand`.
- **FR-FILE-001**: Pluggable `ShareFileHandlerInterface` with default handler and compiler passes.

### Persistence

- **FR-ENTITY-001**: ORM `SecureShare`, `ShareAccessLog`; optional Mongo `SecureShareDocument`.
- **FR-REPO-001 / FR-REPO-002**: Share and access-log repositories (ORM + Mongo + null log impl).
- **FR-DB-001**: Metadata listeners for table prefix / Mongo mapping.
- **FR-WORKER-001**: Repositories resolve the EntityManager / DocumentManager per call and replace one closed by an earlier failed flush (`ResolvesEntityManagerTrait`, `ResolvesDocumentManagerTrait`), so a long-running worker without kernel reset keeps working.
- **FR-EVT-001**: Access and list query/result events for ACL extension.

### HTTP & UI

- **FR-PUB-001 / FR-PUB-002**: Public reveal controller and Stimulus reveal flow.
- **FR-UI-001**: Manage controller and templates (index, created, reveal).
- **FR-UI-002**: Manage Web UI chrome (REQ-UI-001): the pages read the UiKit layouts and theme (the 1.x Twig globals, `layout_integrate_host.html.twig` and `_action_icons.html.twig` are removed; `Ui\CssFramework` / `Ui\IconSet` enums remain); `ManageWebUiSecurityPass` fails the build when the manage UI requires authentication but SecurityBundle is missing.
- **FR-FORM-001**: Share create form.
- **FR-ROUTE-001**: Configurable `YopassRouteLoader`.
- **FR-UI-010 / FR-BUILD-001**: Bundled JS assets.

### Creator mapping (`FR-CREATOR-*`)

- **FR-CREATOR-001**: `nowo_yopass.user_mapping` selects how a share stores its creator (a relation to `user_class`, or the creator id only through `CreatorId`); `CreatorClassPolicy` maps only `user_class` instances and the classes listed in `accepted_user_classes` by `getId()`, so a user of another identity domain is never a creator or owner (fail closed; ids of 0, negative and empty are refused).
- **FR-CREATOR-002**: `CreatorReferenceResolverInterface` turns the user handed to the bundle into the stored creator and its scalar id; the default Doctrine resolver returns a `getReference()` (no query) or a `CreatorId` and refuses any other user.
- **FR-CREATOR-003**: Lifecycle events expose the creator as the same user in the application's own manager (`HostCreatorReference`), built lazily from the stored id.
- **FR-CREATOR-004**: `CreatorSubjectGuard` accepts only the viewer or an instance of the configured creator class as the subject of creator queries, so another entity with an equal id cannot select or delete a user's shares.
- **FR-CREATOR-005**: `CreatorIdShareRepositoryInterface` offers find, count and remove-all by plain creator id for hosts that only know the id (user-deleted handlers, erasure).

### Lifecycle, retention and list services

- **FR-SHARE-009**: `ShareConsumedNotifier` dispatches `SHARE_CONSUMED` only after a read was stored; a throwing listener is logged (share id and class) and ignored.
- **FR-SHARE-010**: `ShareDeleter` and `ShareRevoker` delete or revoke from the manage UI and dispatch the lifecycle events with metadata only.
- **FR-SHARE-011** (2.4.2): where a read is committed without a write unit, `CommittedReadFollowUp` runs the work that follows it; a failure is logged as a warning (short share reference and exception class only) and the reader still receives the ciphertext.
- **FR-REPO-003**: A repository may implement `MaxReadsRaisingShareRepositoryInterface` to raise max reads atomically (`reads_left = reads_left + delta`) so concurrent reads are never given back.
- **FR-RET-002**: `RelativeInterval` parses `shares.expiration_options` and `shares.retention.max_age` relative modifiers (plain terms, negation, seconds, retention cutoff).

### Events (`FR-EVT-*`)

- **FR-EVT-002**: Share created, consumed, revoked, deleted, extended and bulk-deleted events carry ids, dates and counters only, never ciphertext, key, password, decrypted content or the `SecureShare` entity.
- **FR-EVT-003**: `ShareDeleteAllEvent` lets a listener narrow the subject (only the viewer or the creator class), veto or mark the removal as handled.
- **FR-EVT-004**: List events let hosts append columns (plain text, escaped), add GET filter fields (UiKit filters region, no CSRF token) and set the route of the page that shows the list.

### Private entity manager and worker mode (`FR-WORKER-*`, `FR-DB-*`)

- **FR-WORKER-002**: The private entity manager is dropped at every outermost unit-of-work boundary (request, message, command; tracked by `UnitOfWorkFrames`), so no row stays managed and no unflushed change of an abandoned unit is written later; application managers are never touched; each manager has its own repository factory so replaced managers are collected.
- **FR-WORKER-003**: A DBAL middleware registered only on the private manager's connection reports rolled-back transactions and savepoints so a stale identity map is replaced before the next write; `PendingWork` counts the work a boundary discards.
- **FR-DB-002**: Bulk DQL writes run inside a savepoint when the application already opened a transaction, so a failing bundle statement never aborts the application's transaction.
- **FR-DB-003**: On MySQL / MariaDB identifier columns use a binary NO PAD collation (`utf8mb4_nopad_bin`, `utf8mb4_0900_bin`, else `utf8mb4_bin` with a warning); PostgreSQL and SQLite get none.
- **FR-DB-004** (1.21.0, REQ-RUNTIME-003): the public consume (the read and its access log row) and the extension (the max reads raise and the new expiration) each run in one transaction of `ShareWriteUnit` (transaction-doctrine's runner on the private manager); events and the ciphertext come after the commit; the expiration only moves forward (`ExpirationExtendingShareRepositoryInterface`); without a write unit (MongoDB) both limits are one conditional write (2.5.2, `LimitsExtendingShareRepositoryInterface`); the retention purge deletes in chunks of 500 primary keys.
- **FR-DB-005** (1.21.0, REQ-RUNTIME-003): a lock conflict on a route of the bundle answers 409 (configurable to 503) with `X-Conflict-Code` `CONFLICT_001` + `Retry-After` when nothing was committed, or `CONFLICT_002` without `Retry-After` when part of the request may be (`YopassConflictListener`, commit tracking scoped by `YopassCommitTrackingPass`); unique violations and lost connections are not mapped.
- **FR-WORKER-004** (2.1.0, REQ-ARCH-001 rule 7): `HostCommitEventRelay` dispatches the lifecycle "after" events at once when no transaction is open on the bundle's connection, and holds them while the application's own transaction wraps the call, releasing them at its outermost commit and dropping them on rollback.
- **FR-WORKER-005** (1.22.0 opt-in, only mode since 2.0, REQ-ARCH-001 rule 6): on the MongoDB ODM driver `YopassDocumentManager` writes through a private document manager (`YopassPrivateDocumentManager`) built from the source manager's client, configuration and event manager, whose BSON filters are the application's own filter collection; the application's document manager is never flushed, cleared, closed or reset.
- **FR-DB-006** (2.1.1, REQ-RUNTIME-003 rule 4): `RevokingShareRepositoryInterface` revokes with one conditional write so two concurrent revokes write once and a deleted share is never reported revoked; repositories without it fall back to entity revoke plus flush (documented residual risk).
- **FR-ID-001** (2.1.0, DDD-host checklist B1, B8): `ShareCommandsInterface` / `ShareCommands` is the id-based write port (create, revoke, extend, delete) over the bundle's own write services, with the same events, write units and concurrency controls as the manage UI; input refusals are `ShareCommandException` stable codes, an unusable creator id is `UnusableCreatorIdException` (2.1.1, fail closed); `ShareAccessGuardInterface` is the per-share manage access check by ids; no ciphertext in any exception, log line or event.
- **FR-ID-002** (2.1.0, DDD-host checklist B7): `ShareQueryInterface` / `ShareQuery` is the id-based read port: `ShareCriteria` (creator ids and / or share ids, state filter, order, paging, ids compared byte for byte) returns `SharePage` of `ShareView` read models (scalars and dates, never ciphertext); the ORM repository serves it natively through `ShareSummaryRepositoryInterface` (scalar columns only), other repositories through `find()` / `findByCreator()`.
- **FR-ID-003** (2.1.0): `UserRefSecurityUser` is the `@internal` stand-in security user for id-based access checks (id, identifier, roles only), so deprecated `getUser()` still returns a `UserInterface` that is not the application's user class.
- **FR-ENTITY-002**: XML mappings of `SecureShare` and `ShareAccessLog` mirror the attribute mapping for the two Doctrine configurations (with and without the ORM access log).

### Container and HTTP hardening (`FR-DI-*`, `FR-SEC-*`)

- **FR-DI-003**: The access interface aliases point at the configured checker only when its class implements them; `AccessLogMappingPass` excludes `ShareAccessLog` from ORM drivers when the access log is disabled, non-relational or host-provided.
- **FR-SEC-003**: The container build fails when the manage UI is enabled without form CSRF protection.
- **FR-SEC-004**: `security_headers.enabled` (default true) sets `Cache-Control: no-store, private`, `Referrer-Policy: no-referrer`, `X-Robots-Tag: noindex, nofollow`, `X-Frame-Options: DENY` and a `frame-ancestors 'none'` CSP on every bundle route.
- **FR-SEC-005**: Links carrying `?decrypt_key=`, `?key=` or `?password=` are answered with a 303 to the same path with the material in the URL fragment, before routing, so the key leaves the address bar and later requests.
- **FR-SEC-006**: `csp.wasm_unsafe_eval: true` adds only `'wasm-unsafe-eval'` to existing CSP headers of the pages that load `yopass.js`; a policy is never created.

### Forms, UI page contract and frontend

- **FR-FORM-002**: Browser-only form types (`ShareCreatedLinksType`, `SharePreviewType`, `ShareRevealType`, helpers in `ClientOnlyFieldsTrait`) have fixed ids and no name so secrets and keys are never posted; `CsrfActionType` carries only the CSRF token of the revoke, delete and delete-all actions.
- **FR-UI-012**: `logger.ts` (`createBundleLogger('yopass', { buildTime })`, entry `yopass.ts`) prints one `📦 [yopass] script loaded, build: <date> UTC` console line per page, with the build label injected as `__YOPASS_BUILD_TIME__` from the committed `build-info.json`; `<html data-nowo-console="quiet">` or `globalThis.NOWO_CONSOLE = 'quiet'` silences it (2.2.0, REQ-ASSETS-005). The level methods (`debug/info/warn/error`) print only after `setDebug(true)`.
- **FR-UI-013**: `ShareListRouteResolver` carries the list page through action forms as an HMAC-SHA256 token bound to the viewer and accepts only the manage route or a route in `web_ui.list_routes` with scalar parameters.
- **FR-UI-014**: Extra list columns come from `ShareListColumn` providers and are printed escaped.
- **FR-UI-015**: `YopassPageFactory` and `YopassPages` build UiKit view models, resolve `web_ui.layout_template` / `public_layout_template` and per-page overrides, and refuse a 1.x layout without the UiKit canonical blocks with a clear error (the `_legacy_layout.html.twig` bridge was removed in 2.0).
- **FR-UI-016**: `RetentionNotice` turns common `retention.max_age` modifiers into a translated duration (ICU plurals) and omits the duration for others.
- **FR-UI-017**: Frontend helpers `visibility.ts`, `yopass-navigation.ts` and `yopass-toast.ts` show / hide with the `hidden` attribute (no utility classes), isolate page reload and show a UiKit toast inside an open dialog.
- **FR-UI-018**: `css/yopass.css` is the layout layer for the `nowo-yopass-*` hooks on UiKit tokens, with no inline styles.
- **FR-VIEW-007**: Manage templates `_create_form`, `_create_panel`, `_create_dialog`, `_create_controller_attrs` and `_preview_dialog` implement the page and dialog create modes and the preview / extend dialog.
- **FR-I18N-005**: `NowoYopassBundle+intl-icu` catalogues (en, es, fr, de, it, nl, pt) hold the ICU plurals of the retention duration.
- **FR-RUNTIME-001** (2.3.0, REQ-RUNTIME-004): `Settings\YopassConfigProviderInterface` serves the runtime setting `list_page_size` (asked on every use, worker-safe); `ConfiguredYopassConfigProvider` (default) reads the bundle configuration, `InstanceSettingsYopassConfigProvider` reads the `yopass` Instance Settings section (`runtime_settings.source: instance_settings`), `YopassConfig` validates and clamps every value, and `YopassSettings` declares every setting with its env-only flag.

---

### Requirements used by the code inventory

- **FR-BUNDLE-001**: `YopassBundle` registers the extension and the compiler passes of the bundle.
- **FR-CFG-001**: `Configuration` defines the `nowo_yopass` configuration tree.
- **FR-CFG-002**: `YopassExtension` turns the configuration into parameters and services.
- **FR-DI-001**: `Resources/config/services.yaml` wires the bundle services; controllers are registered explicitly.
- **FR-DI-002**: Compiler passes wire the configured file handler and let application templates override the bundle templates.
- **FR-CLI-004**: `PurgeOldSharesCommand` deletes shares older than the configured retention age.
- **FR-CRYPT-001**: `ShareEncryptionService` builds ciphertext envelopes in the browser format for tests.
- **FR-DTO-001**: `ShareCreateData` carries the metadata of a share encrypted in the browser and resolves its expiration.
- **FR-ERR-001**: `ShareExtendException` reports a rejected extension.
- **FR-SVC-001**: `ShareFileHandlerInterface` enables file payloads when a file handler is configured.
- **FR-UTIL-001**: `UserIdResolver` and the `Uuid` value object support ownership checks and share ids.
- **FR-VIEW-005**: The manage templates render the share list and the "share created" page.
- **FR-VIEW-006**: The public reveal template renders the page that decrypts a share in the browser.
- **FR-I18N-004**: The `NowoYopassBundle` message catalogues cover en, es, fr, de, it, nl and pt.

## Key entities

- **`SecureShare`** (or `SecureShareDocument` with MongoDB): one encrypted share with its expiry, read limit and creator.
- **`ShareAccessLog`**: one access log entry of a share.
- **`ClientIdempotencyRecord`**: the stored answer of a client API write that carried an `Idempotency-Key`.

## Non-goals

- Server-side decryption or key escrow: the server never receives the decryption key.
- A built-in team or grant ACL: the host application implements it through share events and the access checker.
- A file storage backend: the host application provides the `file_handler` service.
- The `demo/` trees: illustrative only.

## Assumptions

- The host application authenticates the creators and decides who may use the manage pages.
- PHP has `ext-sodium`.
- Shares are stored by Doctrine ORM (the default), by the MongoDB mapping or, with `database.driver: custom`, by the `ShareRepositoryInterface` service of the host application.
- The recipient's browser runs the bundled JavaScript.

## Success Criteria

- **SC-001**: 100% of production files in `src/` appear in [`code-inventory.md`](code-inventory.md) with requirement IDs (226/226 mapped on 2.5.3, 2026-12-30; the co-located `*.test.ts` Vitest files are included).
- **SC-002**: Configuration keys in `docs/CONFIGURATION.md` match `Configuration.php`.
- **SC-003**: `composer qa` / `make release-check` pass in CI (PHPUnit, PHPStan, Vitest where applicable).
- **SC-004**: No Packagist-visible behavior change without spec, inventory, and test updates.

---

## Validation

| Check | Command |
| --- | --- |
| Full QA | `make release-check` or `composer qa` |
| Code inventory audit | `git ls-files src \| grep -v '\\.test\\.ts$' \| wc -l` |
| TS tests | `pnpm test` or `make test-ts` (when assets present) |

When changing behavior, update this spec, `code-inventory.md`, integrator docs, and tests.
