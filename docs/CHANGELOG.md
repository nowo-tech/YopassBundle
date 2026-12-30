# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## Table of contents

- [[Unreleased]](#unreleased)
- [[2.5.4] - 2026-12-30](#254---2026-12-30)
- [[2.5.3] - 2026-12-21](#253---2026-12-21)
- [[2.5.2] - 2026-12-21](#252---2026-12-21)
- [[2.5.1] - 2026-12-18](#251---2026-12-18)
- [[2.5.0] - 2026-12-18](#250---2026-12-18)
- [[2.4.2] - 2026-12-18](#242---2026-12-18)
- [[2.4.1] - 2026-12-18](#241---2026-12-18)
- [[2.4.0] - 2026-12-15](#240---2026-12-15)
- [[2.3.0] - 2026-12-15](#230---2026-12-15)
- [[2.2.2] - 2026-12-13](#222---2026-12-13)
- [[2.2.1] - 2026-11-26](#221---2026-11-26)
- [[2.2.0] - 2026-11-23](#220---2026-11-23)
- [[2.1.1] - 2026-11-21](#211---2026-11-21)
- [[2.1.0] - 2026-11-21](#210---2026-11-21)
- [[2.0.1] - 2026-11-21](#201---2026-11-21)
- [[2.0.0] - 2026-11-21](#200---2026-11-21)
- [[1.22.0] - 2026-11-20](#1220---2026-11-20)
- [[1.21.1] - 2026-11-20](#1211---2026-11-20)
- [[1.21.0] - 2026-11-19](#1210---2026-11-19)
- [[1.20.5] - 2026-11-13](#1205---2026-11-13)
- [[1.20.4] - 2026-11-13](#1204---2026-11-13)
- [[1.20.3] - 2026-11-13](#1203---2026-11-13)
- [[1.20.2] - 2026-11-12](#1202---2026-11-12)
- [[1.20.1] - 2026-11-12](#1201---2026-11-12)
- [[1.20.0] - 2026-11-12](#1200---2026-11-12)
- [[1.19.0] - 2026-11-11](#1190---2026-11-11)
- [[1.18.0] - 2026-11-11](#1180---2026-11-11)
- [[1.17.0] - 2026-11-10](#1170---2026-11-10)
- [[1.16.0] - 2026-11-09](#1160---2026-11-09)
- [[1.15.1] - 2026-11-09](#1151---2026-11-09)
- [[1.15.0] - 2026-11-06](#1150---2026-11-06)
- [[1.14.1] - 2026-11-06](#1141---2026-11-06)
- [[1.14.0] - 2026-11-05](#1140---2026-11-05)
- [[1.13.0] - 2026-11-05](#1130---2026-11-05)
- [[1.12.1] - 2026-11-04](#1121---2026-11-04)
- [[1.12.0] - 2026-11-04](#1120---2026-11-04)
- [[1.11.0] - 2026-11-04](#1110---2026-11-04)
- [[1.10.1] - 2026-10-30](#1101---2026-10-30)
- [[1.10.0] - 2026-10-30](#1100---2026-10-30)
- [[1.9.0] - 2026-10-29](#190---2026-10-29)
- [[1.8.0] - 2026-10-29](#180---2026-10-29)
- [[1.7.0] - 2026-10-28](#170---2026-10-28)
- [[1.6.0] - 2026-10-26](#160---2026-10-26)
- [[1.5.5] - 2026-10-25](#155---2026-10-25)
- [[1.5.4] - 2026-10-24](#154---2026-10-24)
- [[1.5.3] - 2026-10-20](#153---2026-10-20)
- [[1.5.2] - 2026-10-18](#152---2026-10-18)
- [[1.5.1] - 2026-10-13](#151---2026-10-13)
- [[1.5.0] - 2026-10-13](#150---2026-10-13)
- [[1.4.9] - 2026-10-13](#149---2026-10-13)
- [[1.4.8] - 2026-10-09](#148---2026-10-09)
- [[1.4.7] - 2026-09-27](#147---2026-09-27)
- [[1.4.6] - 2026-09-25](#146---2026-09-25)
- [[1.4.5] - 2026-08-24](#145---2026-08-24)
- [[1.4.4] - 2026-08-20](#144---2026-08-20)
- [[1.4.3] - 2026-08-19](#143---2026-08-19)
- [[1.4.2] - 2026-08-18](#142---2026-08-18)
- [[1.4.1] - 2026-08-07](#141---2026-08-07)
- [[1.4.0] - 2026-08-04](#140---2026-08-04)
- [[1.3.2] - 2026-07-29](#132---2026-07-29)
- [[1.3.1] - 2026-07-27](#131---2026-07-27)
- [[1.3.0] - 2026-07-27](#130---2026-07-27)
- [[1.2.8] - 2026-07-22](#128---2026-07-22)
- [[1.2.7] - 2026-07-22](#127---2026-07-22)
- [[1.2.6] - 2026-07-16](#126---2026-07-16)
- [[1.2.5] - 2026-07-15](#125---2026-07-15)
- [[1.2.4] - 2026-07-15](#124---2026-07-15)
- [[1.2.3] - 2026-07-13](#123---2026-07-13)
- [[1.2.2] - 2026-07-08](#122---2026-07-08)
- [[1.2.1] - 2026-07-07](#121---2026-07-07)
- [[1.2.0] - 2026-07-05](#120---2026-07-05)
- [[1.1.0] - 2026-07-04](#110---2026-07-04)
- [[1.0.1] - 2026-07-04](#101---2026-07-04)
- [[1.0.0] - 2026-07-04](#100---2026-07-04)

## [Unreleased]

## [2.5.4] - 2026-12-30

### Fixed

- **A share link with an encoded letter in its path or a slash at its end is now handled like the plain one.** An old link that carries the
  key in the query string is answered with the redirect that moves the key to the URL fragment, also when a character of
  the path is percent-encoded or the path ends in slashes. The redirect keeps the path as sent and always stays on the
  same host.

[2.5.4]: https://github.com/nowo-tech/YopassBundle/releases/tag/v2.5.4

## [2.5.3] - 2026-12-21

### Fixed

- **Client API: a request path with percent-encoded characters is recognised like the plain one.** The listener compared
  the path as sent, while Symfony's router matches it decoded once. For such a path a refusal was answered with the
  host's error page (`500`, with an error log line) instead of the API's own status and JSON body, and every answer
  lacked the API's headers (`Cache-Control: no-store, private`, `Pragma`, `X-Content-Type-Options: nosniff`,
  `Referrer-Policy`, `X-Request-Id`). The listener now goes by the matched route and, without one, by the path decoded
  once. The token, scope, context and budget checks were applied in both cases.

[2.5.3]: https://github.com/nowo-tech/YopassBundle/releases/tag/v2.5.3

## [2.5.2] - 2026-12-21

### Added

- `LimitsExtendingShareRepositoryInterface`, an optional repository capability (`extendLimits()`): the max reads raise
  and the new expiration in one conditional write, for a storage without the bundle's write unit. The MongoDB
  repository implements it; existing custom repositories keep working unchanged.

### Fixed

- **The state scan of a custom repository never drops the application's pending changes** (ZMU-L1). `ShareLister`
  detached every scanned share it did not return, also one the application had loaded into the same entity manager
  earlier and changed without flushing yet, so that change was lost. Only shares the scan itself loaded are detached
  now, and shares an earlier request left in the manager when they have no pending change and the application no longer
  references them: without a kernel reset the list keeps showing current states and the identity map stays bounded. A
  Doctrine manager other than an ORM entity manager is left untouched.
- **MongoDB: a refused extension leaves no raise behind** (ZMU-L2). When max reads and expiration were extended
  together and another worker changed the share in between, the raise could be stored while the extension answered
  `409` and `share_extended` was not dispatched. Both limits are now one conditional `updateOne`: both are stored, or
  neither. A share deleted right after that write answers `404` instead of an error.

### Changed

- Tests only: two client API tests compared the offered expiry options across a second boundary of the real clock and failed now
  and then; they now run on a mock clock.

[2.5.2]: https://github.com/nowo-tech/YopassBundle/releases/tag/v2.5.2

## [2.5.1] - 2026-12-18

### Changed

- **`database.platform: oracle` is refused** when the container is built (ZMT-v-M1 follow-up), with a message naming
  the reason and UPGRADING "To 2.5.0". Oracle is not supported since 2.5.0 (blanked ciphertexts would be stored as
  NULL); before, the value was still accepted. No other platform is affected, and the info text no longer lists it.
- **The state scan of a custom repository loads at most 200 shares** (`ShareLister::STATE_SCAN_CAP`, was 1000,
  ZMT-v-L3) when it does not implement `StateFilteringShareRepositoryInterface`. Every scanned share that is not
  returned is detached from the Doctrine manager that holds it, and the first scan of a worker logs a `notice`
  recommending the interface. The bundle's ORM and MongoDB repositories are not affected.

### Fixed

- **A stale security token of another user class never decides for the API principal** (ZMT-v-L1).
  `ConfigurableYopassAccessChecker` treated the token's user as the principal when only the id matched, so a stale
  `Admin#5` token (kept-alive worker, `security: false` firewall) could lend its roles to principal `5` of the
  configured user class. The token's user now also needs the principal's non-empty security identifier; otherwise the
  principal's own roles decide.
- **MongoDB: an extension never brings back a share consumed meanwhile** (ZMT-v-L2). The MongoDB repository extends
  with one conditional `updateOne` (`MaxReadsRaisingShareRepositoryInterface`, `ExpirationExtendingShareRepositoryInterface`:
  not revoked, ciphertext not blanked, the loaded max reads / an earlier expiration). A last read between the load and
  the write made the share active again without a ciphertext (the reveal answered `damaged`); it is now refused as
  `share_unreadable`. Two concurrent raises from the same state no longer both apply, and two extensions never move
  the expiration back.

### Documentation

- CONCURRENCY: the 60 s pending lease of the client API idempotency on MongoDB and the custom driver can let a create
  slower than 60 s and its retry both create a share (the extra one is unreadable, never a leak) (ZMT-v-I2).

[2.5.1]: https://github.com/nowo-tech/YopassBundle/releases/tag/v2.5.1

## [2.5.0] - 2026-12-18

### Added

- **Client API for device tokens** (spec `specs/002-client-api`, [API.md](API.md)): a stateless bearer API under
  `<client_api.prefix>/yopass/v1` (default `/api/yopass/v1`) with exactly eight routes — `GET /options`, `GET /shares`,
  `POST /shares`, `GET /shares/{id}`, `POST /shares/{id}/extend`, `POST /shares/{id}/revoke`, `DELETE /shares/{id}`,
  `POST /logout` — and JSON `404` / `405` for anything else under the prefix. Off, with no route, until
  `nowo_yopass.client_api.principal_resolver` is set; route import type `nowo_yopass_client_api`.
  - Host ports in `Nowo\YopassBundle\ClientApi\Contract`: `YopassClientPrincipalResolverInterface` (required),
    `YopassClientContextPolicyInterface`, `YopassClientAudiencePolicyInterface`, `YopassClientTokenRevokerInterface`,
    and `YopassModuleForbiddenException`; values in `ClientApi\Model` (`YopassClientPrincipal`, `YopassClientCall`,
    …); `YopassClientCallAccessor` for host listeners.
  - The client encrypts locally: `POST /shares` takes the share envelope v1 ([PAYLOAD.md](PAYLOAD.md)), checked
    strictly by the new `Nowo\YopassBundle\Envelope\ShareEnvelopeV1` and stored in its canonical form; members that
    could carry secret material answer `422 forbidden_field`; `413` on the canonical envelope (`max_payload_bytes`).
  - Required `Idempotency-Key` on create (optional on the other writes), with a new store (table / collection named
    like the shares table: `table_prefix` without its trailing `_`, then `_client_idempotency`, so
    `yopass_client_idempotency` by default; see UPGRADING); one share per key under concurrency (`409 CONFLICT_001`
    otherwise), removed by the purge command and by erasure.
  - Rate limits (`client_api.limits.*`: per IP 300, per token 60, writes 30, creates per person 10, logout 10 per
    minute; `symfony/rate-limiter`), published in `/options`.
  - A foreign or hidden share is always `404`; a read-only principal gets `403 insufficient_scope`; share rows carry
    `public_path` (`<host prefix>/<id>`, checked) and `url`, plus `actions` that say what an immediate call may do.
  - Every answer: JSON error envelope, `X-Request-Id` (`nowo-tech/correlation-contract` provider when registered),
    `Cache-Control: no-store`; `YopassClientApiDeniedEvent` (`nowo_yopass.client_api_denied`) for every refusal.
  - Configuration `client_api.*` (`principal_resolver`, `context_policy`, `audience_policy`, `token_revoker`, `prefix`,
    `context_header`, `module_name`, `idempotency_ttl`, `limits.*`); OpenAPI document
    `docs/openapi/yopass-client-v1.yaml` with a parity test.
- **`sharing.min_password_length`** (default `8`, Q-YC-15): the create page refuses a shorter custom password (code
  points; `yopass.error.password_too_short`, error code `PASSWORD_TOO_SHORT`); published to clients in `/options`.
- **Lifecycle events carry the client origin**: `getClientOrigin()` (`ShareClientOrigin`: channel, token id, context,
  audience) and `getChannel()` on the created, extended, revoked and deleted events (`null` for the web and console).
- **Ciphertext blanking** (Q-YC-14): revoking a share, its last read, and the purge of expired / revoked / consumed
  shares empty the stored ciphertext (both drivers); the row stays until retention.
- **Damaged envelopes** (Q-YC-17): the public consume refuses a stored ciphertext that is not a valid envelope without
  spending a read (`422 {"status":"damaged"}`).
- **List filtered by state in the query**: `ShareListQueryEvent::getState()` / `getStateInstant()` and
  `ShareLister::list()`'s `$state` / `$now` arguments (optional), and `StateFilteringShareRepositoryInterface`
  (implemented by the ORM and MongoDB repositories), so the client API's `?state=active|inactive` loads one page with an
  exact total. A custom repository without the interface is scanned in pages, at most 1000 shares.
- **Docs**: [API.md](API.md), [PAYLOAD.md](PAYLOAD.md) (with the frozen SHA-256 of `tests/vectors/yopass-v1.json`).
- **Demo**: device tokens for the client API (`YOPASS_DEMO_API_TOKEN`), and Playwright round trips (key and password
  mode) and refusals.

### Changed

- **Blanked shares cannot be extended** (ZMT-M2, owner decision 2026-12-18): a share whose ciphertext was blanked
  (consumed by its last read, or expired and swept by the purge) is refused with the new reason `unreadable` (web:
  `yopass.extend.unreadable` in all shipped locales; client API: `409 share_unreadable`), the manage preview reports
  `extendable: false` and the client API row `actions.extend: false`. Raising the max reads of a consumed share, which
  worked until 2.4.x, now always gave a dead link, so it is refused too. The ORM conditional writes also refuse a share
  blanked meanwhile.

### Removed

- **Oracle is no longer supported** (owner decision 2026-12-18, ZMT-v-M1): Oracle stores `''` as NULL, and 2.5.0 blanks
  the ciphertext on revoke, last read and expiry. Oracle hosts stay on 2.4.x. The `database.platform` value `oracle` is
  still accepted by the configuration but no longer documented as supported.

### Fixed

- **Custom driver with the relation mapping**: a bare creator id given to the id-based ports (`ShareCommands::create()`)
  reached the host repository as a `CreatorId`, which the relation column cannot store (the flush failed). It is now a
  reference on the bundle's own entity manager. Affects `>= 2.1.0 < 2.5.0`, custom driver on a relational platform with
  `user_mapping: relation` only.

[2.5.0]: https://github.com/nowo-tech/YopassBundle/releases/tag/v2.5.0

## [2.4.2] - 2026-12-18

### Fixed

- **A failing access log could spend a read nobody received** (ZMO-L3). Affects the `custom` database driver on a
  relational platform since 1.21.0, and every driver before 1.21.0 (the read and the access log row were never in one
  transaction then). The custom driver's consume stored the host repository's read on its own (autocommit), then wrote
  the access log row in a separate transaction: when that write failed (schema mismatch, constraint, lost connection,
  lock wait timeout) the answer was an error — for a lock conflict even `409` `CONFLICT_001` ("nothing committed, retry")
  — while the read was already spent, and the retry got `410`.
  - The custom driver on a relational platform now gets the bundle's write unit, as the Doctrine ORM driver: the read
    and its access log row commit together on the connection of `database.entity_manager`, so a failure rolls the read
    back. This covers a host repository that reads through that connection (one built on the application's entity
    manager or decorating the bundle's ORM repository); a repository on another connection still commits its read on
    its own: a failing access log there still spends the read (`409` `CONFLICT_001` on a lock timeout or deadlock,
    with `410` on retry; `500` otherwise), as before (`docs/CONCURRENCY.md`). Custom repositories should consume with
    one conditional update and not flush unrelated work (documented). Extensions of the custom driver run in the same write unit.
  - Without a write unit (a non-relational custom platform, a host `access_log.repository` with MongoDB) the read is
    committed first: a failing access log is now logged as a warning (share reference prefix only, never the id) and
    the ciphertext is still returned, instead of an error for a read that is gone. It is never answered `409`. New internal service `Service\CommittedReadFollowUp`.
- **Reveal page**: a consume answer that arrives after the page was hidden (`pagehide`, back/forward cache) or the
  controller disconnected is dropped; its ciphertext is never stored or shown (v-I1).
- **Demo**: the platform rule no longer counts UiKit's card copy of the page header's primary action
  (`data-nowo-ui-card-primary`, Yopass 2.4.0 UM-8) as a second primary button (`primary-buttons:2` on `/tools/yopass`).

### Changed

- **Dist package**: a `.gitattributes` keeps development files (demo, tests, specs, CI and tooling configuration, the
  TypeScript sources' tests and build configuration) out of the Packagist / GitHub archive. The installed bundle keeps
  `src/` (with the built assets), `docs/`, `examples/`, `composer.json`, README and LICENSE. The shared test vectors are no longer
  in the archive; use them from the repository at `tests/vectors/yopass-v1.json`.

[2.4.2]: https://github.com/nowo-tech/YopassBundle/releases/tag/v2.4.2

## [2.4.1] - 2026-12-18

### Fixed

- **Password shares with surrounding white space** (Q-YC-16). Affects every release **>= 1.0.0 < 2.4.1**, and only
  passwords **typed on the reveal page**: the create page encrypted with the custom password exactly as typed, but the
  reveal page trimmed what the recipient typed, so a password that started or ended with white space could never open
  its share. A password carried in the link (`#decrypt_key=`) was never trimmed and was not affected. The create page
  now refuses such a password with an inline error on the field (`yopass.error.password_whitespace`, all shipped
  locales; error code `PASSWORD_WHITESPACE`; editing the field clears its `aria-invalid` flag). The reveal page tries the
  password exactly as typed first and the trimmed value second, so shares created before this fix open with the
  password their creator chose. White space is pinned to exactly what ECMAScript `String.prototype.trim()` removes
  (U+0009–U+000D, U+0020, U+00A0, U+1680, U+2000–U+200A, U+2028, U+2029, U+202F, U+205F, U+3000, U+FEFF; not U+0085),
  on both pages.
- **A retry on the reveal page no longer spends another read**: after a wrong password or key, the reveal page decrypts
  the ciphertext of the read it already spent instead of calling consume again. The ciphertext stays in page memory only
  (never in the DOM or browser storage) and is dropped after a successful reveal, on `pagehide` and when the controller
  disconnects.
- **One page never spends two reads at once** (ZMO-L2): the auto-reveal and a click, or a double submit, shared no
  state, so each sent its own consume. Concurrent reveals now share the consume in flight, the reveal button is disabled
  (`aria-busy`) while it runs, a revealed secret is final (later reveals do nothing), and a late refusal never hides it.
- **Load failures are no longer reported as a wrong key** (ZMO-I1): a network failure, a `5xx` (other than a configured
  conflict) or an unreadable answer, and a decrypted secret that cannot be displayed, show `yopass.public.load_failed`
  ("Could not load the secret. Try again.", all shipped locales; error code `LOAD_FAILED`) instead of "Incorrect key or
  password". A display failure keeps the spent read's ciphertext, so its retry spends no read.
- **Demo**: a migration brings a fresh demo database in line with the mapping (access log `share_ref`, list indexes,
  index names); every consume failed on a fresh demo before (ZMO-L1).

### Added

- **Shared test vectors** `tests/vectors/yopass-v1.json` (share envelope v1: five good vectors with every intermediate in
  hex, two size vectors, invalid payloads and one accepted edge case). Release gates: the bundle's own JavaScript
  decrypts every good vector (Vitest), and ext-sodium rebuilds every good vector and a reference envelope check accepts
  them and refuses every invalid payload (PHPUnit); native clients read the same file.

[2.4.1]: https://github.com/nowo-tech/YopassBundle/releases/tag/v2.4.1

## [2.4.0] - 2026-12-15

### Changed

- **Card actions** (Beacon UM-8, UiKit 2.86 CARD-PRIMARY): in `web_ui.create_mode: dialog`, the shares list's *New share* is
  marked `cardPrimary` and the list card draws the same `View\Action` instance again at its top right (test id
  `yopass-create-open-card`; the page header keeps `yopass-create-open`; one gate, same dialog). The list page sets
  `cardPrimaryAction: true` and `emptyEmbedded: true`: an empty list sits inside the card and keeps its own *New share*
  (`yopass-create-open-empty`), as the header action is shown only when the list has rows. No test id was removed.
- `nowo-tech/ui-kit-bundle` constraint `^2.86` (was `^2.35`): `View\Action::$cardPrimary`, the card copy and the embedded empty state.

[2.4.0]: https://github.com/nowo-tech/YopassBundle/releases/tag/v2.4.0

## [2.3.0] - 2026-12-15

### Added

- Runtime settings through a provider port (REQ-RUNTIME-004): `Nowo\YopassBundle\Settings\YopassConfigProviderInterface::current(): YopassConfig` serves `shares.list_page_size`. `ShareManageController` asks it on every request, so a value saved in the database applies to the next request without a cache clear or a worker restart. `YopassConfig` clamps the value to 1..500 (a stored `0` becomes `1`) and ignores a value that is not an integer.
- `ConfiguredYopassConfigProvider` (default: no override, the configuration, the 2.2 behaviour) and, with the new env-only `runtime_settings.source: instance_settings`, `InstanceSettingsYopassConfigProvider` and the `yopass` Instance Settings section (7 languages). A host can alias the port to its own provider instead.
- `YopassSettings::SETTINGS` / `settings()` / `runtimeKeys()`: every configuration key with its type, default, secret flag, env-only flag and class; docs/CONFIGURATION.md has the full table. Classification: resource limits, rate limits, security controls, wiring and every UI value stay env-only.
- `conflict` with `nowo-tech/instance-settings-bundle` < 1.25 and a `suggest` entry for it.
- The consumer takes an optional trailing `?YopassConfigProviderInterface $settings` constructor argument; without it the configured value applies as before (no BC break).

[2.3.0]: https://github.com/nowo-tech/YopassBundle/releases/tag/v2.3.0

## [2.2.2] - 2026-12-13

### Changed

- PHP 8.6: `composer.json` allows PHP below 8.7 (was below 8.6). CI adds a forward-compatibility workflow with a
  PHP 8.6 cell and a Symfony 8.2 cell (both stable, no allowed failures).
- Demo: Symfony 8.2.

[2.2.2]: https://github.com/nowo-tech/YopassBundle/releases/tag/v2.2.2

## [2.2.1] - 2026-11-26

### Fixed

- The `📦 [name] script loaded` console banner now prints once per page, even when the script is loaded twice: per-name once-guard (a `Set` on `globalThis`) in `logger.ts`, with a Vitest test and rebuilt assets (REQ-ASSETS-005).

[2.2.1]: https://github.com/nowo-tech/YopassBundle/releases/tag/v2.2.1

## [2.2.0] - 2026-11-23

### Changed

- Dev: Igor 0.11 (REQ-CS-008) — `ShareListRouteEvent::$request` is a per-dispatch event, never a shared service; documented `@igor-ignore` (false positive). `igor-php/igor-php` accepts `^0.11.0` (supersedes #140).
- Rector (`make rector-dry` passes again): `DoctrineMongoShareRepository::exactOptions()` (private) is a regular method; test helpers were tidied. `rector.php` skips `ArrayToFirstClassCallableRector` for `src/Doctrine/ExactCollation.php` (the `is_callable([$connection, 'getServerVersion'])` probe targets a method doctrine/dbal 3 keeps private). No behaviour change.
- CI: new `release-gates` job runs the four release gates (`make rector-dry`, `validate-phpdoc`, `validate-translations`, `check-twig-extra`) in full mode, so a gate failure shows on the PR instead of at release time (CI only, no change to shipped code).
- Demo: `demo/symfony8/config/packages/doctrine.yaml` no longer sets the ORM mapping `alias` option, deprecated since DoctrineBundle 3.4 (`doctrine.orm.entity_managers.<em>.mappings.<name>.alias`); the demo does not use the `App:Entity` short syntax. Demo only, no bundle change.
- **Console**: the script-loaded line of `yopass.js` now reads `📦 [yopass] script loaded, build: 2026-11-23 14:05 UTC`: a readable UTC build time instead of the opaque source hash. The time comes from the committed `build-info.json` (`{sourceHash, builtAt}`): the source hash stays the change detector, `builtAt` is reused while the sources are unchanged and renewed only when they change, so rebuilding unchanged sources never rewrites the committed assets (no wall-clock stamp, no git date).

### Fixed

- A new strict `TranslationCatalogueTest` fails on a non-en locale missing a key, on a non-en value identical to English (any length, placeholders included; values without letters are skipped) unless allow-listed per locale (brands, units, protocols, loanwords, true cognates), and on stale allow-list entries. No translation changed.

### Added

- **Console**: quiet switch for the script-loaded line: `<html data-nowo-console="quiet">` or `globalThis.NOWO_CONSOLE = 'quiet'` prints nothing. The default is unchanged.

[2.2.0]: https://github.com/nowo-tech/YopassBundle/releases/tag/v2.2.0

## [2.1.1] - 2026-11-21

### Fixed

- **Revoke is one conditional write (REQ-RUNTIME-003, audit YD1-L1).** `ShareCommandsInterface::revoke()` and the manage UI's revoke checked `revoked_at` in memory, then wrote: two concurrent revokes of the same share both wrote and both dispatched `nowo_yopass.share_revoked`, and a revoke racing a delete answered a view and dispatched the event for a share that was gone. With the Doctrine ORM driver the revoke is now `UPDATE … SET revoked_at = ?, reads_left = 0 WHERE id = ? AND revoked_at IS NULL` and the affected-row count decides: only one of two concurrent revokes writes and dispatches the event, and `revoke()` of a share deleted meanwhile answers `null` with no event. New optional repository capability `Repository\RevokingShareRepositoryInterface` (implemented by the ORM repository); `ShareRevoker::revoke()` now returns whether this call revoked the share (it returned nothing; the class is final). The MongoDB ODM and custom-repository fallback is unchanged and documented (docs/CONCURRENCY.md, residual risks); a share already revoked in memory is no longer revoked again there either.
- **Extend racing a delete (audit YD1-L1).** With the Doctrine ORM driver an extension whose conditional write matches nothing because the share was deleted meanwhile is refused with `not_found` (it answered `max_reads_not_increased` or `expiration_not_extended`); as before, nothing is written and no event is dispatched.
- **Concurrency docblocks (audit YD1-L2).** `ShareCommandsInterface::delete()` / `revoke()` say which drivers guarantee "only one of two concurrent calls returns true / dispatches": the Doctrine ORM one; MongoDB ODM and custom repositories as in docs/CONCURRENCY.md.
- **Unusable creator id in the id commands (audit YD1-L3).** Under the relation mapping with an integer `user_class` key, a `CreatorId` that is not a plain decimal id (`abc`, `07`) made `ShareCommandsInterface::create()` and `deleteAllOf()` throw Symfony's `AccessDeniedException`. `create()` now refuses it with `ShareCommandException` (new code `invalid_creator`, `ShareCommandException::INVALID_CREATOR`), and `deleteAllOf()` answers `0`, as for an unknown id. Nothing was stored or deleted before either (it failed closed). The resolver throws the new `Creator\UnusableCreatorIdException` (an `AccessDeniedException`, so existing catches still match) for that case only; any other resolver failure, such as a misconfigured `user_class` with a composite identifier, still propagates from both calls (audit YD3-L1).
- `DoctrineCreatorReferenceResolver::creatorId()` has its docblock back (audit YD1-I3); the 2.1.0 upgrade notes gain the `SHARE_ACCESS_CHECK` listener line (audit YD1-I2, docs/UPGRADING.md).

[2.1.1]: https://github.com/nowo-tech/YopassBundle/releases/tag/v2.1.1

## [2.1.0] - 2026-11-21

Additive minor for hosts that use the bundle from a DDD / hexagonal application (DDD-host checklist B1, B4, B7, B8).
Nothing is removed or renamed; the manage UI, the public reveal and the stored data do not change. No change to how
secrets are encrypted, stored, read or burned: one-time reads stay one atomic conditional update.

### Added

- **Id-based write port `ShareCommandsInterface`** (`Nowo\YopassBundle\Share`, service id = the interface):
  `create(CreatorId, ShareCreateData)`, `revoke(shareId)`, `extend(shareId, ...)`, `delete(shareId)`,
  `deleteByIds(list<shareId>, ?CreatorId)` (a scoped "delete all") and `deleteAllOf(CreatorId)` (account deletion,
  erasure). Every call takes an optional actor id for the events and returns a `ShareView` (or a count). `create()`
  applies the create form's rules (ciphertext size, configured expiration and max-reads options, payload kind, file
  shares only with a file handler) and refuses anything else with `ShareCommandException` (a code, never the input).
  Of two concurrent `delete()` calls for one share only one returns `true` and dispatches the event.
- **Read port `ShareQueryInterface`**: `find()`, `count()`, `page()` (1–1000 per page, with the total) and `ids()` over a
  `ShareCriteria` (creator ids and / or share ids, intersection or union, `any` / `active` / `inactive`, newest or
  oldest first). With the Doctrine ORM driver it selects scalar columns only (the ciphertext is never loaded); creator
  and share ids are compared exactly in PHP after the query, before paging, so a look-alike row a folding collation
  returns never takes a place. MongoDB and custom repositories are served through `find()` and the creator queries.
- **Read model `ShareView`**: id, creator id, dates, max reads, reads left, payload kind, revocation date and a computed
  state (`active`, `expired`, `revoked`, `consumed`). Never the ciphertext.
- **Access check by ids `ShareAccessGuardInterface::canManageId(UserRef, shareId, action)`**: owner by exact
  (constant-time) creator id comparison; a `UserRef` whose id is only its identifier is never the owner.
  `ShareAccessCheckEvent` gains `getUserId()`, `getUserRef()`, `getShareId()` and `getCreatorId()`.
- **Lifecycle events after the application's commit, opt-in** (Doctrine ORM driver with doctrine/dbal 4,
  `events.after_host_commit: true`; default `false`, so nothing changes unless you enable it; recommended for DDD hosts
  and planned as the 3.0 default): when the application wrapped a bundle write in its own transaction, the
  `share_created` / `deleted` / `revoked` / `extended` / `consumed` / `shares_bulk_deleted` events wait for the outermost
  commit of that connection and are dropped when it (or the savepoint they were raised in) rolls back. Without an open
  transaction they are dispatched at once, exactly as in 2.0. See [USAGE.md](USAGE.md#events-after-the-applications-commit).
- Events: `getOccurredAt()` on every lifecycle event; actor ids without a security user (`getDeletedById()`,
  `getRevokedById()`, `getExtendedById()`, `ShareBulkDeletedEvent::getViewerId()`) for the id-based commands;
  `ShareBulkDeletedEvent::REASON_DELETE_BY_IDS` with `getShareIds()`; `ShareDeleteAllEvent::getViewerId()`,
  `getSubjectId()` and `setSubjectId(string)`.
- A `CreatorId` is accepted as the creator under the relation mapping too (`getReference(user_class, id)` on the
  bundle's manager, no query); an integer key only takes a plain decimal id, anything else is refused, never cast.

### Deprecated

- The entity / security-user accessors of the events, in favour of their id getters: `getCreator()` (created, deleted,
  revoked, extended), `getDeletedBy()`, `getRevokedBy()`, `getExtendedBy()`, `ShareBulkDeletedEvent::getSubject()` /
  `getViewer()`, `ShareDeleteAllEvent::getViewer()` / `getSubject()` / `setSubject()`, `ShareAccessCheckEvent::getUser()`
  / `getShare()`. Documented only (`@deprecated`, no runtime notice in 2.1); removed in 3.0.
- Application code should call the new ports instead of `ShareCreator`, `ShareRevoker`, `ShareExtender` and
  `ShareDeleter` directly; their object-typed signatures leave the public API in 3.0.

### Changed

- Demo: runs in UiKit's demo platform shell (`nowo-tech/ui-kit-bundle` ^2.60); the demo's own masthead and layout bridges are gone and the manage and public reveal pages render inside the shell. Demo only, no bundle change.

[2.1.0]: https://github.com/nowo-tech/YopassBundle/releases/tag/v2.1.0

## [2.0.1] - 2026-11-21

### Fixed

- **2.0.0 regression: creating a share failed with a relation-mapped creator that your entity manager loaded.** With
  `database.driver: custom` on a relational platform and a repository that decorates the bundle's
  `DoctrineOrmShareRepository` (the demo's file-offloading pattern), "create a share" answered a 500: "A new entity
  was found through the relationship 'SecureShare#creator'". 2.0.0 runs that repository on the bundle's private entity
  manager (in 1.x the custom driver ran it on your manager), but the custom driver's creator resolver still hands it
  the user as your manager holds it. `DoctrineOrmShareRepository` now relates a new share, and binds the creator
  queries (list, count, retention purge, delete all), to `getReference(user_class, id)` on the private manager when that
  manager does not hold the user. The id comes from your unit of work, so an uninitialised proxy is not loaded. Your
  manager and your user are never merged, detached, flushed or cleared. The same fix covers an alias of
  `CreatorReferenceResolverInterface` of yours that returns your own entities (this failed the same way since the
  private manager became the default in 1.19.0). With the custom driver, the lifecycle events' `getCreator()` now
  returns the user in your manager too (`HostCreatorReference` is registered whenever the private manager is). Nothing
  was stored or leaked: the request failed before any write. `user_mapping: id` (no relation) and the MongoDB driver
  (its private document manager stores the creator reference by id) are not affected. New kernel tests run every
  bundle service with a creator your manager loaded, with the ORM driver and with a decorating custom repository, on
  SQLite and in the MySQL, MariaDB and PostgreSQL CI jobs.

[2.0.1]: https://github.com/nowo-tech/YopassBundle/releases/tag/v2.0.1

## [2.0.0] - 2026-11-21

2.0.0: the major removes only what 1.x announced as deprecated (REQ-ARCH-001 rules 1, 3 and 6). An application that
runs 1.22 without deprecation notices from this bundle upgrades without code changes. See
[UPGRADING](UPGRADING.md#to-200).

### Removed

- **`database.private_entity_manager: false`** (deprecated since 1.19.0): the ORM driver always reads and writes through
  the bundle's own entity manager, and the bundle never flushes, clears, closes or resets yours. `false` fails the
  container build with a message; `true` is accepted as a no-op and deprecated (removed in 3.0). The host-mode code
  paths of `ShareWriteUnit`, `DoctrineOrmShareRepository` and `DoctrineOrmShareAccessLogRepository` are gone,
  together with the 1.19 notice.
- **`database.private_document_manager: false`** (the 1.x default, deprecated since 1.22.0): the MongoDB ODM driver
  always writes through the bundle's own document manager. `false` fails the build; `true` is a deprecated no-op
  (removed in 3.0). The host document manager branch and the 1.22 notice are gone. The private manager keeps using your
  manager's own filter collection (audit XC-M1).
- **The 1.22 host-flush probe** (`nowo_yopass.host_flush_probe` and its boundary subscriber) and the custom-driver
  access log notice: there is no host mode left to report.
- **`Security\YopassAccessCheckerInterface`** and its service alias (deprecated since 1.19.0, alias notice since
  1.22.0). `ConfigurableYopassAccessChecker` implements only `YopassAccessPolicyInterface` and its methods take
  `?UserRef`. A configured `security.access_checker` whose class does not implement `YopassAccessPolicyInterface`, or
  cannot be loaded because it still implements the removed interface, fails the container build with a message
  naming the class. A service registered by autodiscovery (an `#[AsAlias]` / `#[AsDecorator]` checker) that still
  implements the removed interface fails the build too, instead of being dropped silently.
- **`YopassEntityManager::onKernelRequest()`** (deprecated since 1.20.0; `YopassEntityManagerBoundarySubscriber` handles
  the boundaries).
- **`Ui\CssFramework::loadsBootstrapCompatibleCdn()` / `loadsBootstrap4Cdn()`** (deprecated since 1.10).
- **Configuration keys deprecated since 1.10:** root `route_prefix` and `templates.layout|manage|created|public`,
  `security.admin_roles|create_roles|list_roles|revoke_roles`, `web_ui.css_framework` / `web_ui.icon_set`. Each now
  fails the build with the key that replaces it (no silent mapping). The UiKit seeding from `web_ui.css_framework` /
  `icon_set` and the `nowo_yopass.web_ui.css_framework` / `icon_set` parameters are gone.
- **Templates and Twig globals deprecated since 1.10:** `@NowoYopassBundle/_legacy_layout.html.twig`,
  `@NowoYopassBundle/layout_integrate_host.html.twig`, the `nowo_yopass_layout_template`, `nowo_yopass_css_framework`
  and `nowo_yopass_icon_set` globals (`Twig\YopassTwigExtension`). A `web_ui.layout_template` that does not render the
  UiKit canonical blocks now fails with a clear error instead of being wrapped in the 1.x bridge.

### Changed

- **The custom driver's access log** (`database.driver: custom` on a relational platform, `access_log.enabled`, no
  `access_log.repository`) is written through the bundle's own entity manager on `database.entity_manager`: same
  connection, same table. Your entity manager is no longer flushed by it. A share that your repository returns is
  related to the log row by a reference of the same id. **Your repository must commit the consume read itself**
  (UPGRADING, "Private manager only"): a read that was only changed in your manager is no longer saved by the access
  log flush.
- `database.private_document_manager` now reports `true` as its default (no effect, see above).
- The constructor arguments `$registry`, `$managerName` (and `$hostFlushProbe`) of `DoctrineOrmShareRepository`,
  `DoctrineOrmShareAccessLogRepository` and `DoctrineMongoShareRepository` are ignored (they served the removed host
  mode) and will be removed in 3.0. The bundle builds the repositories with its private manager; a repository
  constructed by hand without one works on the manager it is given.
- `ShareWriteUnit` (`@internal`) takes only the bundle's private entity manager.

### Fixed

- **opcache preloading without doctrine/mongodb-odm:** Symfony's preloader followed the public signature of
  `YopassDocumentManager::get()` into the internal `YopassPrivateDocumentManager` and logged "Can't preload unlinked
  class Nowo\YopassBundle\Doctrine\YopassPrivateDocumentManager: Unknown parent Doctrine\ODM\MongoDB\DocumentManager"
  at every start in applications that do not install the ODM (since 1.22.0). `get()` now declares the ODM
  `DocumentManager` it extends (the instance is unchanged).

### Security

- 1.x support after 2.0.0: security fixes rated Moderate and above are backported to the last 1.x minor for 6 months;
  Low ones are fixed in 2.x only. See `.github/SECURITY.md`.

[2.0.0]: https://github.com/nowo-tech/YopassBundle/releases/tag/v2.0.0

## [1.22.0] - 2026-11-20

### Added

- **MongoDB ODM: the bundle's own document manager (opt-in, REQ-ARCH-001 rule 6).**
  `database.private_document_manager: true` reads and writes shares through a private document manager built on
  `database.document_manager` (same client, database and collection; its mapping, metadata cache, proxies, hydrators
  and event manager; its own repository factory). Its BSON filters are **your manager's own filter collection**: every share query
  (find, consume, removes) applies exactly the filter instances you enabled, with their parameters and any state they
  hold in properties, as in the default mode. Nothing is copied. A share write then never writes a change you left pending on your document manager, and
  the bundle never flushes, clears, closes or resets it. The private manager follows the lifecycle of the ORM one: one
  per unit of work, dropped at the outermost request, Messenger message and console command boundaries and at
  `kernel.reset` (FrankenPHP worker mode with kernel reset off included; discarded unflushed changes are logged as a
  count), replaced when closed. The creator is referenced in the private manager, and the lifecycle events still hand
  you the user of **your** document manager. Default `false` in 1.x; the only mode in 2.0.
- **Host-flush probe (ORM host mode).** With `database.private_entity_manager: false`, and for the access log of the
  custom driver on a relational platform, right before the bundle flushes your entity manager, transaction-doctrine's `HostFlushProbe` reports every entity class of yours with
  pending work: one `E_USER_DEPRECATED` per class per unit of work, "Your pending changes to App\X were flushed by
  NowoYopassBundle; 2.0 no longer does." Read-only; reset at every outermost boundary and at `kernel.reset`. Not
  registered with the private entity manager (the default) or the MongoDB driver.
- Requires `nowo-tech/transaction-doctrine` `^1.9` (was `^1.8.1`).

### Deprecated

- **MongoDB ODM driver without `database.private_document_manager: true`:** the bundle flushes your document manager
  when it stores shares. A notice is triggered when the container is built; set the option to `true` now. In 2.0 the
  option is the only mode.
- **The custom driver's access log on your entity manager:** with `database.driver: custom` on a relational platform and
  the bundle's access log (no `access_log.repository`), the bundle flushes `database.entity_manager`. A notice is
  triggered when the container is built; set `access_log.repository` (or disable the access log) to stop it now. In
  2.0 the access log is written through the bundle's own entity manager on the same connection.
- **The `YopassAccessCheckerInterface` service alias:** autowiring it now triggers a deprecation notice; type-hint
  `YopassAccessPolicyInterface`. The interface (deprecated since 1.19.0) and its alias are removed in 2.0. The notice of
  a checker implementing only that interface now says so.

[1.22.0]: https://github.com/nowo-tech/YopassBundle/releases/tag/v1.22.0

## [1.21.1] - 2026-11-20

### Changed

- Demo: aligned with UiKit (`demo-nav-*` test ids on the shared `demo-masthead`, brand and title as in the reference demos, UiKit's own flash block).
- Requires `nowo-tech/transaction-doctrine` ^1.8.1 (fixes GHSA-9wh3-m3m5-jffx and GHSA-65w2-9r4h-848g).

### Fixed

- `docs/CONCURRENCY.md`: the MongoDB residual risk now describes the real races (two concurrent `maxReads` raises from the same state both apply their delta; concurrent expiration extensions are last-write-wins) instead of a read given back by an extension, which cannot happen since `readsLeft` uses `$inc` (audit UH-YP-3).
- Configuration tree split so the bundle compiles on PHP 8.3+ thread stacks of 512 KiB (FrankenPHP Alpine images): `Configuration::getConfigTreeBuilder()` was one fluent chain that needed more than 512 KiB of stack to compile ("Maximum call stack size ... reached during compilation"). It is now built by one private method per section, with the same builder calls in the same order, so the tree, its defaults, validation and reference dumps are unchanged. A test compiles the sources and builds the tree under a 512 KiB stack.

[1.21.1]: https://github.com/nowo-tech/YopassBundle/releases/tag/v1.21.1

## [1.21.0] - 2026-11-19

### Added

- Concurrency (REQ-RUNTIME-003): lock conflicts (deadlock, lock wait timeout, serialization failure) on the bundle's routes answer `409` + `Retry-After` + `X-Conflict-Code: CONFLICT_001` when nothing was committed, or `409` + `CONFLICT_002` (no `Retry-After`) when part of the request may be (`YopassConflictListener`, transaction-doctrine ^1.6 request mark and commit ledger). The public consume answers `{status: "conflict" | "conflict_committed", code}`, the manage JSON endpoints `{error, code}`, the pages your error page. Unique violations and lost connections are not mapped.
- `nowo_yopass.conflict_response` options: `status` (409 or 503), `retry_after` and `commit_tracking` (`bundle`, `all`, `off`).
- `ExpirationExtendingShareRepositoryInterface` (optional, implemented by the ORM repository): the expiration only moves forward, in one conditional UPDATE.
- `docs/CONCURRENCY.md`: write paths, codes, host options and residual risks; two-connection race tests on MySQL 8.4, MariaDB 11.4 and PostgreSQL 16 / 17 (DBAL 3 and 4) in the required CI job "Databases on …", `make test-with-db`, and the "Dependency floor" CI job (lowest `nowo-tech/transaction-*`, demo lock check).
- Requires `nowo-tech/transaction-contract` ^1.0 and `nowo-tech/transaction-doctrine` ^1.6.

### Changed

- The public consume is one transaction: the read and its access log row commit together, the `share_consumed` event and the ciphertext come after the commit.
- The extension is one transaction: the max reads raise and the new expiration commit together.
- Create runs the retention purge before storing the new share.
- The retention purge deletes in chunks of 500 primary keys instead of one range DELETE over `created_at`.
- The reveal page and the extend dialog show a "try again" / "reload" message for the new conflict answers (7 locales).

- Demo: the shell is UiKit's admin and guest layouts with a UiKit masthead and flashes (no Tabler or icon CDN, no `demo.css`), `demo/symfony8/composer.json` requires `nowo-tech/ui-kit-bundle` ^2.53 and the form theme is UiKit's (REQ-DEMO-014); README screenshots refreshed.
- docs: Spec Kit baseline refreshed (REQ-SPECKIT-001 / REQ-SPECKIT-003 sweep 2026-11-16): `specs/001-baseline/code-inventory.md` maps all 149 production units under `src/` (71 added, 3 stale rows removed) and `spec.md` gains the matching `FR-*` groups; no code change

### Fixed

- A lock conflict on the public consume answered `500`; it now answers `409` `CONFLICT_001`, and the reader may simply retry (the read was not taken).
- A failure after the read (the access log insert, a lock conflict) burnt the read with a `500`, so nobody received the secret; the read is now rolled back.
- An extension could commit its max reads raise and then fail on the expiration (half saved), and two concurrent extensions could move the expiration back; both fixed.
- A purge failing after a new share was stored answered an error for a share that existed (its links were lost); the purge now runs first.

[1.21.0]: https://github.com/nowo-tech/YopassBundle/releases/tag/v1.21.0

## [1.20.5] - 2026-11-13

### Fixed

- **Create form no longer answers HTTP 500 to a POST that omits the choices:** a POST without `expiresIn` /
  `maxReads` (or with them empty), or a form submitted with `null`, mapped `null` onto the non-nullable
  `ShareCreateData` properties and raised a `TypeError` (`InvalidTypeException`) from `handleRequest()`. This happened
  before the CSRF verdict, so even an invalid token produced the 500 (with a stack trace in debug mode). The non-nullable
  properties exist since 1.0.0, so every release `>= 1.0.0 < 1.20.5` is affected. Impact: an authorized user (create
  role, default `ROLE_ADMIN`) hurting only their own request; no share, ciphertext, key or other user's data is
  exposed and nothing is persisted. Cross-site use is blocked by the `Sec-Fetch-Site` check. The missing or empty values
  now take the configured `default_expiration` / `default_max_reads`; a post without a ciphertext is then rejected by
  the ciphertext constraint as before (a plain redirect instead of a 500). A post that does carry a ciphertext now
  stores a share with those defaults (302, or 201 for JSON). The defaults are always offered choices (the container
  build refuses a `default_expiration` that is not an `expiration_options` id or a `default_max_reads` that is not in
  `max_reads_options`), so the submitter gets nothing they could not already select by hand, and the share is theirs only.

### Changed

- **Coverage gate at 100%:** the `Code Coverage` CI job runs `composer test-coverage-100`, and `composer coverage-check`
  (and `make coverage-check`) now require 100% too; they previously asked for 99%, which contradicted
  `test-coverage-100`.

### Tests

- `ShareManageController`: the not-found paths of `created()` and `preview()` (foreign share, share deleted between the
  guard and the retriever), the access log in the preview payload, and the `extend()` and `delete()` rejection paths
  (invalid CSRF, foreign share, empty or non-positive bodies, unknown expiration, non-increasing max reads).
- `ShareCreateType` and `ClientOnlyFieldsTrait`: submissions without usable fields and scalar submissions, detaching
  and renaming children that are absent. Statement coverage is 100%.

[1.20.5]: https://github.com/nowo-tech/YopassBundle/releases/tag/v1.20.5

## [1.20.4] - 2026-11-13

### Security

- **Exact creator ids (`user_mapping: id`, REQ-SEC-006, patch 1.20.4):**
  - `CreatorId` refuses ids with spaces (edge or inner, NBSP), control, zero-width, bidi or BOM characters, and invalid
    UTF-8. A security user with such an id is refused as a creator. Shares stored earlier with such an id are no longer
    reachable through the creator lookups.
  - `findByCreatorPaginated()` matches the creator with `===` before it cuts the page (ORM and MongoDB). Before, a
    look-alike creator's rows (`AbC` under a folding collation) could take the page, and the creator's own shares were
    missing from it. No other creator's share was ever returned.
  - `creator_id` gets `utf8mb4_0900_bin` (MySQL 8.0.17+) or `utf8mb4_nopad_bin` (MariaDB) instead of the PAD SPACE
    `utf8mb4_bin`. MySQL 5.7, or a `server_version` without its patch number, keeps it, with a logged warning.
  - MongoDB: creator queries and deletions use the binary `simple` collation. The legacy int / ObjectId forms of an id
    are matched with `\z` (before, `7\n` also deleted the shares stored for the int creator `7`) and the lower-case hex
    form only.
  - Existing tables: detection queries and `ALTER TABLE` in UPGRADING.

[1.20.4]: https://github.com/nowo-tech/YopassBundle/releases/tag/v1.20.4

## [1.20.3] - 2026-11-13

### Fixed

- **Unit boundary tracker: per-worker message depth, request stack (audit NX CR1–CR3).** The tracker kept one
  process-wide "message in flight" flag and judged a main request outermost without looking at other main requests.
  A Messenger worker run in-process inside a message handler ended the outer message, so the inner worker's messages
  and a main request handled later by the outer handler cleared the outer unit (CR1); a main request handled
  in-process inside another main request cleared the outer one (CR2); a message skipped by a
  `WorkerMessageReceivedEvent` listener (`shouldHandle(false)`) stayed in flight until the worker stopped (CR3). It now
  keeps a stack of the running workers (`WorkerStartedEvent` / `WorkerRunningEvent` / `WorkerStoppedEvent`), each with
  its own message, and a stack of the main requests in flight, popped by their own `kernel.finish_request` /
  `kernel.terminate` (unbalanced events heal); a skipped message ends with its received event or at its worker's next
  `WorkerRunningEvent`. Message boundaries clear only outside another message. No configuration change.
- **Unit boundary tracker: aborted worker runs, skip read, nested terminate (audit OB).** A Messenger run aborted by an
  exception thrown out of `Worker::run()` (a throwing received, handled or running listener) left its worker "in
  flight", so inside a long-running command every later worker's messages stopped clearing (OB-M1) and the worker stack
  grew with every aborted run (OB-L1); the tracker now holds weak references to the worker and to the received event of
  the message in flight, and drops a run as soon as either is gone. The `shouldHandle(false)` read at the end of a
  received event no longer ends an outer message when a listener already ended the skipped one (OB-L2). The
  `kernel.terminate` of a main request handled in-process inside another one no longer clears the outer request nor
  resets the tracker (OB-L3). Note: in hosts with Messenger, DoctrineBundle's own subscriber clears every manager after
  each message, so a worker run inside a handler keeps the bundle's pending events and memos, not the identity map.
  Audit OB2-L1: a main request also drops the requests left in flight when the oldest one is not the kernel's main
  request (host code left the `RequestStack` unbalanced, then a request threw out of `HttpKernel::handle()`), so the
  next requests keep clearing instead of never clearing again for the rest of the worker's life.

[1.20.3]: https://github.com/nowo-tech/YopassBundle/releases/tag/v1.20.3

## [1.20.2] - 2026-11-12

### Fixed

- **1.20.0–1.20.1: host listeners using service repositories crashed on the private manager (audit NZ-M1):** the
  private manager's own `DefaultRepositoryFactory` cannot build a `ServiceEntityRepository` (its constructor takes a
  registry), and the private manager shares the host's event manager, so a host `onFlush` or `postLoad` listener that
  called `getRepository()` on a host entity made the bundle's next flush throw a `TypeError`. `YopassEntityManager` now uses
  a bundle-owned `PrivateManagerRepositoryFactory`: service repositories (`ServiceEntityRepositoryInterface`) come from
  the source configuration's factory, every other repository is built and kept per manager, so replaced managers are
  still not retained (audit NX, about 58 KB each in worker mode with kernel reset false). Patch release 1.20.2.
- **SQL filter mirroring (audit NZ-L4):** since 1.20.0 the private manager has a copy of the configuration, so a filter
  registered on the source configuration after the private manager existed made `get()` throw
  `InvalidArgumentException: Filter 'x' does not exist`. The class of each enabled source filter instance is now
  registered on the copy, also when a filter is registered again under the same name with another class.

[1.20.2]: https://github.com/nowo-tech/YopassBundle/releases/tag/v1.20.2

## [1.20.1] - 2026-11-12

### Fixed

- **The stale-manager check of the private entity manager could throw out of `get()`** (audit NX follow-up, Low). Counting the pending work of a manager marked stale by a rollback computes change sets and was unguarded, unlike `reset()`. It is now guarded: on any `Throwable` only the exception class is logged, the manager is treated as stale and replaced by a fresh one.

[1.20.1]: https://github.com/nowo-tech/YopassBundle/releases/tag/v1.20.1

## [1.20.0] - 2026-11-12

Target version: 1.20.0 (minor). REQ-RUNTIME-002 (FrankenPHP worker mode, kernel reset false) for the bundle's own
entity manager. No configuration change; the defaults are unchanged (`database.private_entity_manager: true` with the
`doctrine_orm` driver, as in 1.19.0).

### Fixed

- **Outermost boundaries only (C9).** The private entity manager (`YopassEntityManager`) was cleared at every
  `kernel.terminate`, `console.terminate` and Messenger handled / failed event, including those of a command, a
  message or a main request run in-process inside another unit (a command started from a controller, a nested
  `HttpKernel::handle()`), which detached the outer unit's shares and dropped its unflushed bundle changes. It is now
  dropped by `YopassEntityManagerBoundarySubscriber` at the OUTERMOST boundary of a main request, a Messenger message
  (now also when the message is received) and a console command only. The bookkeeping (`UnitOfWorkFrames`, same
  design as PageBuilderKitBundle 1.15.1 / TranslationYamlToolsBundle 1.18.1, audits NM / NL2-v / NL2-v2 / NR-b)
  changes at `PHP_INT_MAX` and survives listeners that throw or stop the propagation: console runs are frames keyed by
  command and input that save and restore the message / request state, a run whose `console.error` listener threw is
  dropped at the next unit, a top-level `kernel.terminate` resets the main-request counter, and
  `WorkerMessageSkipEvent` / `WorkerStoppedEvent` end the in-flight message.
- **Rollback on the connection (doctrine/dbal 4).** A DBAL middleware on the connection of
  `database.entity_manager` (only that connection) tells the private manager when a transaction or savepoint was
  rolled back or a commit failed; the manager is replaced at its next use unless it still has scheduled work, so an
  identity map describing rolled-back shares is never reused.
- **Replaced private managers no longer stay in memory.** The private manager used the application's repository
  factory (DoctrineBundle's `ContainerRepositoryFactory`), which keeps one repository per manager instance for the
  life of the process, so every manager replaced after a failed flush or dropped by `kernel.reset` stayed in memory.
  The private manager now uses a copy of the source configuration with its own `DefaultRepositoryFactory` (same
  mapping, caches and proxies). Found by the new kept-alive kernel test (about 34 KB per replaced manager).
- **Savepoints for bulk writes inside an application transaction.** Consume, raise max reads and the bulk deletes run
  inside a savepoint when the application opened a transaction on the connection, so a failing bundle statement never
  leaves the application's transaction aborted (PostgreSQL). Outside a transaction nothing changes.
- **A failing boundary inspection never keeps a broken manager (audit NX Y1).** `YopassEntityManager::reset()` counted
  the unflushed work (which computes change sets) before dropping the manager; when that threw (a wrongly typed
  association from a custom creator resolver, a throwing listener) the broken manager was kept and every later
  request failed until the worker restarted. The manager is now dropped first; counting and clearing the dropped
  manager each run in their own `try`/`catch` and only log a generic warning (exception class, no values).
- **The original exception wins over a failing savepoint rollback (audit NX).** When rolling back to the bundle's
  savepoint fails too, `YopassSavepoint` now rethrows the write's own exception instead of the rollback error.

### Changed

- The private manager is dropped (not only cleared) at a boundary and at `kernel.reset`; unflushed bundle changes of
  the finished unit are discarded and logged as a warning (`logger`, when present).
- `YopassEntityManager` is no longer an event subscriber; `YopassEntityManager::onKernelRequest()` is deprecated (no
  longer called by the bundle, removed in 2.0). New read-only helpers: `isCreated()`, `isStale()`, `pendingCount()`.

### Tests

- `tests/Integration/Worker/WorkerKeptAliveKernelTest.php`: one kept-alive kernel, `services_resetter` never called,
  1,000 units (requests through `http_kernel` and Messenger messages) alternating two users; per-user isolation, the
  private manager never survives a unit, the application's pending insert is never flushed, memory growth < 4 MB
  after a 100-unit warm-up.
- `tests/Integration/Worker/ConsoleBoundaryCounterTest.php`: probes with a real console Application and HttpKernel
  (throwing terminate / error listeners, unknown and stopped nested commands, self-recursive command, error listener
  at `PHP_INT_MIN`, throwing received listener inside a consume command, nested main request, failed command inside a
  failed message then a stopped worker, request without `kernel.finish_request`).
- `tests/Integration/PrivateEntityManagerRollbackTest.php`: rollback / savepoint rollback / failed commit replace the
  private manager; bulk writes inside an application transaction use a savepoint.

[1.20.0]: https://github.com/nowo-tech/YopassBundle/releases/tag/v1.20.0

## [1.19.0] - 2026-11-11

REQ-ARCH-001 for DDD / hexagonal hosts, additive and opt-in on the API side.

### Added

- **Framework-free access policy (rule 3).** `Security\YopassAccessPolicyInterface` (`canAccess` / `canCreate` /
  `canList` / `canRevoke` with a `?Security\UserRef`: id, identifier, roles), accepted by `security.access_checker`
  and aliased. The default role checker implements it and the deprecated interface with the same answers; deny by
  default is kept (unknown features and a signed-in user without id or identifier are denied).
- **The bundle's own entity manager (rule 6).** `Doctrine\YopassEntityManager`: with the `doctrine_orm` driver, shares
  and the access log are read and written through a private entity manager built on `database.entity_manager` (same
  connection, mapping, events and tables). It is emptied at the request, console and Messenger boundaries and replaced
  when closed (REQ-RUNTIME-002). New key `database.private_entity_manager` (default `true`).
- **XML mapping (rule 2).** `database.mapping: xml` registers `src/Resources/config/doctrine/*` instead of the
  attribute mapping (same tables and columns).
- USAGE "Standard Symfony host" and "DDD host" sections; a kernel test for both host kinds.

### Changed

- **A share write no longer flushes the application's entity manager.** Before, `ShareCreator`, `ShareRevoker`,
  `ShareExtender`, `ShareDeleter`, the retention purge and the access log flushed `database.entity_manager`, writing
  every change the application had pending in it. Shares, the one-time view and expiry behave as before, and rows still
  join a transaction the application opened (`PrivateEntityManagerIntegrationTest`).
- **BC (relation mapping):** `SecureShare::getCreator()` on a share loaded or created by the bundle is now a
  reference in the bundle's entity manager (same class and id), not the application's managed user object. Do not
  persist it into your own manager; use `getCreatorId()`. The lifecycle events (`ShareCreatedEvent`,
  `ShareExtendedEvent`, `ShareRevokedEvent`, `ShareDeletedEvent`) are not affected: their `getCreator()` returns the
  user **in the application's entity manager** (the managed instance, or a lazy reference built from the creator id),
  so a listener can relate it to its own entities and flush (`Doctrine\HostCreatorReference`, audit MO-Y-L1).
- The SQL filters enabled on `database.entity_manager` (tenant, soft delete…), with their parameters, are applied to
  the bundle's entity manager on every call (MO-Y-L2); a filter whose parameters changed is re-created, so a value
  the application no longer sets (a previous tenant) never survives (MO-Y-D-L1).
- **Rule 6 covers the Doctrine ORM driver only.** With `database.driver: doctrine_mongodb` the bundle still flushes
  the document manager `database.document_manager`, and with `custom` your repository decides (MO-Y-L3).
- `UserRef::$idIsIdentifier` (true when the security user has no usable `getId()` and its identifier stands in for
  the id, MO-Y-I4). `YopassAccessPolicyInterface` / `YopassAccessCheckerInterface` are aliased only when the
  configured checker's class implements them (MO-Y-I2).

### Deprecated

- `Security\YopassAccessCheckerInterface`: implement `YopassAccessPolicyInterface`. Removed in 2.0.
- `database.private_entity_manager: false` (triggers a deprecation when the container is built). Removed in 2.0.

[1.19.0]: https://github.com/nowo-tech/YopassBundle/releases/tag/v1.19.0

## [1.18.0] - 2026-11-11

DDD host path: creator ids instead of user relations, an id-typed repository port and a pluggable access log; binary collation on creator ids. See [UPGRADING](https://github.com/nowo-tech/YopassBundle/blob/v1.18.0/docs/UPGRADING.md#to-1180).

### Added

- **`user_mapping: relation|id`** (default `relation`). With `id`, a share stores its creator id in a string column
  (`creator_id`, length 128, ORM) or a string field (`creator`, MongoDB): no relation and no foreign key (the metadata
  listener replaces the relation with a plain column), and `user_class` need not be mapped in the bundle's entity / document manager (plain PHP security users,
  UUID ids). Shares then return a `CreatorId` value object (`getId()`) from `getCreator()`; owner checks, events
  (`getCreatorId()`), listings and the custom driver work the same. `CreatorReferenceResolverInterface` returns a
  `CreatorId` in that mode; any user that is neither `user_class`, a `CreatorId` nor listed in
  `accepted_user_classes` is still refused.
- **`CreatorIdShareRepositoryInterface`** (implemented by the ORM and MongoDB repositories): `findByCreatorId()`,
  `countByCreatorId()`, `removeAllByCreatorId()` for hosts that only know the user id. With the id mapping there is
  no `ON DELETE CASCADE`: call `removeAllByCreatorId()` from your "user deleted" handler.
- **`access_log.repository`** (rule 5): a service implementing `ShareAccessLogRepositoryInterface` used with every
  database driver (MongoDB and custom included). The access history is then available whatever the backend, and the
  bundle no longer maps its `ShareAccessLog` entity.
- `SecureShare` / `SecureShareDocument` constructors accept the creator id as a string (or a `CreatorId`).
- Id mapping compares creator ids byte for byte (audit LQ-Y-L1): binary collation on MySQL / MariaDB (`utf8mb4_bin`)
  and SQL Server, an index on `creator_id`, and exact post-filters in the ORM lists, counts and deletions. Ids longer
  than 128 bytes or with leading / trailing whitespace are refused. On MongoDB the per-user deletions also match the
  int / ObjectId creator values stored before a relation → id switch (LQ-Y-L2; see UPGRADING for the one-off
  conversion). CI job on MySQL 8.0, MariaDB 11.4 and PostgreSQL 17.
- Tests on both host kinds: the standard ORM host (relation), and a strict DDD host with only the bundle entities
  mapped, plain-PHP users with UUID ids (ORM and MongoDB).

[1.18.0]: https://github.com/nowo-tech/YopassBundle/releases/tag/v1.18.0

## [1.17.0] - 2026-11-10

Target: **1.17.0** (DDD P2, audit 2026-11-09: "link consumed" event). See [UPGRADING](UPGRADING.md#to-1170).

### Added

- **`YopassEvents::SHARE_CONSUMED`** (`ShareConsumedEvent`): dispatched by `ShareRetriever::consume()` after a read of
  a public link was stored (the atomic `consumeReadIfAvailable()` returned the share), with every driver (Doctrine
  ORM, MongoDB, custom). Ids and counters only: share id, creator id, read number, max reads, reads left, consumed at,
  payload kind; no ciphertext, no entity, no reader IP address or user agent. Never fired for a refused read
  (expired, revoked, used up, unknown). The read is already spent when the event fires, so a throwing listener is
  logged (share id and exception class) and ignored: the reader still gets the secret.
  With Doctrine ORM the counters are re-read right after the conditional `UPDATE`: under concurrent reads two events
  can report the same numbers, so listeners must be idempotent (audit KN-Y-L2). Dispatch and logging live in the
  internal `ShareConsumedNotifier`, which never reads the ciphertext; the zero-knowledge source scan now also asserts
  that no file both reads the ciphertext and logs (KN-Y-L1).

[1.17.0]: https://github.com/nowo-tech/YopassBundle/releases/tag/v1.17.0

## [1.16.0] - 2026-11-09

Target: **1.16.0** (DDD / hexagonal adapter fixes, audit 2026-11-09; JS-L1 / JS-L2 of the 1.15.1 audit). See [UPGRADING](UPGRADING.md#to-1160).

### Added

- **Creator reference resolver.** New port `Creator\CreatorReferenceResolverInterface` (default
  `DoctrineCreatorReferenceResolver`, aliased): `user_class` instances are stored as before; an instance of a class
  listed in the new option **`accepted_user_classes`** (default `[]`) becomes `getReference(user_class, id)` when a
  share is created and in the creator queries (list, count, delete all, retention). The security user no longer has
  to be the Doctrine entity, but only listed classes are trusted (audit JX-Y1): any other user is refused
  (`AccessDeniedException`) with every driver — the custom one included, where `ShareCreator`, `ShareLister`,
  `ShareDeleter` and `ShareRetentionPurger` check before calling the host repository (JX-Y6) — and ids ≤ 0 / empty
  ids are refused. New `Creator\CreatorClassPolicy`.
- **Scalar ids on the events and the share.** `getCreatorId()` on `ShareCreatedEvent`, `ShareRevokedEvent`,
  `ShareDeletedEvent`, `ShareExtendedEvent` and `SecureShare`; `getRevokedById()`, `getDeletedById()`,
  `getExtendedById()`; `ShareBulkDeletedEvent::getSubjectId()` / `getViewerId()`. Object payloads unchanged.
- **`Repository\MaxReadsRaisingShareRepositoryInterface`** (optional capability of a share repository), implemented
  by the ORM repository.
- `ShareAccessLog::getShareRef()` / `ShareAccessLog::referenceFor()` and
  `DoctrineOrmShareAccessLogRepository::findByShareId()` (the trail of a deleted share).
- USAGE: "Using it from a DDD / hexagonal application".

### Changed

- **Share ownership requires an accepted user class (audit JX-Y1).** `ShareAccessGuard` grants the owner rights only
  to a `user_class` instance (or a listed `accepted_user_classes` instance) with a usable id equal to the creator's;
  before, any object with the same `getId()` was the owner (Admin#5 could manage Customer#5's shares in a
  multi-provider host). `SHARE_ACCESS_CHECK` listeners can still grant.
- **The read audit trail outlives its share (owner decision).** `share_access_logs.share_id` is now nullable with
  `ON DELETE SET NULL` (was `NOT NULL … ON DELETE CASCADE`): deleting a share — or its creator, whose shares are still
  deleted with them — keeps every access-log row. New column `share_ref` (CHAR(64), SHA-256 hex of the share id,
  indexed) keeps the rows of one share together. `ShareAccessLog::getShare()` now returns `?SecureShare`. **Schema
  migration required** when the access log is enabled (ORM only; the MongoDB driver has no access log): see UPGRADING.

### Fixed

- **Raising max reads no longer gives back reads consumed meanwhile (JS-L1).** ORM: the raise is one conditional
  `UPDATE … SET reads_left = reads_left + delta, max_reads = :new WHERE id = :id AND revoked_at IS NULL AND
  max_reads = :old`; a share revoked (or raised) meanwhile is not extended and the extend fails with `revoked` /
  `max_reads_not_increased`. MongoDB: `readsLeft` is mapped with `strategy: 'increment'`, so the save writes
  `$inc (new − loaded)`, which commutes with the consume `$inc -1`; a negative stored count (a revoke saved from a
  stale copy) loads as 0.
- **MongoDB: `findByCreatorPaginated()` threw a `TypeError`** (`array_map()` on the cursor iterator).
- Wording (JS-L2): a save never clears or moves the stored revocation date; a share saved from a copy loaded before
  another worker revoked it may still store a non-zero remaining-reads count on the revoked document (harmless:
  consuming requires no revocation).

[1.16.0]: https://github.com/nowo-tech/YopassBundle/releases/tag/v1.16.0

## [1.15.1] - 2026-11-09

Target: **1.15.1** (patch). MongoDB driver only; the Doctrine ORM path does not change. See [UPGRADING](UPGRADING.md#to-1151).

### Security

- **MongoDB: extending a share gave its reads back.** Saving an existing share (extend, revoke) copied max reads onto
  the document through `setMaxReads()`, which also resets the remaining reads. A secret read N times got all its
  reads again when its creator extended it, so the link could be opened more times than its limit. Saving now
  copies the remaining reads as they are. Affects every release with the `doctrine_mongodb` driver (1.0.0 to 1.15.0).
- **MongoDB: a save could not undo or move a revocation.** Every save of a revoked share called `revoke()` again and
  stamped a new `revokedAt`. Revocation is now one-way on the document: its first date is kept, and a share loaded
  before another worker revoked it cannot clear the revocation when it is saved.

### Fixed

- **MongoDB: shares load with their stored dates.** Loading rebuilt the share through its constructor and replayed
  reads and `revoke()`, so `createdAt` and `revokedAt` came back as the load time (manage list, events). New
  `SecureShare::reconstitute()` rebuilds a share from stored values unchanged; the MongoDB repository uses it through
  `SecureShareDocument::toShare()`, and `SecureShareDocument::fromShare()` / `syncFrom()` copy every field when saving.
  Custom repositories can use `reconstitute()` too.
- **MongoDB: the creator reference resolves on load.** The metadata listener remapped `creator` to
  `nowo_yopass.user_class` in the association mapping only; the ODM hydrator reads the field mapping, so loading a
  share failed with "Class UserInterface does not exist" unless the host also set `resolve_target_documents`.

### Tests

- MongoDB round trip of every field against a real server (`tests/Integration/Mongo`, runs when
  `YOPASS_TEST_MONGODB_URL` is set; skipped otherwise), plus unit tests of the document mapping and an ORM test that
  extend and revoke keep reads left and the revocation date.

[1.15.1]: https://github.com/nowo-tech/YopassBundle/releases/tag/v1.15.1

## [1.15.0] - 2026-11-06

One icon per action on the manage page, and a retention notice in the viewer's language. See [UPGRADING](UPGRADING.md#to-1150).

### Changed

- **New share** (header and empty state, `web_ui.create_mode: dialog`) is kind `share` instead of `create`; it stays primary and keeps its label. **New share** and **Delete all** now draw their kind's icon next to the label (`Action::display: icon_text`, no icon name in the bundle). With `icon_set: none` they stay text.
- **Extend** is kind `extend` (was `restore`) and **Revoke** is kind `revoke` (was `cancel`), so they get their own icons. Requires **UiKit 2.35** (`^2.35`), the first release with these kinds.
- **View** no longer forces `variant: primary`: a filled primary never goes in a table row. It resolves to UiKit's neutral row variant, and a host paints it through the `action_neutral` slot.
- Dev image: `intl` and full ICU data in the root `Dockerfile`, needed by the tests of the new catalogues.

### Fixed

- **Retention purge (it deletes secrets, see [UPGRADING](UPGRADING.md#to-1150)):** `shares.retention.max_age` with several terms had only its first term negated, so `1 month 2 days` meant minus one month plus two days. Every `<N> <unit>` term is now negated, in the purge and in the config validator, whatever separates the terms (blanks, line breaks, no-break spaces, commas). Single-term values give the same cutoff as before.
- **Retention purge, data loss:** a `max_age` whose cutoff is not in the past (`-14 days`, `1 month ago`, `0 days`) deleted every live share. The config validator now refuses it when the container is built, so this is a behaviour change for such a host. The purge also skips such a cutoff, and a malformed one, and logs an error; `nowo:yopass:purge-old-shares` then prints an error and exits with a failure code. See [UPGRADING](UPGRADING.md#retention-a-cutoff-not-in-the-past-is-refused).
- **Retention purge, deep past:** a cutoff before the year 1001 (`100000 years`) made the purge throw on MySQL, so a create answered 500 with the share saved. It is refused the same way.
- **Retention purge, word forms:** a `max_age` that is not plain `<N> <unit>` terms (`0 days midnight`) logs a `warning` on each purge. It still purges; refusing it waits for a major version.
- **Retention notice**: `%max_age%` of `yopass.list.retention_notice` was the raw PHP modifier ("más de 14 days"). `N minutes|hours|days|weeks|months|years` (singular or plural, optional `+`) now print a translated duration in all 7 locales, through ICU plurals in the new `NowoYopassBundle+intl-icu.<locale>.yaml` catalogues. Any other modifier, a PHP without `MessageFormatter`, or a translator that does not know the duration prints the new `yopass.list.retention_notice_unspecified` without a duration. 

[1.15.0]: https://github.com/nowo-tech/YopassBundle/releases/tag/v1.15.0

## [1.14.1] - 2026-11-06

Dialog rule v2: one primary in the create dialog; the result step offers Close.

Dialog rule v2 (owner decision D-20261105-54). No configuration change. See [UPGRADING](UPGRADING.md#unreleased).

### Changed

- **Create dialog: exactly one primary.** The result-step button (shown once the links are created, replacing
  Cancel and Create) is now a **secondary Close** (was a second primary **Done**; Beacon UI-PATTERNS §16.6: a result
  step has Close only). Its label reuses `yopass.preview.close` (7 locales); `yopass.create.done` is no longer
  rendered but stays in the catalogue. The dialog's only primary is **Create link**, Cancel first. The same applies
  to the in-body button of a non-footer async form. The preview dialog is unchanged (owner decision 1.14: **Show
  content** stays the single primary in the body, attached to the key / password field; footer Close only).
- **Dialog height: none of the bundle's own.** The create and preview dialogs keep UiKit's medium / wide widths and
  take UiKit's height; with UiKit **2.31** (dialog rule v2, its new default `theme.dialog.height: content`) that is the
  content's height capped at `min(--nowo-dialog-height-md|-wide, 100dvh - 2rem)`, only the body scrolling, header
  (title + ×) and footer always in view. The bundle adds no height rule, so a host's `theme.dialog.height` choice wins.
  The 1.14 CHANGELOG wording "fixed width and height" no longer describes the target: the width is fixed, the height
  is the kit's.

[1.14.1]: https://github.com/nowo-tech/YopassBundle/releases/tag/v1.14.1

## [1.14.0] - 2026-11-05

UiKit 2.29 dialog sizes and anatomy, icons on the create Text / File tabs, a clearer Extend section in the preview
dialog. Requires `nowo-tech/ui-kit-bundle` **^2.29**. See [UPGRADING](UPGRADING.md#unreleased).

### Changed

- **Dialogs follow UiKit 2.29 "Dialog sizes and anatomy"** (UiKit `docs/PAGE_CONTRACT.md`, Beacon UI-PATTERNS §16):
  the create dialog is **medium** and the preview dialog **wide**, with the size's fixed width and height (moving
  between steps never jumps); only the body scrolls. The create dialog's actions moved to the footer, outside the
  scrolling form: **Cancel** (secondary) + **Create link** (primary, `type="submit" form="nowo-yopass-create-dialog-form"`),
  replaced by **Done** once the links are shown. The `nowo-yopass-create` controller now sits on a wrapper `<div>`
  around the `<dialog>` (new partial `manage/_create_controller_attrs.html.twig`). Revoke / delete / delete-all
  confirmations are UiKit's and unchanged. The bundle's own dialog flex / scroll / max-width CSS is gone (UiKit owns it).
- **Preview dialog:** the single primary **Show content** stays in the body, attached to the key / password field
  (owner decision: Beacon §16 input-group rule); the footer holds only **Close**.
- **Extend section** (owner review): "Current limits" is now **Now: …**; the two selects and the button sit on **one
  row** (`[Add time ▾] [Raise reads to ▾] [Extend]`), bottom-aligned, wrapping to a column under ~560 px (container
  query); the button is renamed **Extend** (es "Ampliar", 7 locales), stays secondary and is **disabled** while both
  selects keep "No change…"; a live **Will be: …** line previews the result (new expiry from the option's interval,
  reads left after raising the maximum) with the existing date formatting. After a successful extension the dialog
  updates **in place** (header badge, "Now" line, both selects reset, inline success with `aria-live="polite"`) — no
  page reload any more; errors show inline next to the row (`role="alert"`). Shorter field labels in 7 locales.
- **Create tabs:** the Text / File switch renders through the UiKit `tabs` partial (`role="tablist"`, links
  `href="#"` with `role="tab"`), with an icon each, so it follows the host tab style.

### Added

- `web_ui.icons.create_tab_text` / `web_ui.icons.create_tab_file` (defaults `tabler:file-text` / `tabler:file-upload`;
  null or blank = label only); Twig context variable `nowo_yopass_icons`.
- Expiration `<option>`s of the extend select carry `data-seconds` (the interval in seconds) for the live preview.
- **Configuration validation at container build:** `web_ui.icons.*` must match the kits' icon grammar
  (`Configuration::TAB_ICON_PATTERN`, `[prefix:]name`, as WikiBundle 1.18; null / `''` = no icon), and every
  `shares.expiration_options.*.interval` must be a PHP relative modifier that moves time forward (a malformed one
  used to fail only on create / extend). New `Support\RelativeInterval`.
- Translations `yopass.tab.label`, `yopass.create.cancel`, `yopass.extend.preview`, `yopass.extend.summary`,
  `yopass.extend.reads_one`, `yopass.extend.reads_other` (7 locales).

### Fixed (pre-release audit FO)

- **FO-L1:** an extend response arriving after the preview dialog was closed (or another share opened) is ignored and
  its request aborted, so it can no longer write the previous share's limits — or its embedded key — into the open
  share's dialog.
- **FO-I1:** Extend is disabled while its request is in flight (a double click no longer extends twice).
- **FO-I3:** a malformed expiration interval no longer makes the manage page fail (500) when the preview form is
  built; the option simply has no live preview.

### Documentation

- `ShareListRouteResolver` docblock: the `_list` HMAC key is the raw `kernel.secret`, with the message label
  `nowo_yopass.list_route|` (audit EW-I1); docs say the token is bound to the viewer's `getUserIdentifier()` (EW-I2);
  CONFIGURATION / UPGRADING: host filter values are user input — validate them, bind them as query parameters, and
  return from `overrideList()` only shares the viewer may see, since it skips `CreatorSubjectGuard` (EW-I4).

[1.14.0]: https://github.com/nowo-tech/YopassBundle/releases/tag/v1.14.0

## [1.13.0] - 2026-11-05

One create action per screen, the manage list on a host page (allow-listed route, signed for the viewer), host list filters, hardening headers on every route, no purge on GET (indexed retention). See [UPGRADING](UPGRADING.md#to-1130).

### Added

- **Host page for the list:** `YopassEvents::SHARE_LIST_ROUTE` (`ShareListRouteEvent::setRoute($name, $params)`) lets a host that shows the manage list on its own page (e.g. `/projects/{id}/secrets`, forwarding to the list controller) set that page's route. The pager, the filter form and the redirects after revoke / delete / delete all use it. The route must be the manage route or listed in the new `web_ui.list_routes`; parameters must be scalars.
- **Redirect safety (REQ-SEC-004):** the action forms carry the list route as a hidden `_list` token: route name + scalar parameters, HMAC-SHA256 signed with `kernel.secret` for the viewer that rendered the list. The handlers verify the signature for the current viewer and the allow-list, then let the router build the URL; a missing, forged, foreign, not-allowed or unbuildable value falls back to the manage route. No URL is ever posted or accepted.
- **Host list filters:** `YopassEvents::SHARE_LIST_FILTERS` (`ShareListFiltersEvent::getFormBuilder()`): fields a host adds form a GET filter form (`filters[...]`, no CSRF: read-only search) rendered in the UiKit filters region (Symfony form rendering, escaped). Its data reaches `ShareListQueryEvent::getFilters()`; the filter query is kept across pages (scalar leaves only) and the clear link goes back to the list page.
- `ShareLister::list()` takes the filter data; `ShareListQueryEvent` has `getFilters()`; `CsrfActionType` option `list_token`.

- **Security headers on every bundle route (KIT-70):** new `security_headers.enabled` (default **true**): `SecurityHeadersListener` sends `Cache-Control: no-store, private`, `Referrer-Policy: no-referrer`, `X-Robots-Tag: noindex, nofollow`, `X-Frame-Options: DENY` and CSP `frame-ancestors 'none'` (appended to the host policy when it has none, or sent alone) on the manage, create, created, preview, extend, revoke, delete, delete-all, reveal and consume routes.
- **Indexes for the retention purge:** `<table>_created_at_idx` and `<table>_expires_at_idx` on the shares table (ORM, named after the configured table) and on `createdAt` / `expiresAt` (MongoDB). Generate a migration (see UPGRADING).

### Changed

- **Preview dialog layout** (owner review): the status badge sits inline next to the title; the key / password input is full width in an input group with **Show content** (the dialog's only primary button) attached, plus one short help line (`yopass.preview.key_help` reworded in 7 locales); the revealed text is a monospace block with **Copy**; the public link is a full-width read-only input with a copy icon button (UiKit `copy` kind) that shows a toast (`yopass.link.copied`, 7 locales); **Extend** is its own section after a divider with "Current limits" as a muted line, the two selects in a 2-column grid that stacks on phones and a **secondary** "Apply extension" aligned to the end; "Close" on the right; the body scrolls inside the dialog with no horizontal scroll at 390 px. Layout comes from the new `css/yopass.css` (layout only, on UiKit tokens; UiKit has no input-group / field-grid slot yet), loaded by the manage page in `nowo_ui_styles`. The dialogs carry `data-nowo-yopass-dialog` (the 1.12 `class` attr of the create dialog was ignored by UiKit's attribute merge). Extend has no other form (row action → same dialog).
- **No purge on the list GET (PERF-YOPASS-PURGE-ON-GET):** the manage list no longer deletes the viewer's old shares while rendering. Retention runs on the create write path (the creator's old shares) and in `nowo:yopass:purge-old-shares` (schedule it).
- **One create action per screen (dialog mode):** the header **New share** action is shown only when the list has rows; an empty list carries it in the empty state alone.

[1.13.0]: https://github.com/nowo-tech/YopassBundle/releases/tag/v1.13.0

## [1.12.1] - 2026-11-04

### Fixed

- **500 on the manage page in dialog create mode with the `ux_icon` icon set.** The "New share" header and empty-state actions passed `icon: 'add'`, which is not a UiKit icon kind (`ux_icon` resolved it to the non-existent `bi:add`). They now use the action kind `create` (UiKit's canonical "add" icon). New regression test `UiKitIconKindsTest`: every icon / kind the bundle hands to UiKit (view builders and Twig literals) must be a canonical UiKit icon kind.

[1.12.1]: https://github.com/nowo-tech/YopassBundle/releases/tag/v1.12.1

## [1.12.0] - 2026-11-04

Create in a dialog (opt-in `web_ui.create_mode: dialog`, async JSON create, result and wipe in the dialog), per-row actions from `SHARE_ACCESS_CHECK`, revoke / extend events, host list columns, "Delete all" only with own shares. See [UPGRADING](UPGRADING.md#to-1120).

### Added

- **`web_ui.create_mode: page|dialog`** (default `page` = 1.11 behaviour). In `dialog` mode the manage page has a primary **New share** header action and the same action in the empty state (`yopass.create.open`, icon `add`, `data-testid` `yopass-create-open` / `yopass-create-open-empty`); they open `manage/_create_dialog.html.twig` (UiKit `<dialog>`, id `nowo-yopass-create-dialog`) instead of rendering the create card.
- **Async create (dialog mode).** The browser still encrypts first; then `nowo-yopass-create` `fetch`es the form (same CSRF token, `Accept: application/json`, `credentials` / `mode: same-origin`, `redirect: error`, `cache: no-store`) instead of `form.submit()`. `ShareManageController::create()` answers JSON when the request asks for it: `201 {id, public_path, created_url}` (`ShareCreatedEvent` dispatched as before, `no-store` + `no-referrer`), `422 {error: CREATE_FAILED | FILE_NOT_ENABLED}`, `403 {error: CROSS_SITE}` when `Sec-Fetch-Site` is present and not `same-origin` (the same fetch-metadata check refuses a non same-origin page-mode POST with a plain 403); never a flash. The response never echoes the ciphertext, a key or plaintext.
- **Result in the dialog.** One-click link (first when `sharing.default_embed_in_url`, only when `sharing.allow_embed_in_url`), short link, decryption key, copy buttons and the remember notice, built by the new shared module `yopass-share-links.ts` (also used by the created page). Custom-password mode omits the key field and shows `yopass.result.password_note`. The key / password stays in the dialog's memory and fields only: never `sessionStorage`, never the server.
- **Wipe on every close** (Done `yopass.create.done`, close button, Escape, backdrop, `nowo:overlay-close`): form reset, secret / password / hidden ciphertext emptied, result fields cleared and hidden, any pending `sessionStorage` key removed. After a create, closing dispatches the cancelable bubbling `nowo-yopass-create:created` event (`detail: {id}`) and reloads the page unless a listener prevented it. A close during encryption sends nothing; a close while the request is in flight aborts it (`AbortController`) and a request token makes any late response write nothing (pre-release audit ET-L1); the event then carries `detail.id = null`. The client accepts only a same-origin `public_path` without `.` / `..` segments, `%2e`, `%5c`, backslashes or control characters (ET-I2).
- **Per-row actions from `SHARE_ACCESS_CHECK`.** The manage list builds each row's View / Extend / Revoke / Delete through `ShareAccessGuard::canManage()` (`Preview`, `Extend`, `Revoke`, `Delete`), once per row and action, on top of the page-wide `security.roles.*` flags; revoke / delete CSRF forms are only built for the rows that get the action. The routes keep their own server-side checks.
- **`YopassEvents::SHARE_REVOKED`** (`ShareRevokedEvent`: share id, creator, revoked by, revoked at, payload kind; new `Service\ShareRevoker`) and **`YopassEvents::SHARE_EXTENDED`** (`ShareExtendedEvent`: share id, creator, extended by, old / new expiry, old / new max reads, payload kind; `ShareExtender::extend()` takes the acting user), dispatched after the flush. Metadata only; covered by the zero-knowledge test.
- **Host list columns:** `YopassEvents::SHARE_LIST_COLUMNS` (`ShareListColumnsEvent::addColumn(new Ui\ShareListColumn($key, $label, $valueProvider, $priority))`). Columns are appended after the built-in ones; cell values are plain text printed with Twig auto-escaping (`—` when empty).
- **`ShareListQueryEvent::setOwnTotal()`**: the "Delete all" header action is shown only when the viewer owns shares (a listener's figure, else the default query's total, else a `countByCreator($viewer)`).
- Translation keys `yopass.create.open`, `yopass.create.done`, `yopass.result.password_note` (7 locales).

### Changed

- **The type switch** (Text / File tabs) is rendered only when file shares are enabled.
- **Create form markup:** the form moved to `manage/_create_form.html.twig` (shared by the card and the dialog) and the `nowo-yopass-create` controller now sits on a wrapping `<div class="nowo-yopass-create__root">` instead of the `<form>`. Host overrides of `_create_panel.html.twig` that copied the 1.11 form markup keep working (the controller attributes on the form still work); see UPGRADING.
- `ShareCreatedLinksType` options `target_controller` / `id_prefix` (defaults unchanged) so the dialog reuses it.
- `ShareManageController` takes optional `ShareRevoker`, event dispatcher and `$createMode` arguments (autowired / configured; appended with defaults).

[1.12.0]: https://github.com/nowo-tech/YopassBundle/releases/tag/v1.12.0

## [1.11.0] - 2026-11-04

Host hooks for 1.11.0: CSP nonce on yopass.js, scoped `'wasm-unsafe-eval'` helper, share lifecycle events (metadata only), scoped / vetoable "delete all", paging on `ShareListQueryEvent`, no `ShareAccessLog` mapping when the access log is disabled, natural Spanish (and other locales) wording. See [UPGRADING](UPGRADING.md#to-1110).

### Added

- **CSP nonce on `yopass.js`.** The `<script type="module">` of the manage, "share created" and public reveal pages carries `nonce="…"` when the host sets the request attribute `csp_nonce` (the hook the UiKit layouts use), so `script-src 'nonce-…' 'strict-dynamic'` policies no longer block it. No nonce: the tag is rendered exactly as before.
- **`'wasm-unsafe-eval'` scoped to the libsodium pages.** Parameter `nowo_yopass.csp.wasm_routes` (route names of the three pages that load yopass.js: `routes.manage`, `routes.created`, `routes.public_show`) and opt-in `nowo_yopass.csp.wasm_unsafe_eval` (default `false`): `EventListener\WasmCspListener` appends `'wasm-unsafe-eval'` to the existing `Content-Security-Policy` / `-Report-Only` `script-src` (or a `script-src` derived from `default-src`) on those routes only. It never creates a policy, never touches other routes, keeps `'none'` policies and is a no-op when the keyword or `'unsafe-eval'` is already there. Documented in CONFIGURATION and SECURITY.
- **Share lifecycle events (zero-knowledge payloads).** `YopassEvents::SHARE_CREATED` (`ShareCreatedEvent`, from `ShareCreator`), `YopassEvents::SHARE_DELETED` (`ShareDeletedEvent`, manage delete) and `YopassEvents::SHARES_BULK_DELETED` (`ShareBulkDeletedEvent`, "delete all" and retention purges with `reason` `delete_all` / `retention`). Payloads are ids, creator, acting user, dates, read counters and payload kind only: never the ciphertext, a key, a password or decrypted content, and never the `SecureShare` entity. A test asserts this (`ShareLifecycleEventsZeroKnowledgeTest`).
- **Scoped / vetoable "delete all".** `YopassEvents::SHARE_DELETE_ALL` (`ShareDeleteAllEvent`) is dispatched before `removeAllByCreator()`: listeners may perform a tenant / team scoped removal themselves (`markHandled($count)`), narrow it to another user (`setSubject()`) or `veto()` it (nothing removed, error flash `yopass.error.delete_all_denied`). A `veto()` after `markHandled()` is ignored, logged as a warning, and the bulk-deleted event still fires. New service `Service\ShareDeleter`.
- **Paging on `ShareListQueryEvent`:** `getPage()`, `getPageSize()`, `getOffset()`, `isPaginated()` so an `overrideList()` listener can query one page only. The new constructor arguments are optional (`$pageSize = 0`, `$page = 1`).
- Translation key `yopass.error.delete_all_denied` (7 locales).

### Changed

- **`ShareAccessLog` is no longer mapped when the access log is off.** With `access_log.enabled: false` (or the MongoDB / custom non-relational backends, which force it off) the new `AccessLogMappingPass` excludes the entity from the Doctrine ORM attribute drivers, so schema tools no longer create an empty `<table_prefix>_share_access_logs` table. See [UPGRADING](UPGRADING.md#to-1110) for existing tables.
- **Translations.** Spanish no longer says "share(s)": "secreto(s)", "compartir un secreto", "Mis secretos compartidos", "enlace directo (un clic)", "contenido cifrado". The same untranslated words were replaced in German ("Freigabe(n)", "Direktlink"), Italian / Portuguese / Dutch ("segreto(i)", "segredo(s)", "geheim(en)", "link diretto", "ligação direta", "directe link") and French ("lien direct", "contenu chiffré").
- `ShareListQueryEvent` clamps the page to `MAX_PAGE` (1,000,000) and to the largest page whose offset fits in an integer: `?page=9223372036854775807` no longer ends in a `TypeError` / 500 (pre-existing).
- `ShareCreator`, `ShareRetentionPurger` and `ShareManageController` accept an optional event dispatcher / `ShareDeleter` (autowired; constructor arguments appended with defaults).

### Security

- **Creator-query subjects are type-checked (pre-release audit EL-L1).** The creator queries compare `creator = :subject` and Doctrine binds any managed entity by its id, so a tenant / team entity set as subject would select or delete the shares of the **user** with the same id. `ShareDeleter::deleteAll()` and `ShareLister::list()` now accept only the viewer or a `nowo_yopass.user_class` instance (`Support\CreatorSubjectGuard`); any other subject throws a `LogicException` before anything is queried or removed, unless the listener handled the result itself (`markHandled()` / `overrideList()`). The pre-existing `ShareListQueryEvent::setListSubject()` coercion is covered too (see UPGRADING). Regression test on a real SQLite ORM repository reproducing the audit PoC (tenant id 7 vs user id 7).
- **No secret material in logs or flashes** is now tested: create, delete and delete-all run with a capturing PSR logger, a redirected PHP `error_log` and the session flash bag, and none may contain the ciphertext placeholder; a source scan (`SecretMaterialSourceScanTest`) forbids `error_log` / `var_dump` / `print_r`-style dumps in `src/`, limits logger calls to reviewed files and restricts `getCiphertext()` to the entity / document, the Mongo repository mapping, `ShareRetriever` and the public reveal controller.
- UPGRADING warns that the `DROP TABLE` proposed for a disabled access log deletes the access history recorded while it was enabled, and shows the `schema_filter` to keep it.

[1.11.0]: https://github.com/nowo-tech/YopassBundle/releases/tag/v1.11.0

## [1.10.1] - 2026-10-30

Security: Bundle routes are opt-in again: controllers are no longer autoconfigured, so a host's routing.controllers import does not expose them (REQ-SF-004 rule 7). See [UPGRADING](UPGRADING.md#to-1101).

### Security

- **Yopass routes registered without the route loader (REQ-SF-004 rule 7):** on Symfony >= 7.3 `#[AsController]` and the `#[Route]` attributes autoconfigured `ShareManageController` and `PublicShareController` with the `routing.controller` tag, so a host whose `config/routes.yaml` has the default `controllers: { resource: routing.controllers }` got the default `/tools/yopass/...` routes and the anonymous `/share/{id}` reveal / consume endpoints even without importing the `nowo_yopass` loader, bypassing `nowo_yopass.routes`, `route_prefix` and `web_ui.enabled: false`. The controllers are registered explicitly (`autoconfigure: false`, `controller.service_arguments` + `container.service_subscriber`, no `#[AsController]`); the routes exist only where the host imports `type: nowo_yopass`. Regression test with a kernel that only loads `routing.controllers`.

[1.10.1]: https://github.com/nowo-tech/YopassBundle/releases/tag/v1.10.1

## [1.10.0] - 2026-10-30

Yopass: UiKit page contract (guest reveal page, confirm dialogs, no CDN), no-store/no-referrer on secret pages, preview wiped on close See [UPGRADING](UPGRADING.md#to-1100).

Yopass on the UiKit page contract (REQ-UI-003): list / show scaffolds fed by view models, public reveal page on the UiKit guest layout, canonical `web_ui.*` / `security.roles.*` keys with deprecated aliases. See [UPGRADING](UPGRADING.md#to-1110).

### Template contract

- **Manage page** `manage/index.html.twig` extends `@NowoUiKit/page/list.html.twig` (`View\ListPage` from `Ui\YopassPageFactory::managePage()`); data block `nowo_ui_list_row`; `nowo_ui_content` adds the create panel (`manage/_create_panel.html.twig`) and the preview dialog (`manage/_preview_dialog.html.twig`, UiKit `dialog` partial, native `<dialog>`). Header, back link, Delete all, pagination, empty state, row actions (View, Extend, Revoke, Delete) and confirm dialogs come from UiKit.
- **Share created page** `manage/created.html.twig` extends `@NowoUiKit/page/show.html.twig` (`View\ShowPage`); data block `nowo_ui_show_sections`.
- **Public reveal page** `public/reveal.html.twig` is a unique page on the UiKit guest layout (`nowo_ui_layout.guest` or `web_ui.public_layout_template`); it no longer prints its own `<html>` document nor loads Tabler from a CDN.
- **Removed:** `layout.html.twig` (default shell loading Tabler / Bootstrap / icon fonts from CDNs; the 1.x value of `web_ui.layout_template` maps to the UiKit layout) and `_action_icons.html.twig` (row actions are UiKit `Action`s with canonical kinds `view`, `restore`, `cancel`, `delete`). The 1.x Bootstrap `div.modal` preview and the `nowo-yopass-confirm` controller (`window.confirm()`) are gone (UiKit dialog / confirm contracts).
- No framework utility classes in bundle markup, form types or scripts: theme slots (`nowo_ui_class()`), `nowo-ui-*` and `nowo-yopass-*` hooks only; toggled elements use the `hidden` attribute instead of `d-none`. Form fields carry `nowo-ui-input` (FormKit profile `yopass` without framework classes); the host form theme styles them.
- New `docs/TEMPLATES.md` (pages → scaffolds, view models, data blocks, unique pages) and the shared contract test `tests/Integration/Contract/PageContractTest.php` (UiKit `PageContractTestCase`, strict missing-translation rule).

### Added

- `web_ui.path_prefix`, `web_ui.public_layout_template`, `web_ui.templates.{manage,created,public}` and `security.roles.{admin,create,list,revoke}` (REQ-UI-003 vocabulary).
- `Ui\YopassPages` (layouts, per-page templates, deprecated 1.x layout bridge `_legacy_layout.html.twig`) and `Ui\YopassPageFactory` (UiKit view models).
- Translation key `yopass.list.actions` (7 locales).
- Container compile error when the built-in role checker is used and every role list is empty (nobody could open the manage UI).

### Changed

- Requires `nowo-tech/ui-kit-bundle` `^2.15.4` (was `^1.4 || ^2.2`).
- `web_ui.layout_template` defaults to `null` (UiKit `nowo_ui_kit.layouts.admin`); `web_ui.css_framework` / `icon_set` default to `null` and, when set, are only copied to `nowo_ui_kit` (the CSS stack is inherited from UiKit).
- The FormKit profile `yopass` seeded by the bundle no longer adds Bootstrap classes (`form-control`, `form-select`, `mb-2`, …); it sets `nowo-ui-input` and `convention_requires_translation: true`.
- `ShareManageController` / `PublicShareController` take `Ui\YopassPageFactory` instead of the `$templates` array.

### Security

- **Reveal page on a host layout (REQ-SEC-004, delta re-audit 2026-10-30, Low).** The public reveal page now extends the host-overridable UiKit guest layout (`web_ui.public_layout_template`, else `nowo_ui_kit.layouts.guest`), so a third-party script loaded there (analytics, tag manager, session replay, chat widget) could read the `#decrypt_key=` fragment, the key / password input and the decrypted plaintext. USAGE, TEMPLATES, CONFIGURATION and SECURITY now state that the guest / public layout must not load third-party scripts (dedicated minimal layout + strict CSP).
- The public reveal page (`GET /share/{id}`) and the "share created" page send `Cache-Control: no-store, private` and `Referrer-Policy: no-referrer` (shared `PublicShareController::hardenSecretResponse()`).
- The manage preview dialog wipes the decrypted text, the key / password inputs, the public link and the decrypted file download link (blob URL revoked) on **every** close — close button, Escape and backdrop (native `close` event) — instead of only resetting its internal state, so no plaintext stays in the hidden DOM. `src/Resources/public/js/yopass.js` rebuilt.

### Deprecated

- `route_prefix` (use `web_ui.path_prefix`), `templates.layout` / `templates.{manage,created,public}` (use `web_ui.layout_template` / `web_ui.templates.<page>`), `security.{admin,create,list,revoke}_roles` (use `security.roles.<action>`), `web_ui.css_framework` / `web_ui.icon_set` (use `nowo_ui_kit`), the Twig globals `nowo_yopass_layout_template` / `nowo_yopass_css_framework` / `nowo_yopass_icon_set`, `layout_integrate_host.html.twig` and 1.x layouts without the UiKit canonical blocks (bridged). All removed in 2.0.

[1.10.0]: https://github.com/nowo-tech/YopassBundle/releases/tag/v1.10.0

## [1.9.0] - 2026-10-29

Yopass: decryption key kept in the URL fragment (never sent to the server), recipe APP_SECRET removed, password mode works (libsodium sumo) See [UPGRADING](UPGRADING.md#to-190).

Yopass: one-click links carry the key in the URL fragment and honour the embed options, no `APP_SECRET` in the Flex recipe, working password mode. See [UPGRADING](UPGRADING.md#to-1110).

### Security

- **REQ-SEC-004 M1 — the `sharing.allow_embed_in_url` / `sharing.default_embed_in_url` options had no effect up to 1.8.0.** The "share created" page always offered a one-click `/share/{id}?decrypt_key=…` link (and the manage preview embedded the stored key in its public link), so the key or password was sent to the server in the query string, where web-server / reverse-proxy access logs, the Symfony router log and APM tools could record it. Now:
  - One-click links put the key in the **URL fragment** (`/share/{id}#decrypt_key=…`), which browsers never send to the server.
  - The one-click link is rendered only when `sharing.allow_embed_in_url` is `true` (default `true`); otherwise the page shows the short link and the key separately. `sharing.default_embed_in_url: true` lists it first; with the default `false` it comes after the short link and the key. The manage preview embeds the stored key in its public link only when embedding is allowed.
  - New `ShareKeyQueryRedirectListener` (`kernel.request`, priority 64, before the router): a `GET|HEAD` of the public share page carrying `decrypt_key` / `key` / `password` in the query string is answered `303 See Other` to the same path with the key moved into the fragment (`Cache-Control: no-store`, `Referrer-Policy: no-referrer`). Old links keep working, the router never logs the key, and it no longer stays in the address bar or the history. The first request of such an old link still reaches the web server / proxy, which may have logged it.
- **REQ-SEC-004 M2 — the Flex recipes (1.0.0 and 1.1.0) appended `APP_SECRET=ChangeMeInProduction` to the host `.env`.** Flex appends the recipe block unconditionally, and Dotenv keeps the last definition, so this public value could override the host secret (`kernel.secret` signs fragment URIs, remember-me cookies, login links, `UriSigner` URLs). The `env` block is removed from both recipe manifests; the bundle needs no secret. Hosts that installed the recipe must remove the line and rotate `APP_SECRET` (see UPGRADING).

### Fixed

- **REQ-SEC-004 L1 — password mode did not work in the browser.** The shipped `yopass.js` was built with the standard `libsodium-wrappers`, which has no `crypto_pwhash` (Argon2id); creating a password-protected share failed (closed: nothing was posted) and password envelopes could not be decrypted. The bundle now depends on `libsodium-wrappers-sumo` `^0.8.4` (same API and version line) and `src/Resources/public/js/yopass.js` is rebuilt. Raw library errors on create are shown as `CREATE_FAILED` instead of the library message.
- **REQ-SEC-004 L2** — with `web_ui.enabled: false` the route loader registers only the public routes (`/share/{id}`, `/share/{id}/consume`). Before, the manage routes stayed routed while the CSRF / SecurityBundle compile checks were skipped.
- Manage preview: after extending a share, the re-rendered public link kept no key because `renderMetadata()` was called without the share id (`tsc` error).

### Tests

- Vitest: password-mode encrypt / decrypt round trips (text and file) against the real libsodium build, no mock; fragment link build / read / strip; created page and preview with embedding allowed / not allowed; reveal from a `#decrypt_key=` fragment.
- PHPUnit: `ShareKeyQueryRedirectListenerTest`, route loader with the Web UI disabled, `ShareCreatedLinksType` `allow_embed_in_url` option.

### CI

- TypeScript job runs `pnpm run typecheck` (`tsc --noEmit`) before Vitest; new `make typecheck` (part of `make release-check`).

[1.9.0]: https://github.com/nowo-tech/YopassBundle/releases/tag/v1.9.0

## [1.8.0] - 2026-10-29

Yopass: injected clock in share creation and public rate limiter, TS coverage over every source, Twig override docs See [UPGRADING](UPGRADING.md#to-180).

### Changed

- **REQ-DI-001** — `ShareCreator` computes the expiration date of new shares from an injectable `Psr\Clock\ClockInterface` (new optional third constructor argument; autowired to the framework `clock`), and `PublicEndpointRateLimiter` uses the clock instead of `time()` for its fixed window (new optional fifth argument, wired to `Psr\Clock\ClockInterface` when the service exists). `ShareCreateData::resolveExpiresAt()` accepts an optional `$now` reference time. Without a clock service both fall back to the system clock, so behaviour is unchanged. See [UPGRADING](UPGRADING.md#to-1110).

### Documentation

- **REQ-TWIG-001** — USAGE “Twig overrides”: loader order, upgrade-safe customisation table, freeze rule, override procedure, full `<subpath>` table and recovery after a freeze.
- **REQ-SEC-002** — SECURITY release checklist (12.4.1) now covers every item (SECURITY.md, `.env` ignore, secrets, config/recipe, input/output, dependencies, logs, cryptography, permissions/exposure, limits/DoS, AI audit).
- **REQ-DI-001** — USAGE “Clock” section lists the clock-aware services and the documented entity exception.
- **REQ-CS-001** — PHPDoc description on every public class and public method in `src/`.
- **REQ-TEST-007** — README “Tests and Coverage” shows the measured PHP and TypeScript percentages.
- DEMO-FRANKENPHP: “Database (MySQL)” section and corrected demo command list.

### Tests

- **REQ-TEST-003** — Vitest coverage now measures every TypeScript source under `src/Resources/assets/src/` (previously only `yopass-crypto.ts`) and fails below 90% lines / statements / functions / branches. New happy-dom tests for the Stimulus controllers and helpers (`happy-dom` dev dependency).
- Clock-driven tests for `ShareCreator`, `ShareCreateData` and `PublicEndpointRateLimiter`.

### Demo

- **REQ-DEMO-006 / REQ-DEMO-011** — removed the unused Flex PostgreSQL `database` service, its volume and the tracked `compose.override.yaml` (published port 5432); MySQL is the only demo database.
- **REQ-MAKE-003** — demo Makefile adds `restart`, `setup`, `test-coverage` and `verify` (HTTP 200 on `/tools/yopass`).

[1.8.0]: https://github.com/nowo-tech/YopassBundle/releases/tag/v1.8.0

## [1.7.0] - 2026-10-28

Security: the admin UI refuses to compile without form CSRF protection (CsrfProtectionPass, fail closed). See [UPGRADING](UPGRADING.md#to-170).

### Security

- CSRF fails closed: new `CsrfProtectionPass` makes the container refuse to compile when the manage Web UI (`web_ui.enabled: true`) is on and form CSRF protection is unavailable (`security.csrf.token_manager` or `form.type_extension.csrf` missing, or `framework.form.csrf_protection: false`). Before, share revoke / delete / delete all (`CsrfActionType` declares its own CSRF options, checked by `isCsrfActionValid()`) and the create form accepted tokenless cross-site POSTs in that configuration. `symfony/security-csrf` is now a hard requirement. See [UPGRADING](UPGRADING.md#to-1110) and [SECURITY](SECURITY.md#threats-and-mitigations).

[1.7.0]: https://github.com/nowo-tech/YopassBundle/releases/tag/v1.7.0

## [1.6.0] - 2026-10-26

Forms in the bundle views are Symfony Form Types rendered with form_start / child loop / form_end, no raw form controls (REQ-TWIG-005). See [UPGRADING](UPGRADING.md#to-160).

### Changed

- Bundle views render every control through Symfony Form Types (REQ-TWIG-005): the revoke / delete / delete-all actions use `CsrfActionType` (same flat `_token` and token ids; the controller validates them through the Form instead of `isCsrfTokenValid()`), the browser-only secret / file / encryption mode / custom password controls are unmapped children of `ShareCreateType` (fixed ids and Stimulus targets, empty `name`, so the posted payload is unchanged), and the preview / extend modal, the created page and the public reveal page use `SharePreviewType`, `ShareCreatedLinksType` and `ShareRevealType`. `ShareCreateType` gains the `allow_custom_password` and `default_encryption` options. Template overrides must render the new form variables (see UPGRADING).

### Added

- `make check-no-raw-html-form` (REQ-TWIG-005) fails on raw `<form>` / `<input>` / `<textarea>` / `<select>` in bundle and demo Twig; it runs in `release-check`.

[1.6.0]: https://github.com/nowo-tech/YopassBundle/releases/tag/v1.6.0

## [1.5.5] - 2026-10-25

Reproducible JS bundle: the build stamp is a hash of the sources instead of the build time. See [UPGRADING](UPGRADING.md#to-155).

### Changed

- **Assets:** reproducible bundle build. `__YOPASS_BUILD_TIME__` now holds a build id (a hash of the TypeScript/CSS sources and `pnpm-lock.yaml`) instead of the build time, so rebuilding unchanged sources (`make assets`, `make release-check`) no longer rewrites the committed JS; the console line reads `script loaded, build: <id>`.
- Developer tooling: `make release-check` runs the full REQ-MAKE-002 chain in order (`ensure-up` first, then `check-no-cursor-coauthor`, `check-open-prs`, `check-twig-extra`, `composer-sync`, `cs-fix`, `cs-check`, `rector-dry`, `phpstan`, `igor`, `validate-translations`, `coverage-check`, demo release-check, `test-ts`). `check-no-raw-html-form` (REQ-TWIG-005) is wired once the remaining raw form markup is migrated.

[1.5.5]: https://github.com/nowo-tech/YopassBundle/releases/tag/v1.5.5

## [1.5.4] - 2026-10-24

Bundle views render form bodies through the child loop (REQ-TWIG-003). See [UPGRADING](UPGRADING.md#to-154).

### Changed

- Views: `manage/index.html.twig` keeps the Stimulus-targeted hidden `ciphertext` / `payloadKind` widgets (rule 3)
  and renders the remaining create-form children (expiry, max reads, CSRF token) through the child loop
  (`{% for child in form %}` + `not child.rendered` + `form_row(child)`), closing with `form_end(create_form)`, per
  REQ-TWIG-003. The `mb-3` row and `form-label` label classes of `expiresIn` / `maxReads` moved into
  `ShareCreateType` (`row_attr` / `label_attr`).

[1.5.4]: https://github.com/nowo-tech/YopassBundle/releases/tag/v1.5.4

## [1.5.3] - 2026-10-20

Dependency refresh (bundle and demos), php-cs-fixer ParallelConfig(2). See [UPGRADING](UPGRADING.md#to-153).

### Changed

- Dependencies refreshed (Composer and pnpm/npm lock files of the bundle and its demos, campaign 2026-10-19); shipped assets rebuilt.
- `.php-cs-fixer.dist.php`: `new ParallelConfig(2)` (REQ-CS-001).
- Documentation: wave-1 REQ compliance — README standard badges (PHP 8.2+, Symfony 7.4 | 8.0 | 8.1+, stars image, Coverage) and documentation list order, CONTRIBUTING Cursor Agent settings, canonical bug-report template, demo `.env.test` comment, SPEC-DRIVEN-DEVELOPMENT functional scope / non-goals / see also, doc TOCs, Spec Kit inventory refresh (77/77).

[1.5.3]: https://github.com/nowo-tech/YopassBundle/releases/tag/v1.5.3

## [1.5.2] - 2026-10-18

Allows nowo-tech/ui-kit-bundle 2.x (^1.4 || ^2.2) so hosts can move to UiKit 2.2. See [UPGRADING](UPGRADING.md#to-152).

### Changed

- Allows nowo-tech/ui-kit-bundle 2.x (`^1.4 || ^2.2`); the dev lock and the demo lock use 2.2.0. Templates are unchanged (compatibility release).

[1.5.2]: https://github.com/nowo-tech/YopassBundle/releases/tag/v1.5.2

## [1.5.1] - 2026-10-13

### Changed

- **Dev:** Vitest 4 (`vitest` / `@vitest/coverage-v8` `^4.1.11`).
- Docs: `docs/SECURITY.md` threat model lists the `payloadKind` validation added in 1.5.0.

[1.5.1]: https://github.com/nowo-tech/YopassBundle/releases/tag/v1.5.1

## [1.5.0] - 2026-10-13

### Fixed

- Share links on the "created" page and in the manage preview (`public_path` / `publicPath`) are now generated by the router from `routes.public_show.name`, so `route_prefix`, extra route placeholders (e.g. `{_locale}`) and an app base path are honoured instead of copying the raw configured path.

### Security

- `ShareCreateType` validates the hidden `payloadKind` field with `Choice(['text', 'file'])`; any other value is rejected (`yopass.error.create`) instead of being stored.

### Changed

- CI: dropped the Symfony 7.0 matrix cell (and the 7.0 coverage install), which could not resolve against the `^7.4 || ^8.0` constraints; coverage now runs on Symfony 7.4.

[1.5.0]: https://github.com/nowo-tech/YopassBundle/releases/tag/v1.5.0

## [1.4.9] - 2026-10-13

### Changed

- Development: `composer.json` pins `config.platform.php` to 8.2.0 so the committed lock stays installable on the minimum PHP; CI overrides the platform per matrix cell.
- Repository: `.twig-cs-fixer.cache` is now git-ignored.

### Dependencies

- `vite` 8.3.2 → 8.3.4 (frontend tooling; #66).
- `doctrine/orm` 3.7.4 → 3.7.5 (development lock; #67).
- `nowo-tech/form-kit-bundle` 2.6.1 → 2.7.1 (development lock; #68).
- `nowo-tech/ui-kit-bundle` 1.9.2 → 1.11.0 (development lock; #69).

[1.4.9]: https://github.com/nowo-tech/YopassBundle/releases/tag/v1.4.9

## [1.4.8] - 2026-10-09

### Security

- **Public share rate limiting actually enabled:** `YopassExtension` checked `has('cache.app')` / `has('logger')` inside `load()`, where the isolated extension container never sees framework services, so `PublicEndpointRateLimiter` always received a `null` cache pool (rate limiting on `/share/*` silently skipped) and a user warning fired on every container compile. The limiter now gets `cache.app` and `logger` as optional references resolved on the merged container; the "cache.app missing" warning moved to the new `PublicRateLimitCachePass`.

### Changed

- PHPStan: use the published `ruleset-worker.neon` only (drop the local no-kernel-reset ignores).
- Dependencies (Dependabot + lock refresh): `doctrine/orm` 3.7.4, FormKitBundle 2.6.1, UiKitBundle 1.9.2; dev Vite 8.3.2, PHPStan 2.3.1 (+ phpunit/symfony extensions 2.1), PHPUnit 10.5.66, PHP-CS-Fixer 3.95.27, Rector 2.7.0, `igor-php/igor-php` 0.10.1, `nowo-tech/phpstan-frankenphp` 1.2.3, `mongodb/mongodb` 2.5.0.
- Demo (Symfony 8): `doctrine/orm` 3.7.4, `doctrine/dbal` 4.5.0, FormKitBundle 2.6.1, UiKitBundle 1.9.2, Twig 3.30.0, HotReloadBundle 1.5.5, TwigInspectorBundle 1.1.7; regenerated `config/reference.php`.

[1.4.8]: https://github.com/nowo-tech/YopassBundle/releases/tag/v1.4.8

## [1.4.7] - 2026-09-27

### Added

- **REQ-CS-008:** `igor-php/igor-php` (require-dev only), root `igor.json`, Composer/`Makefile` `igor` target, and `release-check` wiring for FrankenPHP worker-state audit.

### Changed

- **Worker safety (Igor):** justified `// @igor-ignore` annotations and/or `ResetInterface` / request-scoped fixes so `make igor` passes on package `src/`.

[1.4.7]: https://github.com/nowo-tech/YopassBundle/releases/tag/v1.4.7

## [1.4.6] - 2026-09-25

### Fixed

- **FrankenPHP worker (`FRANKENPHP_RESET_KERNEL` unset/false):** ORM repositories resolve the EntityManager from `ManagerRegistry` per call and reset it when a previous flush closed it, so one failed write no longer breaks later requests in the same worker (W-01).
- **FrankenPHP worker:** MongoDB share repository likewise resolves/reopens the DocumentManager via `doctrine_mongodb` registry when closed.
- **FrankenPHP worker:** `ShareRepositoryInterface::find()` always reads from the database (`Query::HINT_REFRESH` for ORM, `DocumentManager::refresh()` for MongoDB), so a share revoked, extended, consumed or deleted by another worker is never served from a stale identity map (W-01).
- **Doctrine ORM:** `DoctrineOrmShareRepository::consumeReadIfAvailable()` no longer calls `EntityManager::clear()` (which detached host application entities); the consumed share is re-read with a refresh instead (W-03).

### Added

- **`docs/FRANKENPHP-WORKER-AUDIT.md`** — full worker audit for kernel reuse without reset (scenario B / `FRANKENPHP_RESET_KERNEL` unset/false).
- **PHPStan** — enable `ruleset-worker-no-kernel-reset.neon` (missing `ResetInterface` detection for shared mutable services).

## [1.4.5] - 2026-08-24

### Changed

- **Demos:** MySQL env policy in FrankenPHP stack (REQ-DEMO-011).
- **QA:** add `phpstan-frankenphp` extension (REQ-CS-005).
- **Docs:** PHP-FIG PSR evaluation (REQ-CS-007).

### Notes

- **No API or configuration changes** for integrators unless noted above.

[1.4.5]: https://github.com/nowo-tech/YopassBundle/releases/tag/v1.4.5

## [1.4.4] - 2026-08-20

### Security

- **Flex recipe:** ship `security_nowo_yopass.yaml` (`/share` public, `/tools/yopass` `ROLE_ADMIN`); `when@prod` keeps `default_embed_in_url: false`. REQ-SEC-004 **Pass (good)**. Prefer **`^1.4.4`**.

## [1.4.3] - 2026-08-19

### Changed

- Code style only (PHP CS Fixer). **No application upgrade steps.**

[1.4.3]: https://github.com/nowo-tech/YopassBundle/releases/tag/v1.4.3

## [1.4.2] - 2026-08-18

### Changed

- **Demos:** pin `nowo-tech/hot-reload-bundle` to `^1.4` with FrankenPHP Mercure/`hot_reload` (`dev`/`test` only).

[1.4.2]: https://github.com/nowo-tech/YopassBundle/releases/tag/v1.4.2

## [1.4.1] - 2026-08-07

### Fixed

- **CI / FormKit:** `ControllerContainerBuilder` injects `FormOptionsMerger` via `FormKitTestSupport::withMerger()` for `ShareCreateType` (fixes uninitialized `$formOptionsMerger` in controller unit tests).
- **PHPStan:** simplify `prependUiKitDefaults` (remove always-true `is_array` / empty-defaults guards).

### Tests

- Cover FormKit / UiKit prepend seed and host-override paths in `YopassExtensionTest`.

[1.4.1]: https://github.com/nowo-tech/YopassBundle/releases/tag/v1.4.1

## [1.4.0] - 2026-08-04

### Changed

- **FormKitBundle:** depend on [`nowo-tech/form-kit-bundle`](https://github.com/nowo-tech/FormKitBundle) ^2.0. Admin form types use `FormOptionsTrait` + profile `yopass` (`#[FormKitConfig]`). Extension prepends that profile when missing; form types are tagged `form.type` so `FormOptionsMerger` is injected.

### Added
- **REQ-TWIG-004:** require `twig/extra-bundle` + `twig/string-extra`; `make check-twig-extra` in `release-check`; demos register `TwigExtraBundle`.
- **Twig-CS-Fixer:** `vincentlanglet/twig-cs-fixer`, `.twig-cs-fixer.php`, `composer twig:lint` / `twig:fix`.

### Changed

- **REQ-UI-001-kit:** Manage/public Twig imports `@NowoUiKitBundle/macros/ui.html.twig`; removed `_ui_macros.html.twig`. Domain icons live in `_action_icons.html.twig`. Requires `nowo-tech/ui-kit-bundle` `^1.4`. Extension seeds `nowo_ui_kit` from `web_ui` when the host has not configured UiKit.

[1.4.0]: https://github.com/nowo-tech/YopassBundle/releases/tag/v1.4.0

## [1.3.2] - 2026-07-29

### Added

- **REQ-SEC-002** — 12.4.1 release checklist row for REQ-SEC-004 Pass (conditional).
- **REQ-DOCS-018** — GitHub About homepage Packagist + topic `frankenphp`; composer `homepage` / keywords (`php`, `frankenphp`).

### Changed

- **REQ-CS-006** — removed the PHPStan baseline, set `ignoreErrors: []`, and fixed the remaining level-8 findings in controllers, DI, Doctrine metadata remapping, form typing, and the Mongo repository count path.
- **Coverage gate** — `make coverage-check` is now wired into `release-check` and enforces a 99% PHP statements threshold through `scripts/check-coverage.php`; README coverage wording/badge were aligned. The optional MongoDB ODM repository is excluded from the PHPUnit source gate because final ODM query internals are impractical to isolate with the current unit-only test setup.
- **Tests** — expanded unit coverage for Doctrine ORM repositories, access-log repositories, route loading, compiler passes, events, form pre-submit handling, retention purging, metadata listeners, and share retrieve/extend flows.

## [1.3.1] - 2026-07-27

### Added

- **REQ-DI-001** — `Psr\Clock\ClockInterface` (via `symfony/clock`) on share retrieve/extend/purge services and Doctrine share repositories; optional constructor arg defaults to `Symfony\Component\Clock\Clock` for manual wiring in tests.
- **REQ-REL-003 / REQ-MAKE-002** — `make check-open-prs` (`.scripts/check-open-prs.sh`) wired into `release-check`.
- **REQ-SF-005** — `SYMFONY_DEPRECATIONS_HELPER=max[direct]=0` in `phpunit.xml.dist`.
- **REQ-DOCS-018** — GitHub About: plain-text description, website, and topics (`php`, `symfony`, `symfony-bundle`, …).

### Changed

- **REQ-SEC-004** — security docs reflect public rate limits and observability posture for re-audit (see [SECURITY.md](SECURITY.md)).

## [1.3.0] - 2026-07-27

### Added

- **`web_ui` configuration (REQ-UI-001)** — `layout_template`, `css_framework`, `icon_set`, Twig globals via `YopassTwigExtension` (`nowo_yopass_layout_template`, `nowo_yopass_css_framework`, `nowo_yopass_icon_set`), `_ui_macros.html.twig`, and `layout_integrate_host.html.twig` bridge example.
- **`security.allow_unauthenticated` (REQ-UI-002)** — compile-time SecurityBundle guard for the manage UI (`ManageWebUiSecurityPass`).
- **REQ-CS-005** — `nowo-tech/phpstan-frankenphp` (require-dev) with classic + worker rulesets; FrankenPHP Friendly banner in README (REQ-DOCS-017).
- **REQ-MAKE-007** — `make down-dev` (non-destructive alias of `down`).
- **REQ-MAKE-008** — demo `update-deps` / `update-deps-all` targets aligned with shared monorepo scripts.
- **REQ-TEST-005** — `make test-with-db` / `test-coverage-with-db` aliases.
- **REQ-TEST-011** — `make -C demo demo-smoke` alias for the demo HTTP 200 healthcheck.
- **REQ-OBS-001** — structured rate-limit warnings via `LoggerInterface` (hashed client IP; never secrets/ciphertext).
- **REQ-SF-004** — `#[AsController]` / `#[Route]` on manage and public controllers; `YopassRouteLoader` imports those attributes and applies configurable path/name overrides (compatible with Symfony Routing 7.4 getters and 8.1 public properties; FrankenPHP-worker safe).
- **Stimulus `nowo-yopass-confirm`** — confirm destructive manage actions without inline `onclick` (REQ-UX-001).
- **Demo FrankenPHP boot** — entrypoint waits for Composer `vendor/` before starting worker mode so `make up` can install deps after `compose up`.

### Changed

- **Security defaults (REQ-UI-002)** — `security.access_roles`, `create_roles`, `list_roles`, and `revoke_roles` default to `[ROLE_ADMIN]` instead of `[ROLE_USER]`. Override in config and align `security.access_control` in your app. See [UPGRADING.md](UPGRADING.md).
- **Manage Twig layout** — pages extend `nowo_yopass_layout_template`; `stylesheets` / `javascripts` blocks with `{{ parent() }}` for host asset stacking; `templates.layout` is a BC alias for `web_ui.layout_template`.
- **REQ-UI-001** — manage/public templates route buttons and action icons through `_ui_macros.html.twig` (`btn`, `btn_icon`, `action_icon`).
- **REQ-DEMO-010** — Symfony 8 demo FrankenPHP image bumped to PHP **8.5**.
- **REQ-UX-001** — Stimulus create controller decodes HTML entities without `innerHTML`.
- **REQ-TEST-010** — PHPUnit `#[DataProvider]` replaces docblock `@dataProvider`.

## [1.2.8] - 2026-07-22

### Changed

- **Code style** — apply PHP-CS-Fixer `fully_qualified_strict_types` (`import_symbols`) across bundle sources and tests.
- **Dependencies** — `doctrine/dbal` 4.4.4, `doctrine/doctrine-bundle` 2.18.4 (`composer.lock`); demo lock bumps (`doctrine-bundle` 3.3.0, `nowo-tech/twig-inspector-bundle` 1.0.37).

## [1.2.7] - 2026-07-22

### Added

- **Demo `FRANKENPHP_MODE`** — switch FrankenPHP `classic` vs `worker` via `.env` / Compose (default `worker`); documented in [`DEMO-FRANKENPHP.md`](DEMO-FRANKENPHP.md).
- **`docs/GITHUB_CI.md`** — expanded REQ-GIT-001 operator manual (adoption checklist, pitfalls, multi-bundle tools, acceptance criteria).

### Changed

- **REQ-GIT-001 scripts** — `check-no-cursor-coauthor` uses `--no-replace-objects`; strip script requires a clean working tree before rewrite.
- **CI** — `actions/setup-node` 6 → 7.
- **Frontend** — Vite 8.1.4 → 8.1.5.
- **PHP-CS-Fixer** — `fully_qualified_strict_types` with `import_symbols: true`.

### Fixed

- **Demo** — `reference.php` / path lock sync for local path repository.

## [1.2.6] - 2026-07-16

### Added

- **`docs/GITHUB_CI.md`** — GitHub Actions CI requirements for REQ-GIT-001 (verify, rewrite history, job example).
- **`make strip-cursor-coauthor-from-history`** — local history rewrite via `.scripts/strip-cursor-coauthor-from-history.sh` when trailers were already pushed.

### Changed

- **`check-no-cursor-coauthor`** — clearer errors (bundle-local `.git` guard, offending commit list).
- **CONTRIBUTING / README** — link to GITHUB_CI and history-rewrite guidance.
- **Dev dependencies** — `friendsofphp/php-cs-fixer` 3.95.15 (`composer.lock` only).

### Fixed

- **Demo** — `demo/symfony8/config/reference.php` sync (strict types / CS Fixer).

## [1.2.5] - 2026-07-15

### Added

- **REQ-GIT-001 hardening** — `make setup-hooks` (installs `commit-msg` hook; runs on `make up`); CI job `git-hygiene` on every push/PR; post-commit audit documented in CONTRIBUTING and RELEASE.

### Changed

- **Git hooks / audit** — `commit-msg` and `check-no-cursor-coauthor` also strip/detect same-line Cursor co-author trailers.
- **Dev dependencies** — `friendsofphp/php-cs-fixer` 3.95.14, `rector/rector` 2.5.7 (`composer.lock` only).

## [1.2.4] - 2026-07-15

### Added

- **Code of Conduct** — Contributor Covenant (`CODE_OF_CONDUCT.md`); linked from README and CONTRIBUTING.
- **Git hygiene** — `commit-msg` hook and `check-no-cursor-coauthor` script to block Cursor agent `Co-authored-by` trailers; integrated into `make release-check`. Cursor rule `.cursor/rules/01-git-commits.mdc`.

### Changed

- **Frontend dev dependencies** — TypeScript 7.0.2, Vite 8.1.4 (`package.json` / lockfile).
- **Code style** — PHP CS Fixer pass on bundle sources.

## [1.2.3] - 2026-07-13

### Changed

- **CI** — bump `actions/setup-node` from 4 to 6.
- **Dev dependencies** — `doctrine/mongodb-odm` 2.16.3, `friendsofphp/php-cs-fixer` 3.95.13, `rector/rector` 2.5.6 (`composer.lock` only; no runtime bundle changes).

### Fixed

- **`.gitignore`** — ignore machine-specific `.cursor/sandbox.json`.

## [1.2.2] - 2026-07-08

### Added

- **GitHub Spec Kit** — baseline under `specs/001-baseline/` (100% `src/` inventory), `.specify/` scaffolding, Cursor Agent skills (`.cursor/skills/speckit-*`), and operator manual [`docs/SPEC-KIT.md`](SPEC-KIT.md).
- **Spec-driven development** — expanded [`docs/SPEC-DRIVEN-DEVELOPMENT.md`](SPEC-DRIVEN-DEVELOPMENT.md) with contributor workflow and Spec Kit cross-links.

### Changed

- **README** — link to Spec Kit documentation.

## [1.2.1] - 2026-07-07

### Fixed

- **`PublicEndpointRateLimiter`** — exclude from autowire scan so Symfony apps build the container correctly (explicit wiring via `YopassExtension`).
- **Demo local repository** — `LocalOffloadingShareRepository` implements `consumeReadIfAvailable()` (delegate + hydrate file references).
- **S3 scaffold** — generated `S3OffloadingShareRepository` includes `consumeReadIfAvailable()`.

## [1.2.0] - 2026-07-05

### Added

- **Public rate limiting** — `PublicEndpointRateLimiter` on anonymous `/share/*` show and consume (config: `public_rate_limit`; requires `cache.app`).
- **Atomic consume** — `ShareRepositoryInterface::consumeReadIfAvailable()` prevents concurrent read over-consumption (ORM DQL update + MongoDB find-and-update).
- **Translations** — German, French, Italian, Dutch, and Portuguese (`NowoYopassBundle` domain).
- **Tests** — `PublicEndpointRateLimiterTest`, `ShareRetrieverTest`, `ShareConsumeFlowIntegrationTest`; fixed `PublicShareControllerTest` for rate limiter.
- **CI** — PHPStan, Vitest, and `composer audit` jobs.
- **Flex recipe `1.1.0`** — full route set and security post-install notes.

### Fixed

- **`ShareExtendException`** — expose `errorCode` property used by the extend JSON endpoint.
- **SECURITY.md** — document `?decrypt_key=` query-string risks vs short links and URL fragments; public rate limiting and atomic consume.
- **CONTRIBUTING.md** — align quality-check commands with Makefile/composer scripts.
- **Reveal template** — `crossorigin` and `referrerpolicy` on Tabler CDN stylesheet.

### Changed

- **Code style** — Rector constructor promotion across bundle sources; PHPStan baseline for remaining level-8 findings.

## [1.1.0] - 2026-07-04

### Added

- **Share events** — `ShareListQueryEvent`, `ShareListResultEvent`, and `ShareAccessCheckEvent` to customize manage list queries and per-share access without built-in teams/ACL.
- **`ShareLister`** and **`ShareAccessGuard`** services wired into `ShareManageController` (creator remains the default list subject and access grant).
- **`ShareAccessAction`** enum (`View`, `Preview`, `Extend`, `Revoke`, `Delete`) for per-route access checks.
- **Examples** — `examples/access-control/` (teams, individual grants, role-based access) and [docs/examples/AccessControl.md](examples/AccessControl.md).

### Fixed

- **`composer.lock`** — sync content-hash with `composer.json` (`composer validate --strict` in CI).
- **Local dev** — `COMPOSER_IGNORE_PLATFORM_REQ=ext-mongodb` in `docker-compose.yml` (MongoDB is require-dev only).

## [1.0.1] - 2026-07-04

### Fixed

- **CI** — Symfony 8 matrix jobs use `doctrine/doctrine-bundle ^3.0` (2.x does not support Symfony 8).
- **CI** — ignore optional `ext-mongodb` platform requirement for dev dependencies in GitHub Actions.

### Changed

- **`composer.json`** — declare `symfony/form` and `symfony/validator` for Symfony 8 (`^7.4 || ^8.0`).
- **GitHub Actions** — bump `actions/checkout`, `actions/cache`, and `codecov-action` (Dependabot).

## [1.0.0] - 2026-07-04

First stable release of **Yopass Bundle**.

### Added

- **E2E encrypted sharing** — browser-side libsodium secretbox; server stores ciphertext only.
- **Manage UI** — authenticated list, create (Symfony form POST + redirect), preview, extend, revoke, delete, and delete-all.
- **Public routes** — anonymous reveal page and consume endpoint (JSON ciphertext).
- **Link formats**
  - Short link: `/share/{id}` (recipient pastes decryption key in the UI).
  - One-click link: `/share/{id}?decrypt_key=…` (auto-reveal on load).
  - Legacy support when reading: `#fragment`, `?key=`, and `?password=`.
- **Share options** — configurable expiration ids, max-read limits, and list pagination (`shares.list_page_size`).
- **Retention** — automatic purge of shares older than `shares.retention.max_age` (UI + `nowo:yopass:purge-old-shares` command).
- **Access log** — optional audit trail of public link opens (Doctrine ORM).
- **File shares** — optional `ShareFileHandlerInterface` (text-only when not configured).
- **Encryption modes** — auto-generated key or custom password (`sharing` config).
- **Configuration** — `user_class`, `table_prefix`, routes, templates, firewall hints, and pluggable `YopassAccessCheckerInterface`.
- **Persistence** — Doctrine ORM (PostgreSQL, MySQL, MariaDB, SQLite, SQL Server, Oracle), MongoDB ODM, or custom repository.
- **TypeScript / Stimulus** — Vite + pnpm bundle (`yopass.js`, asset package `nowo_yopass`).
- **Translations** — `NowoYopassBundle` domain (EN/ES).
- **Demo** — Symfony 8.1 + FrankenPHP + MySQL (`demo/symfony8/`).
- **Tooling** — PHPUnit (100% PHP line coverage target), Vitest (crypto), PHP-CS-Fixer, Rector, PHPStan, GitHub Actions CI, Symfony Flex recipe.

### Requirements

- PHP >= 8.2, < 8.6 with `ext-sodium`
- Symfony ^7.4 || ^8.0
- Doctrine ORM ^2.15 || ^3.0 (or MongoDB ODM / custom repository)

[Unreleased]: https://github.com/nowo-tech/YopassBundle/compare/v2.5.4...HEAD
[1.3.0]: https://github.com/nowo-tech/YopassBundle/compare/v1.2.8...v1.3.0
[1.2.8]: https://github.com/nowo-tech/YopassBundle/compare/v1.2.7...v1.2.8
[1.2.7]: https://github.com/nowo-tech/YopassBundle/compare/v1.2.6...v1.2.7
[1.2.6]: https://github.com/nowo-tech/YopassBundle/compare/v1.2.5...v1.2.6
[1.2.5]: https://github.com/nowo-tech/YopassBundle/compare/v1.2.4...v1.2.5
[1.2.4]: https://github.com/nowo-tech/YopassBundle/compare/v1.2.3...v1.2.4
[1.2.3]: https://github.com/nowo-tech/YopassBundle/compare/v1.2.2...v1.2.3
[1.2.2]: https://github.com/nowo-tech/YopassBundle/compare/v1.2.1...v1.2.2
[1.2.1]: https://github.com/nowo-tech/YopassBundle/compare/v1.2.0...v1.2.1
[1.2.0]: https://github.com/nowo-tech/YopassBundle/compare/v1.1.0...v1.2.0
[1.1.0]: https://github.com/nowo-tech/YopassBundle/compare/v1.0.1...v1.1.0
[1.0.1]: https://github.com/nowo-tech/YopassBundle/compare/v1.0.0...v1.0.1
[1.0.0]: https://github.com/nowo-tech/YopassBundle/releases/tag/v1.0.0
