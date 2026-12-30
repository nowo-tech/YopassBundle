# Upgrading

## Table of contents

- [Unreleased](#unreleased)
- [To 2.5.4](#to-254)
- [To 2.5.3](#to-253)
- [To 2.5.2](#to-252)
- [To 2.5.1](#to-251)
- [To 2.5.0](#to-250)
- [To 2.4.2](#to-242)
- [To 2.4.1](#to-241)
- [To 2.4.0](#to-240)
- [To 2.3.0](#to-230)
  - [Runtime settings (REQ-RUNTIME-004, 2.3.0)](#runtime-settings-req-runtime-004-230)
- [To 2.2.2](#to-222)
- [To 2.2.1](#to-221)
- [To 2.2.0](#to-220)
- [To 2.1.1](#to-211)
- [To 2.1.0](#to-210)
  - [Id-based ports (DDD hosts)](#id-based-ports-ddd-hosts)
  - [Events after your commit](#events-after-your-commit)
  - [Deprecated event accessors](#deprecated-event-accessors)
- [To 2.0.1](#to-201)
- [To 2.0.0](#to-200)
  - [Before you upgrade](#before-you-upgrade)
  - [What the 2.0 defaults change](#what-the-20-defaults-change)
  - [Removed](#removed)
  - [Composer](#composer)
  - [Private manager only](#private-manager-only)
  - [1.x support](#1x-support)
- [To 1.22.0](#to-1220)
  - [MongoDB: the bundle's own document manager (opt-in)](#mongodb-the-bundles-own-document-manager-opt-in)
  - [ORM host mode: the host-flush probe](#orm-host-mode-the-host-flush-probe)
  - [`YopassAccessCheckerInterface` alias](#yopassaccesscheckerinterface-alias)
  - [Preparing for 2.0](#preparing-for-20)
- [To 1.21.1](#to-1211)
- [To 1.21.0](#to-1210)
- [To 1.20.5](#to-1205)
- [To 1.20.4](#to-1204)
  - [Exact creator ids (`user_mapping: id`)](#exact-creator-ids-user_mapping-id)
  - [Exact collation of the creator id column (MySQL / MariaDB)](#exact-collation-of-the-creator-id-column-mysql--mariadb)
- [To 1.20.3](#to-1203)
- [To 1.20.2](#to-1202)
- [To 1.20.1](#to-1201)
- [To 1.20.0](#to-1200)
- [To 1.19.0](#to-1190)
- [To 1.18.0](#to-1180)
- [To 1.17.0](#to-1170)
- [To 1.16.0](#to-1160)
  - [Behaviour change: only accepted user classes own shares](#behaviour-change-only-accepted-user-classes-own-shares)
  - [Access log rows outlive their shares (migration)](#access-log-rows-outlive-their-shares-migration)
  - [Other changes](#other-changes)
- [To 1.15.1](#to-1151)
- [To 1.15.0](#to-1150)
  - [Retention: a cutoff not in the past is refused](#retention-a-cutoff-not-in-the-past-is-refused)
  - [Retention: every term of `max_age` counts (it deletes secrets)](#retention-every-term-of-max_age-counts-it-deletes-secrets)
  - [Manage page](#manage-page)
- [To 1.14.1](#to-1141)
- [To 1.14.0](#to-1140)
- [To 1.13.0](#to-1130)
  - [One create action per screen](#one-create-action-per-screen)
  - [The list on a host page](#the-list-on-a-host-page)
  - [Preview dialog layout and stylesheet](#preview-dialog-layout-and-stylesheet)
  - [Security headers on every route](#security-headers-on-every-route)
  - [Retention: no purge on GET, new indexes (migration)](#retention-no-purge-on-get-new-indexes-migration)
  - [Host list filters](#host-list-filters)
- [To 1.12.1](#to-1121)
- [To 1.12.0](#to-1120)
  - [Create in a dialog (opt-in)](#create-in-a-dialog-opt-in)
  - [Per-row actions, revoke / extend events, host columns](#per-row-actions-revoke--extend-events-host-columns)
  - [Template overrides](#template-overrides)
- [To 1.11.0](#to-1110)
  - [Access log table no longer mapped when disabled](#access-log-table-no-longer-mapped-when-disabled)
  - [CSP: nonce and wasm-unsafe-eval](#csp-nonce-and-wasm-unsafe-eval)
  - [New events](#new-events)
  - [Translation wording](#translation-wording)
- [To 1.10.1](#to-1101)
- [To 1.10.0](#to-1100)
  - [Template contract (UiKit page contract, REQ-UI-003)](#template-contract-uikit-page-contract-req-ui-003)
  - [Configuration keys](#configuration-keys)
- [To 1.9.0](#to-190)
  - [Remove the recipe `APP_SECRET` and rotate it (security)](#remove-the-recipe-app_secret-and-rotate-it-security)
  - [One-click links: key in the URL fragment, embed options honoured (security)](#one-click-links-key-in-the-url-fragment-embed-options-honoured-security)
  - [Password mode, Web UI flag](#password-mode-web-ui-flag)
- [To 1.8.0](#to-180)
  - [Clock-aware share creation and public rate limiting](#clock-aware-share-creation-and-public-rate-limiting)
- [To 1.7.0](#to-170)
  - [Manage Web UI requires form CSRF protection at compile time](#manage-web-ui-requires-form-csrf-protection-at-compile-time)
- [To 1.6.0](#to-160)
  - [Forms rendered through Form Types (REQ-TWIG-005)](#forms-rendered-through-form-types-req-twig-005)
- [To 1.5.5](#to-155)
- [To 1.5.4](#to-154)
- [To 1.5.3](#to-153)
- [To 1.5.2](#to-152)
- [To 1.5.1](#to-151)
- [To 1.5.0](#to-150)
- [To 1.4.9](#to-149)
- [To 1.4.8](#to-148)
- [To 1.4.7](#to-147)
- [From 1.4.5 to 1.4.6](#from-145-to-146)
- [From 1.4.4 to 1.4.5](#from-144-to-145)
- [From 1.4.4 to 1.4.5](#from-144-to-145-1)
- [1.4.4 (2026-08-20)](#144-2026-08-20)
- [1.4.3 (2026-08-19)](#143-2026-08-19)
- [1.4.2 (Symfony 8 demos / Hot Reload 1.4)](#142-symfony-8-demos--hot-reload-14)
- [1.4.1 (2026-08-07)](#141-2026-08-07)
- [1.4.0 (2026-08-04)](#140-2026-08-04)
  - [UiKit composition (REQ-UI-001-kit)](#uikit-composition-req-ui-001-kit)
  - [FormKitBundle (admin forms)](#formkitbundle-admin-forms)
  - [Twig Extra Bundle (REQ-TWIG-004)](#twig-extra-bundle-req-twig-004)
  - [Twig-CS-Fixer (maintainers)](#twig-cs-fixer-maintainers)
- [1.3.2 (2026-07-29)](#132-2026-07-29)
- [1.3.1 (2026-07-27)](#131-2026-07-27)
- [1.3.0 (2026-07-27)](#130-2026-07-27)
  - [Web UI contract (REQ-UI-001) and security defaults (REQ-UI-002)](#web-ui-contract-req-ui-001-and-security-defaults-req-ui-002)
- [1.2.8 (2026-07-22)](#128-2026-07-22)
- [1.2.7 (2026-07-22)](#127-2026-07-22)
- [1.2.6 (2026-07-16)](#126-2026-07-16)
- [1.2.5 (2026-07-15)](#125-2026-07-15)
- [1.2.4 (2026-07-15)](#124-2026-07-15)
- [1.2.3 (2026-07-13)](#123-2026-07-13)
- [1.2.2 (2026-07-08)](#122-2026-07-08)
- [1.2.1 (2026-07-07)](#121-2026-07-07)
  - [Fixes included](#fixes-included)
  - [Upgrade steps](#upgrade-steps)
- [1.2.0 (2026-07-05)](#120-2026-07-05)
  - [Public rate limiting](#public-rate-limiting)
  - [Custom `ShareRepositoryInterface`](#custom-sharerepositoryinterface)
  - [Translations](#translations)
  - [Upgrade steps](#upgrade-steps-1)
- [1.1.0 (2026-07-04)](#110-2026-07-04)
  - [Share list and per-share access events](#share-list-and-per-share-access-events)
  - [Upgrade steps](#upgrade-steps-2)
- [1.0.1 (2026-07-04)](#101-2026-07-04)
  - [Symfony 8 + Doctrine](#symfony-8--doctrine)
  - [Assets](#assets)
- [1.0.0 (2026-07-04)](#100-2026-07-04)
  - [Requirements](#requirements)
  - [Install](#install)
  - [Public links](#public-links)

## Unreleased

## To 2.5.4

From **2.5.3**:

```bash
composer update nowo-tech/yopass-bundle
```

From **2.5.3**: `composer update nowo-tech/yopass-bundle`. No configuration or schema change and no API change. An old
share link with the key in its query string is now also redirected when its path has percent-encoded characters
or ends in slashes.

## To 2.5.3

From **2.5.2**:

```bash
composer update nowo-tech/yopass-bundle
```

No configuration or schema change and no breaking API change. The client API's own error bodies and headers now also
apply to request paths with percent-encoded characters.

`YopassClientRequest::$path`, which your principal resolver receives, is still the path as sent
(`Request::getPathInfo()`). Compare `rawurldecode($request->path)` if your resolver decides anything by it.

## To 2.5.2

From **2.5.1**:

```bash
composer update nowo-tech/yopass-bundle
```

No configuration or schema change and no breaking API change. Optional: a custom repository on a storage without transactions can implement
`LimitsExtendingShareRepositoryInterface`, so a raise of the max reads and a new expiration are stored together or not
at all (see [CONCURRENCY.md](CONCURRENCY.md)).

## To 2.5.1

From **2.5.0**:

```bash
composer update nowo-tech/yopass-bundle
```

## To 2.5.0

From **2.4.x**: `composer update nowo-tech/yopass-bundle`, then `assets:install`. **One schema change**: a new table (or
MongoDB collection) for the client API's `Idempotency-Key` records. It is created for every relational host, also with
the client API off, so erasure (`ShareCommands::deleteAllOf()`) and the purge command always find it. **Run the
migration even if you never enable the client API: erasure and the purge use the table.** Until it exists, erasure still
removes the person's shares and logs a warning naming the missing table. No configuration
change is required; the client API stays off until you set `nowo_yopass.client_api.principal_resolver`
([API.md](API.md)).

- **Oracle is not supported from 2.5.0: Oracle hosts must stay on 2.4.x.** Oracle stores an empty string as NULL, and
  2.5.0 blanks the stored ciphertext to `''` on revoke, on the last read and on expiry (purge), which the non-null
  `ciphertext` column cannot hold there.
- **Schema** (`doctrine:migrations:diff` produces it; the name follows `table_prefix`, here the default `yopass_`).
  MySQL 8.0.17+ (MariaDB: `utf8mb4_nopad_bin`; MySQL 5.7 or a `server_version` without a patch number: `utf8mb4_bin`):

  ```sql
  CREATE TABLE yopass_client_idempotency (token_id VARCHAR(128) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_0900_bin`, idempotency_key VARCHAR(128) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_0900_bin`, user_id VARCHAR(128) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_0900_bin`, body_hash CHAR(64) NOT NULL, route VARCHAR(16) NOT NULL, share_id VARCHAR(36) DEFAULT NULL, status SMALLINT NOT NULL, created_at DATETIME NOT NULL, INDEX yopass_client_idempotency_created_at_idx (created_at), INDEX yopass_client_idempotency_user_idx (user_id), PRIMARY KEY (token_id, idempotency_key)) DEFAULT CHARACTER SET utf8mb4;
  ```

  PostgreSQL:

  ```sql
  CREATE TABLE yopass_client_idempotency (token_id VARCHAR(128) NOT NULL, idempotency_key VARCHAR(128) NOT NULL, user_id VARCHAR(128) NOT NULL, body_hash CHAR(64) NOT NULL, route VARCHAR(16) NOT NULL, share_id VARCHAR(36) DEFAULT NULL, status SMALLINT NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY (token_id, idempotency_key));
  CREATE INDEX yopass_client_idempotency_created_at_idx ON yopass_client_idempotency (created_at);
  CREATE INDEX yopass_client_idempotency_user_idx ON yopass_client_idempotency (user_id);
  ```

  SQLite:

  ```sql
  CREATE TABLE yopass_client_idempotency (token_id VARCHAR(128) NOT NULL, idempotency_key VARCHAR(128) NOT NULL, user_id VARCHAR(128) NOT NULL, body_hash CHAR(64) NOT NULL, route VARCHAR(16) NOT NULL, share_id VARCHAR(36) DEFAULT NULL, status SMALLINT NOT NULL, created_at DATETIME NOT NULL, PRIMARY KEY (token_id, idempotency_key));
  CREATE INDEX yopass_client_idempotency_created_at_idx ON yopass_client_idempotency (created_at);
  CREATE INDEX yopass_client_idempotency_user_idx ON yopass_client_idempotency (user_id);
  ```

  MongoDB: the collection `yopass_client_idempotency` is created on first write (`_id` is a hash of the token id and
  the key; no index to add). The custom driver on a non-relational platform has no store: the client API cannot be
  turned on there (the container build fails), the rest of the bundle is unchanged.
- **Password minimum** (`sharing.min_password_length`, default **8**): the create page now refuses a custom password
  under 8 Unicode code points (`yopass.error.password_too_short`, all shipped locales; error code
  `PASSWORD_TOO_SHORT`). Set `0` to keep the old behaviour. Existing shares are not affected.
- **Ciphertext blanking**: a revoked share, the last read of a share, and (through `nowo:yopass:purge-old-shares`) every
  expired, revoked or consumed share now have their stored ciphertext emptied while the row stays until retention. A
  host reading `ciphertext` of inactive shares directly gets an empty string. The last-read blanking is built into the
  bundle's ORM and MongoDB repositories; a custom-driver repository keeps the ciphertext until the purge runs, and only
  if it implements `CiphertextBlankingShareRepositoryInterface` (revoke still blanks through the entity).
- **Blanked shares can no longer be extended**: a share whose ciphertext was blanked (consumed by its last read, or
  expired and swept by the purge) can never be read again, so extending it is refused instead of bringing back a dead
  link. Raising the max reads of a consumed share, which worked until 2.4.x, is refused too. The manage UI shows
  `yopass.extend.unreadable` (all shipped locales) and its preview no longer offers extension for such a share
  (`extendable: false`); `ShareCommands::extend()` and `ShareExtender::extend()` throw `ShareExtendException` with
  the code `unreadable`; the client API answers `409 share_unreadable` and the row's
  `actions.extend` is `false`. An expired share that the purge has not swept yet can still be extended.
- **Damaged envelopes**: the public consume refuses a stored ciphertext that is not a valid envelope v1 (or a legacy
  box) without spending a read (`422 {"status":"damaged"}`).
- **Custom driver + relation mapping**: a bare creator id given to the id-based ports (`ShareCommands::create()`, the
  client API) now becomes a reference on the bundle's own entity manager instead of reaching your repository as a
  `CreatorId` (which the relation column could not store). Users given as objects still go through as given.
- **Events**: `ShareCreatedEvent`, `ShareExtendedEvent`, `ShareRevokedEvent` and `ShareDeletedEvent` gain
  `getClientOrigin()` / `getChannel()` (trailing optional constructor argument; `null` for the web and the console).
- **Behind a proxy**: the client API builds share links from the request's origin; set `framework.trusted_hosts` (and
  `trusted_proxies`) before you turn it on ([SECURITY.md](SECURITY.md)).
- **Access policy**: the default policy now decides on the `UserRef` it is given whenever the security token's user is
  not that person (the client API has no token of its own; in a kept-alive worker the token storage can still hold the
  previous request's user). The web, which passes the signed-in user, is unchanged. A custom
  `YopassAccessPolicyInterface` must decide from the `UserRef` too, never from `Security`.
- **List listeners**: `ShareListQueryEvent` gains `getState()` / `getStateInstant()` (the client API's
  `?state=active|inactive`). An `overrideList()` listener should honour them (see CONFIGURATION). A custom repository
  can implement `StateFilteringShareRepositoryInterface` so the filtered list pages in its query; without it the list is
  scanned in pages, at most 1000 shares (200 since 2.5.1).
- **Before turning the client API on** (see [SECURITY.md](SECURITY.md#client-api-250)): a `security: false` firewall for
  `<prefix>/yopass/v1`; `trusted_hosts` and `trusted_proxies`; no request-body logging on that path; a shared
  `cache.app` pool on multi-node deployments, since the budgets live there.

## To 2.4.2

From **2.4.1**:

```bash
composer update nowo-tech/yopass-bundle
```

## To 2.4.1

From **2.4.0**:

```bash
composer update nowo-tech/yopass-bundle
```

## To 2.4.0

From **2.3.0**: `composer update nowo-tech/yopass-bundle nowo-tech/ui-kit-bundle`, then `assets:install`. No schema change and no
configuration change. Requires `nowo-tech/ui-kit-bundle` `^2.86` (the floor was `^2.35`).

- **Card actions** (UiKit 2.86 CARD-PRIMARY): in `create_mode: dialog` and with at least one share, *New share* is also drawn
  at the top right of the shares card, from the page header's own action (same instance, same dialog). New test id of the
  copy: `yopass-create-open-card`; no test id changed (`yopass-create-open` stays the header's, `yopass-create-open-empty`
  the empty state's). An e2e that targets `yopass-create-open` by a bare locator now sees two elements: scope it to the page
  header or use `.first()`.
- The empty list is embedded in its card (`emptyEmbedded`): a host stylesheet that painted the empty state as its own panel
  can style the flat one through UiKit's `theme.classes.empty_embedded`. A host that overrides `manage/index.html.twig` and
  builds its own list card passes `primary_actions: nowo_ui_card_primary_actions(page)` to the `card` partial.

## To 2.3.0

From **2.2.2**:

```bash
composer update nowo-tech/yopass-bundle
```

### Runtime settings (REQ-RUNTIME-004, 2.3.0)

Nothing is required: without any change `shares.list_page_size` comes from the configuration as in 2.2.

To serve it from the database, install `nowo-tech/instance-settings-bundle` `^1.25` and set:

```yaml
nowo_yopass:
    runtime_settings:
        source: instance_settings
```

The `yopass` section then holds the `list_page_size` field; a field left empty keeps the configured value. To use your own store, alias `Nowo\YopassBundle\Settings\YopassConfigProviderInterface` to your service. See [CONFIGURATION](CONFIGURATION.md#runtime-settings-req-runtime-004).

## To 2.2.2

From **2.2.1**:

```bash
composer update nowo-tech/yopass-bundle
```

## To 2.2.1

From **2.2.0**:

```bash
composer update nowo-tech/yopass-bundle
```

## To 2.2.0

From **2.1.1**:

```bash
composer update nowo-tech/yopass-bundle
```

## To 2.1.1

From **2.1.0**:

```bash
composer update nowo-tech/yopass-bundle
```

Patch (2.1.1), nothing to change in most applications:

- `ShareCommandsInterface::create()` refuses a creator id that cannot name your `user_class` user (relation mapping,
  integer key, an id such as `abc` or `07`) with `ShareCommandException` code `invalid_creator` instead of
  `AccessDeniedException`; `deleteAllOf()` answers `0` for it. Catch `ShareCommandException` if you caught
  `AccessDeniedException` around these calls. Other resolver refusals (a misconfiguration, e.g. a composite
  `user_class` identifier) still throw `AccessDeniedException` from both calls.
- `ShareRevoker::revoke()` returns a `bool` (whether this call revoked the share). With the Doctrine ORM driver a
  revoke that loses to another revoke or to a delete writes nothing and dispatches no `share_revoked`;
  `ShareCommandsInterface::revoke()` of a share deleted meanwhile answers `null`, and `extend()` throws
  `ShareExtendException` `not_found`.

## To 2.1.0

From **2.0.1**:

```bash
composer update nowo-tech/yopass-bundle
```

Additive minor (2.1.0): nothing to change to upgrade. The notes below are for hosts that want the new ports.

### Id-based ports (DDD hosts)

Three services, autowired by their interfaces (`Nowo\YopassBundle\Share\…`), replace the entity- and user-typed
services and any DQL or SQL you wrote over the bundle's tables:

| Instead of | Use |
|---|---|
| `ShareCreator::create($user, $data)` | `ShareCommandsInterface::create(new CreatorId($userId), $data)` |
| `ShareRevoker::revoke($share, $user)` | `ShareCommandsInterface::revoke($shareId, $actorId)` |
| `ShareExtender::extend($share, …, $user)` | `ShareCommandsInterface::extend($shareId, $expiresIn, $maxReads, $actorId)` |
| `ShareDeleter::delete($share, $user)` | `ShareCommandsInterface::delete($shareId, $actorId)` |
| DQL `DELETE … WHERE s.id IN (…)` for a scoped "delete all" | `ShareCommandsInterface::deleteByIds($ids, new CreatorId($ownerId), $actorId)` |
| DQL over `SecureShare` (lists, counts, export) | `ShareQueryInterface::page()` / `count()` / `ids()` with a `ShareCriteria` |
| `ShareAccessGuard::canManage($user, $share, $action)` | `ShareAccessGuardInterface::canManageId(UserRef, $shareId, $action)` |

Host tables that relate to `SecureShare` (a one-to-one or many-to-one to the bundle's entity) should keep a plain
`share_id` column instead and read the shares through `ShareQueryInterface`: the bundle writes through its own entity
manager (since 2.0), and a relation across managers is the class of the 2.0.0 regression. A typical migration:

1. add `share_id VARCHAR(36)` (and, if you list "my shares", `creator_id`) to your table and backfill it from the
   relation's join column;
2. compute the visible share ids from your own table, then call `ShareQueryInterface::page(new ShareCriteria($creatorIds, $shareIds, true), $limit, $offset)`;
3. delete with `deleteByIds()` (limited to the owner with its `CreatorId`) and remove your rows for the returned ids
   (or for `ShareBulkDeletedEvent::getShareIds()`);
4. drop the association.

The commands do no access check: check with `canManageId()` (or your own policy) first.

`SHARE_ACCESS_CHECK` listeners: for an id-based check (`canManageId()`) the deprecated `getUser()` returns a stand-in
user whose `getUserIdentifier()` falls back to the user id when the `UserRef` has no identifier. A listener keyed on
`getUser()->getUserIdentifier()` must move to `getUserId()` (or `getUserRef()`), which carry the id for both the
manage UI and the id-based checks.

### Events after your commit

Nothing changes by default: the lifecycle events are still dispatched at once, inside your transaction when you call
the bundle inside one. Recommended for DDD hosts (and planned as the 3.0 default): opt in with
`nowo_yopass.events.after_host_commit: true` (Doctrine ORM driver, doctrine/dbal 4). The events then wait for your
outermost commit and are dropped on rollback. Calls outside a transaction (the manage UI, the public reveal) still
dispatch at once. Before you opt in, move a listener that must write inside your transaction (in the same commit) into
your handler: with the option on it runs after the commit instead.

### Deprecated event accessors

The entity and security-user accessors of the events are deprecated (documented, no runtime notice in 2.1) and
removed in 3.0. Use the id getters: `getCreatorId()`, `getDeletedById()`, `getRevokedById()`, `getExtendedById()`,
`ShareBulkDeletedEvent::getSubjectId()` / `getViewerId()`, `ShareDeleteAllEvent::getViewerId()` / `getSubjectId()` /
`setSubjectId()`, `ShareAccessCheckEvent::getUserId()` / `getShareId()` / `getCreatorId()`.

## To 2.0.1

From **2.0.0**:

```bash
composer update nowo-tech/yopass-bundle
```

## To 2.0.0

From **1.22.0**:

```bash
composer update nowo-tech/yopass-bundle
```

```bash
composer require nowo-tech/yopass-bundle:^2.0 -W
```

2.0 contains only changes that 1.x announced through deprecation notices: an application that runs the last 1.x minor
without deprecation notices from this bundle upgrades without code changes. After 2.0.0 is released, the 1.x line
receives security fixes for 6 months: fixes rated Moderate and above are backported to the last 1.x minor; Low ones
are fixed in 2.x only.

Same PHP, Symfony and database ranges as 1.22. No schema change and no data migration: shares and access log rows stay
in the same tables and collection. Encryption, burn-after-read atomicity and links already sent (including the legacy
`?key=`, `?password=`, `?decrypt_key=` and raw-fragment forms) are unchanged.

### Before you upgrade

On 1.22, clear every notice of this bundle (`bin/console debug:container --deprecations` shows the build-time ones;
the probe lines appear in your request, message and command logs):

- the MongoDB notice, by setting `nowo_yopass.database.private_document_manager: true`:

  > Since nowo-tech/yopass-bundle 1.22.0: The MongoDB ODM driver of nowo-tech/yopass-bundle flushes the application's
  > document manager "default" when it stores shares, which also writes any change the application left pending on
  > it. In 2.0 the bundle always writes through its own document manager (same database and collection). Opt in now:
  > set "nowo_yopass.database.private_document_manager: true".

- the ORM host mode notice, by removing `private_entity_manager: false`:

  > Since nowo-tech/yopass-bundle 1.19.0: Setting "nowo_yopass.database.private_entity_manager" to false is
  > deprecated: the bundle then flushes the application's entity manager. Remove the option; it is removed in 2.0.

- every probe line, by flushing your own changes where the line points (see "Private manager only" below):

  > Your pending changes to App\Entity\Invoice were flushed by NowoYopassBundle; 2.0 no longer does.

- the custom-driver notice ("With "nowo_yopass.database.driver: custom" on a relational platform, nowo-tech/yopass-bundle
  writes its access log through the application's entity manager ..."): nothing to change in your configuration; the
  2.0 access log simply stops flushing your manager, so flush your own changes yourself;
- the access checker notices, by implementing `YopassAccessPolicyInterface` (table below):

  > Since nowo-tech/yopass-bundle 1.19.0: implementing only "YopassAccessCheckerInterface" for
  > "nowo_yopass.security.access_checker" is deprecated, implement "YopassAccessPolicyInterface" instead
  > (YopassAccessCheckerInterface is removed in 2.0).

  > The "Nowo\YopassBundle\Security\YopassAccessCheckerInterface" service alias is deprecated: type-hint
  > "Nowo\YopassBundle\Security\YopassAccessPolicyInterface" instead. The interface and its alias are removed in 2.0.

- the 1.10 configuration key and layout notices ("The "route_prefix" option at "nowo_yopass.route_prefix" is
  deprecated, ...", "The layout "..." does not render the UiKit canonical blocks ...; it is wrapped in a deprecated
  bridge ..."): see [To 1.10.0](#to-1100).

### What the 2.0 defaults change

The private managers become the only mode. 1.19 (ORM) and 1.22 (MongoDB) already offered them; with the notices above
cleared you already run this behaviour.

| Option | 1.22 | 2.0 |
|---|---|---|
| `database.private_entity_manager` | `true` (default) or `false` (deprecated host mode) | always on. `true` is accepted and deprecated (remove it, it goes in 3.0); `false` fails the container build |
| `database.private_document_manager` (MongoDB) | `false` (default, deprecated) or `true` | always on. `true` is accepted and deprecated (remove it, it goes in 3.0); `false` fails the container build |
| Custom driver on a relational platform: access log | written and flushed through `database.entity_manager` | written through the bundle's own entity manager on the same connection and table; your manager is not flushed |

There is no option to keep the 1.x behaviour: the bundle never flushes your managers any more.

### Removed

| Removed | Deprecated since | Replacement |
|---|---|---|
| `database.private_entity_manager: false` | 1.19.0 ([To 1.19.0](#to-1190)) | remove the option; flush your own changes |
| `database.private_document_manager: false` (the 1.x default) | 1.22.0 ([To 1.22.0](#to-1220)) | remove the option; flush your own documents |
| `Security\YopassAccessCheckerInterface` and its service alias | 1.19.0, alias 1.22.0 | `Security\YopassAccessPolicyInterface` (`canX(?UserRef)`): `$user->getId()` becomes `$user->id`, `getUserIdentifier()` becomes `$user->identifier`, `in_array('ROLE_X', $user->getRoles())` becomes `$user->hasRole('ROLE_X')` |
| `ConfigurableYopassAccessChecker::canX(UserInterface)` | 1.19.0 (with the interface) | `canX(?UserRef)`; the result never depended on the argument |
| `YopassEntityManager::onKernelRequest()` | 1.20.0 | nothing: `YopassEntityManagerBoundarySubscriber` drops the manager at every boundary |
| `Ui\CssFramework::loadsBootstrapCompatibleCdn()`, `loadsBootstrap4Cdn()` | 1.10 | load your CSS framework in your layout |
| `route_prefix` | 1.10 ([To 1.10.0](#configuration-keys)) | `web_ui.path_prefix` |
| `templates.layout` | 1.10 | `web_ui.layout_template` (null = `nowo_ui_kit.layouts.admin`) |
| `templates.manage` / `.created` / `.public` | 1.10 | `web_ui.templates.manage` / `.created` / `.public` |
| `security.admin_roles` / `create_roles` / `list_roles` / `revoke_roles` | 1.10 | `security.roles.admin` / `.create` / `.list` / `.revoke` |
| `web_ui.css_framework` / `web_ui.icon_set` | 1.10 | `nowo_ui_kit.css_framework` / `nowo_ui_kit.icon_set` |
| Twig globals `nowo_yopass_layout_template`, `nowo_yopass_css_framework`, `nowo_yopass_icon_set` | 1.10 | `nowo_ui_layout`, `nowo_ui_kit_css_framework`, `nowo_ui_kit_icon_set` |
| `@NowoYopassBundle/_legacy_layout.html.twig`, `@NowoYopassBundle/layout_integrate_host.html.twig` | 1.10 | a layout that renders the UiKit canonical blocks (extend `@NowoUiKit/layout/admin.html.twig` or use `@NowoUiKit/layout/_bridge.html.twig`) |

How each removal fails, so nothing breaks silently:

- a removed configuration key fails the container build with the key that replaces it, for example: "These options
  were deprecated since 1.10 and are removed in 2.0: "nowo_yopass.route_prefix" (use "nowo_yopass.web_ui.path_prefix").
  See UPGRADING "To 2.0.0".";
- `private_entity_manager: false` / `private_document_manager: false` fail the build: ""false" is no longer supported
  since 2.0: ...";
- a `security.access_checker` service whose class does not implement `YopassAccessPolicyInterface` fails the build
  with a message naming the service and the class. A class that still implements the removed interface cannot be
  loaded at all; the build names it too. So does any other service of yours that still implements the removed
  interface, for example one registered by autodiscovery with `#[AsAlias]` or `#[AsDecorator]` (Symfony would
  otherwise drop it silently). A checker built by a factory is not checked at build time;
- a `web_ui.layout_template` that does not render the UiKit canonical blocks throws a `LogicException` naming the
  layout when a manage page is rendered (1.x wrapped it in the removed bridge).

Ignored constructor arguments (removed in 3.0): `$registry`, `$managerName` and `$hostFlushProbe` of
`DoctrineOrmShareRepository`, `DoctrineOrmShareAccessLogRepository` and `DoctrineMongoShareRepository` served the host
mode. They are still accepted, so code that builds the repositories itself keeps compiling. A repository built by hand
without the bundle's private manager works on the manager you pass it.

### Composer

No package moves. The requirements are the same as 1.22.

### Private manager only

The bundle reads and writes shares (and, with the ORM, the access log) only through its own manager, built on
`database.entity_manager` / `database.document_manager`: same connection or client, same mapping, tables and
collection, same SQL / BSON filters. These code patterns break:

- **Your pending changes are no longer flushed by the bundle.** Code that changed an entity or document and relied on
  a share create, consume, revoke, extend or delete to save it loses that change silently. Flush your manager
  yourself. On 1.22 the probe lines (ORM) name the classes concerned; for MongoDB, run 1.22 with
  `private_document_manager: true` and your tests first.
- **Shares are no longer in your identity map.** A share the bundle loaded is managed by the bundle's manager. Load
  it again from your own manager if you need it there.
- **Relation mapping:** `SecureShare::getCreator()` on a share the bundle loaded is a reference in the bundle's
  manager. Read it, or use `getCreatorId()`, but do not relate it to your own entities. The lifecycle events'
  `getCreator()` returns the user in **your** manager.
- **Entities of yours that point at a share** (ManyToOne / OneToOne to `SecureShare`): take
  `$entityManager->getReference(SecureShare::class, $id)` from **your** manager, never the instance a bundle service
  returned. Otherwise your flush fails with "A new entity was found through the relationship".
- **Custom driver:** the access log rows are written by the bundle's manager on the connection of
  `database.entity_manager`. If your repository stores shares on another connection, nothing changes from 1.22 (the
  log was already on that connection). The custom driver still gets no bundle write unit: your repository stores the
  read on its own, then the access log row is written (see [Concurrency](CONCURRENCY.md)).
- **Custom driver: your repository must commit the consume read itself.** `consumeReadIfAvailable()` has to store the
  spent read (an UPDATE it executes, or its own `flush()`) before it returns. In 1.x the access log flushed
  `database.entity_manager`, so a repository on that manager that only changed the share in memory had its read saved
  by that flush. In 2.0 the access log no longer flushes your manager: such a read is never stored, and a one-time
  secret could be read again. Check your repository on 1.22 with `access_log.enabled: false`: a share with one read
  must answer "consumed" on its second open.

Unchanged (pre-existing, documented in 1.22): with MongoDB, a `refresh()` and identity-map hits of the private manager,
and the raw `deleteMany` of `removeAllByCreatorId()` with the id mapping, do not apply BSON filters.

The private managers are dropped at the end of every request, Messenger message and console command, and at
`kernel.reset`, so FrankenPHP worker mode with kernel reset off keeps no share between requests.

### 1.x support

1.x receives security fixes for 6 months after 2.0.0: Moderate and higher are backported to the last 1.x minor (a
1.x patch release); Low ones are fixed in 2.x only, with the advice to upgrade. Advisories name both lines.

## To 1.22.0

From **1.21.1**:

```bash
composer update nowo-tech/yopass-bundle
```

Minor release, the last 1.x minor before 2.0. Nothing changes until you opt in: no schema change, no data migration,
and nothing about how secrets are encrypted, stored, read or burned. It requires `nowo-tech/transaction-doctrine`
`^1.9` (Composer updates it with the bundle).

### MongoDB: the bundle's own document manager (opt-in)

With `database.driver: doctrine_mongodb`, the bundle has so far written shares through `database.document_manager`
and flushed it, so a share write also wrote any change your application had left pending on that manager. 2.0 always
writes through a private document manager. 1.22.0 adds it as an opt-in, and building the container without it
triggers this notice:

> Since nowo-tech/yopass-bundle 1.22.0: The MongoDB ODM driver of nowo-tech/yopass-bundle flushes the application's
> document manager "default" when it stores shares, which also writes any change the application left pending on it.
> In 2.0 the bundle always writes through its own document manager (same database and collection). Opt in now: set
> "nowo_yopass.database.private_document_manager: true".

Opt in:

```yaml
nowo_yopass:
    database:
        driver: doctrine_mongodb
        platform: mongodb
        private_document_manager: true
```

What changes when you opt in:

- the shares stay in the same database and collection: nothing to migrate;
- a share write no longer writes your pending documents. If your code relied on that, flush your document manager
  yourself. The ORM driver made the same change in 1.19.0;
- shares are no longer in your document manager's identity map;
- **relation mapping:** `SecureShare::getCreator()` on a share the bundle loaded returns a reference in the bundle's
  manager. Read it, or use `getCreatorId()`, but do not relate it to your own documents. The lifecycle events'
  `getCreator()` returns the user in **your** document manager;
- share queries (find, consume, removes) use your document manager's own filter collection: the same filter instances
  you enabled, with their parameters and any state they keep in properties (a tenant set through a setter), exactly
  as in the default mode;
- the private manager is dropped at the end of every request, Messenger message and console command, so nothing
  survives between requests in a FrankenPHP worker with kernel reset off.

### ORM host mode: the host-flush probe

With `database.private_entity_manager: false` (deprecated since 1.19.0, which already triggers a notice), the bundle
flushes your entity manager. From 1.22.0, right before each of those flushes, every entity class of yours with
pending work triggers one notice per class per request, message or command:

> Your pending changes to App\Entity\Invoice were flushed by NowoYopassBundle; 2.0 no longer does.

Read your deprecation log as a migration list: each class it names is a change your code leaves pending and that a
share write currently saves for you. Add your own `flush()` after that code, then remove
`private_entity_manager: false`. The probe only reads the unit of work; the flush itself is unchanged. With the private
entity manager (the default) nothing is reported, because your manager is never flushed.

**Custom driver on a relational platform.** With `database.driver: custom`, your repository stores the shares, but the
bundle's access log (`access_log.enabled`, no `access_log.repository`) is still written through `database.entity_manager`,
which the bundle flushes. 1.22.0 runs the same probe before those flushes and triggers one notice when the container is
built:

> Since nowo-tech/yopass-bundle 1.22.0: With "nowo_yopass.database.driver: custom" on a relational platform,
> nowo-tech/yopass-bundle writes its access log through the application's entity manager "default" and flushes it,
> which also writes any change the application left pending on it. In 2.0 the access log is written through the
> bundle's own entity manager on the same connection. To stop the bundle flushing your manager now, set
> "nowo_yopass.access_log.repository" to your own ShareAccessLogRepositoryInterface service, or
> "nowo_yopass.access_log.enabled: false".

The rows stay in the same table on the same connection in 2.0; only the manager that writes them changes.

### `YopassAccessCheckerInterface` alias

Autowiring `YopassAccessCheckerInterface` now triggers a notice. Type-hint `YopassAccessPolicyInterface` instead. A
checker that implements only the old interface still triggers its 1.19.0 notice, which now also says the interface is
removed in 2.0. See [To 1.19.0](#to-1190) for the method mapping.

### Preparing for 2.0

2.0 contains only the deprecations already announced. Clear every notice above on 1.22 first, and 2.0 is a drop-in
update:

| 1.x | 2.0 |
|---|---|
| `database.private_document_manager: false` (MongoDB) | removed: the private document manager is the only mode |
| `database.private_entity_manager: false` (ORM) | removed: the private entity manager is the only mode |
| custom driver: access log flushed through `database.entity_manager` | written through the bundle's own entity manager (same connection) |
| `Security\YopassAccessCheckerInterface` and its alias | removed: implement `Security\YopassAccessPolicyInterface` |
| other APIs marked `@deprecated ... removed in 2.0` | removed |

After 2.0.0 is tagged, the 1.x line gets security fixes for 6 months: Moderate and higher are backported to the last
1.x minor; Low ones are fixed in 2.x only.

## To 1.21.1

From **1.21.0**:

```bash
composer update nowo-tech/yopass-bundle
```

## To 1.21.0

From **1.20.5**:

```bash
composer update nowo-tech/yopass-bundle
```

Concurrency (REQ-RUNTIME-003), a minor version. See [CONCURRENCY.md](CONCURRENCY.md).

- **New dependencies:** `nowo-tech/transaction-contract` ^1.0 and `nowo-tech/transaction-doctrine` ^1.6. Run
  `composer update nowo-tech/yopass-bundle -w`. Registering transaction-doctrine's own bundle is optional: without it the
  bundle answers with its own defaults.
- **Lock conflicts answer 409 instead of 500** on the bundle's routes: `409` + `Retry-After` + `X-Conflict-Code:
  CONFLICT_001` when nothing was committed, `409` + `CONFLICT_002` (no `Retry-After`) when part of the request may be.
  The public consume answers JSON `{status: "conflict" | "conflict_committed", code}` and the manage JSON endpoints
  `{error: "conflict" | "conflict_committed", code}`; the pages go through your error page. A host that prefers `503`
  sets `nowo_yopass.conflict_response.status: 503` (or `nowo_transaction_doctrine.conflict_response.status`).
  Cross-origin clients must list `X-Conflict-Code` in `Access-Control-Expose-Headers`.
- **One transaction for the public consume:** the read and its access log row now commit together, and the
  `nowo_yopass.share_consumed` event runs after the commit. A failing access log insert no longer burns the read with a
  `500`: the read is rolled back. A custom `ShareAccessLogRepositoryInterface` runs inside that transaction.
- **One transaction for the extension:** the max reads raise and the new expiration commit together, and the expiration
  only moves forward (one conditional UPDATE). An extension that races a later one now answers `400`
  `expiration_not_extended` instead of overwriting it.
- **Commit tracking:** by default transaction-doctrine's commit-tracking DBAL middleware is added to the connection of
  `database.entity_manager` (not to your other connections). Set `conflict_response.commit_tracking: off` to add none,
  or `all` for every connection. With transaction-doctrine's `commit_detection` on, its ledger is reused.
- **Legacy mode (`database.private_entity_manager: false`, deprecated):** the consume and extend units run through
  `DoctrineTransactionRunner::forHostEntityManager()`, which throws a `LogicException` when your entity manager has
  unflushed changes before the unit (they would otherwise be committed, or discarded, with the bundle's unit). Flush or
  clear them first, or drop the option (the private manager never touches yours).
- **Create:** the retention purge now runs before the new share is stored (same result), so a failing purge never
  answers an error for a share that already exists.
- **Retention purge:** `removeOlderThan()` deletes in chunks of 500 primary keys instead of one range DELETE.
- **New optional interface** `ExpirationExtendingShareRepositoryInterface` (implemented by the ORM repository); custom
  repositories keep working without it.
- No migration.

## To 1.20.5

From **1.20.4**:

```bash
composer update nowo-tech/yopass-bundle
```

## To 1.20.4

From **1.20.3**:

```bash
composer update nowo-tech/yopass-bundle
```

Target **1.20.4** (patch), from **1.20.3**:

```bash
composer update nowo-tech/yopass-bundle
```

Nothing changes with the default `user_mapping: relation`, except that `findByCreatorId()`, `countByCreatorId()` and
`removeAllByCreatorId()` now refuse an id with spaces, control or invisible characters (`InvalidArgumentException`).

### Exact creator ids (`user_mapping: id`)

- **Refused ids.** `CreatorId` refuses ids with spaces (edge or inner, NBSP included), control characters, format
  characters (zero-width, bidi marks, BOM), other default-ignorable characters, or invalid UTF-8. Ids are never trimmed.
  A security user whose id is not usable is refused as a creator (`AccessDeniedException`), like a user of another
  identity domain. A share stored before 1.20.4 with such an id keeps it. No request can name that id any more, so the
  creator lookups can no longer reach the share (fail closed). The retention purge still removes it.
- **Pages.** `findByCreatorPaginated()` matches the creator exactly (`===`) before it cuts the page, on Doctrine ORM and
  MongoDB. A look-alike creator's newer shares no longer push the creator's own shares off a page.
- **MongoDB.** Creator queries and deletions use the binary `simple` collation, whatever default collation your
  collection has. The legacy int / ObjectId forms of a creator id match only `[1-9][0-9]*` and a lower-case 24-digit
  hex id exactly (a trailing newline matched before).

### Exact collation of the creator id column (MySQL / MariaDB)

1.18.0–1.20.3 gave `creator_id` the collation `utf8mb4_bin`. That collation is case- and accent-sensitive but PAD SPACE:
`abc` and `abc ` compare equal. Since 1.20.4 the column gets a binary NO PAD collation: `utf8mb4_0900_bin` on MySQL
8.0.17+, `utf8mb4_nopad_bin` on MariaDB. MySQL 5.7, or a `doctrine.dbal.server_version` without its patch number (`8`,
`8.0`), keeps `utf8mb4_bin`, and the bundle logs a warning when it builds its metadata. Configure the full version (for
example `8.4.3`). The repository already re-checked lists, counts and deletions with `===`. The ALTER is defence in depth
and not required for safety.

**1. Detection (before the ALTER).** The NO PAD collation only splits values that compare equal today; it adds no
unique-key conflict. Compare the bytes: `TRIM`, `DISTINCT`, `LOWER` or a `*_ci` / `*_ai_*` collation fold them too.

```sql
-- look-alike creator ids that compare equal today (abc / AbC / ábc / "abc ")
SELECT creator_id, COUNT(DISTINCT HEX(creator_id)) AS variants, COUNT(*) AS shares
FROM yopass_secure_shares
GROUP BY creator_id HAVING COUNT(DISTINCT HEX(creator_id)) > 1;

-- creator ids that 1.20.4 refuses (spaces, controls, NBSP, zero-width, bidi marks, BOM): unreachable afterwards
SELECT id, HEX(creator_id), expires_at FROM yopass_secure_shares
WHERE HEX(creator_id) REGEXP '^(..)*([01][0-9A-F]|20|7F|C2A0|C2AD|E2808[0-9A-F]|E280A[89A-F]|E281A[0-9A-F]|E38080|EFBBBF)';
```

Shares found by the second query belong to whoever's id was stored with the extra character. If that id came from
your user provider, fix the provider. The shares expire as configured.

**2. ALTER** (use your table name, and `utf8mb4_nopad_bin` instead of `utf8mb4_0900_bin` on MariaDB). MySQL 8.0.17+:

```sql
ALTER TABLE yopass_secure_shares
  MODIFY creator_id VARCHAR(128) CHARACTER SET utf8mb4 COLLATE `utf8mb4_0900_bin` NOT NULL;
```

Your `doctrine:migrations:diff` generates the same statement. Afterwards `doctrine:schema:update --dump-sql` shows
nothing for this column.

## To 1.20.3

From **1.20.2**:

```bash
composer update nowo-tech/yopass-bundle
```

## To 1.20.2

From **1.20.1**:

```bash
composer update nowo-tech/yopass-bundle
```

- The bundle's private entity manager has its own repository factory. A `repository_factory` you configured on the
  Doctrine entity manager is used by it only for service repositories (repositories implementing
  `ServiceEntityRepositoryInterface`); every other repository of the private manager is built by the bundle, from the
  mapped `repositoryClass` or your `default_repository_class`.
  This corrects the 1.20.0 note: service repositories of host entities keep working on the private manager.

## To 1.20.1

From **1.20.0**:

```bash
composer update nowo-tech/yopass-bundle
```

## To 1.20.0

From **1.19.0**:

```bash
composer update nowo-tech/yopass-bundle
```

No configuration change and no migration. With the default `doctrine_orm` driver and `database.private_entity_manager`
left at `true`:

- The bundle's private entity manager is dropped only at the **outermost** boundary of a main request, a Messenger
  message or a console command. A command run in-process from a controller or another command, a message handled
  in-process, or a nested `HttpKernel::handle()` no longer clears the manager of the unit that runs it. Shares you
  loaded through the bundle stay managed until that outer unit ends.
- Unflushed bundle changes left at the end of a unit are discarded, as before, and are now logged as a warning.
- With doctrine/dbal 4, a DBAL middleware is registered on the connection of `database.entity_manager` (only that one)
  to replace the private manager after a rollback. It only observes `commit()`, `rollBack()` and
  `ROLLBACK TO SAVEPOINT`; it does not change any statement.
- Consume, raise max reads and the bulk deletes run inside a savepoint when your code already opened a transaction on
  that connection.
- `YopassEntityManager` is no longer an event subscriber. If you called `YopassEntityManager::onKernelRequest()`
  yourself, stop: it is deprecated and removed in 2.0 (the bundle's `YopassEntityManagerBoundarySubscriber` handles
  the boundaries).
- A `repository_factory` you configured on the Doctrine entity manager no longer applies to Yopass entities: the
  private manager uses its own `DefaultRepositoryFactory` (your `default_repository_class` is still honoured).

Nothing changes with `database.private_entity_manager: false`, the `doctrine_mongodb` driver or the `custom` driver.

## To 1.19.0

From **1.18.0**:

```bash
composer update nowo-tech/yopass-bundle
```

Minor release (1.19.0). No configuration change is required, and no schema change: the tables stay where they are.

**The bundle's own entity manager (default).** With the `doctrine_orm` driver, shares and the access log are now
written through a private entity manager built on `database.entity_manager`, on the same connection and mapping:

- `doctrine:schema:validate` and `doctrine:migrations:diff` show no change, because the entities stay mapped in
  `database.entity_manager`, so keep your migrations there;
- nothing to migrate in the data, because the private manager reads and writes the same rows;
- if your code relied on a share write flushing your own pending changes, flush them yourself. That was the bug this
  release fixes (REQ-ARCH-001 rule 6);
- **BC, relation mapping:** `SecureShare::getCreator()` on a share the bundle loaded returns a reference in the
  bundle's manager. Read it, or use `getCreatorId()`, but do not relate it to your own entities (load the user from
  your manager instead). The lifecycle events' `getCreator()` already returns the user in **your** manager;
- the SQL filters enabled on `database.entity_manager`, with their parameters, are applied to the bundle's manager on
  every call. A filter you enable through DoctrineBundle's `filters:` config or in a request listener therefore also
  applies to share reads, as before;
- **ORM only:** the MongoDB driver still flushes `database.document_manager`, and the custom driver uses your
  repository; neither changes in this release;
- to keep the old behaviour for now: `database.private_entity_manager: false` (deprecated, removed in 2.0).

**Deprecations (removed in 2.0)**

| Deprecated | Replacement |
|---|---|
| `Security\YopassAccessCheckerInterface` (`canX(?UserInterface)`) | `Security\YopassAccessPolicyInterface` (`canX(?UserRef)`): `$user->getId()` becomes `$user->id`, `getUserIdentifier()` becomes `$user->identifier`, `in_array('ROLE_X', $user->getRoles())` becomes `$user->hasRole('ROLE_X')` |
| `database.private_entity_manager: false` | the default (`true`) |

`UserRef::$id` is the security user's `getId()`; when it has none, the identifier stands in and `UserRef::$idIsIdentifier`
is true. Each interface is aliased to your checker only if its class implements that interface.

A checker that implements only `YopassAccessCheckerInterface` keeps working, is called exactly as before, and triggers
one `E_USER_DEPRECATED` notice when the manage controller is built. Implementing both interfaces is fine: the policy is
used.

**XML mapping (optional).** Hosts that map by XML only can set `database.mapping: xml`, which gives the same tables and
columns. Do not also keep the attribute mapping entry for `Nowo\YopassBundle\Entity` in your own Doctrine config.

## To 1.18.0

From **1.17.0** (minor):

```bash
composer update nowo-tech/yopass-bundle
```

**Standard hosts:** nothing to do. `user_mapping` defaults to `relation` (the Doctrine relation to `user_class`, `ON
DELETE CASCADE`), `access_log.repository` to `null`, and the schema does not change.

**BC notes:** `SecureShare` / `SecureShareDocument` hold the creator internally as `object|string` (the id with the id
mapping); `getCreator()` keeps its `object` return type. `DoctrineOrmShareRepository` and
`DoctrineMongoShareRepository` implement the new `CreatorIdShareRepositoryInterface`; `ShareRepositoryInterface` is
unchanged, so custom repositories keep working.

**Opt-in: id mapping for DDD / hexagonal hosts.** New installs can store creator ids instead of a relation:

```yaml
nowo_yopass:
    user_class: App\Infrastructure\Security\SecurityUser   # its getId() is stored; need not be a Doctrine class
    user_mapping: id
```

With an existing **relational** database, switching from `relation` to `id` turns `creator_id` from a foreign key into
`VARCHAR(128)`: generate the migration (`doctrine:migrations:diff`) and check that it drops the foreign key, keeps the
values, adds the `<table>_creator_idx` index and, on MySQL / MariaDB, sets `CHARACTER SET utf8mb4 COLLATE utf8mb4_bin`
on the column (SQL Server: `COLLATE Latin1_General_100_BIN2`), then migrate. Creator ids are compared byte for byte;
ids longer than 128 bytes or with leading / trailing whitespace are refused.

With **MongoDB**, existing shares keep the `creator` value the relation stored (an int or an ObjectId, not a string).
Convert them once, after the deploy:

```javascript
// mongosh, in the bundle's database (collection: database.collection, default yopass_secure_shares)
db.yopass_secure_shares.updateMany(
    { creator: { $exists: true, $not: { $type: "string" } } },
    [ { $set: { creator: { $toString: "$creator" } } } ]
);
```

Until then, lists and counts do not show those shares, but "delete all", the per-user retention purge,
`removeAllByCreator()` and the GDPR `removeAllByCreatorId()` also match the int / ObjectId forms, so no secret of an
erased user is left behind.

Shares are no longer deleted with their user: call `CreatorIdShareRepositoryInterface::removeAllByCreatorId()` when you
delete one.

**Opt-in: your own access log store** (`access_log.repository: app.yopass_access_log`, a service implementing
`ShareAccessLogRepositoryInterface`), with any driver. The bundle then stops mapping `ShareAccessLog`; an existing
`<prefix>_share_access_logs` table is left as is (migrate or drop it yourself).

## To 1.17.0

From **1.16.0**:

```bash
composer update nowo-tech/yopass-bundle
```

No breaking change, no schema change. New event `YopassEvents::SHARE_CONSUMED` (`ShareConsumedEvent`) after each
stored public read; nothing listens to it by default. `ShareRetriever` takes a new optional third constructor argument
(the internal `ShareConsumedNotifier`, autowired); code that builds it by hand keeps working and dispatches nothing.
Listeners must be idempotent: with Doctrine ORM two concurrent reads can report the same counters (see USAGE). The Doctrine ORM access log is
unchanged (still written by the public controller, kept after share deletion as in 1.16). A listener that throws does
not fail the reader's request; it is logged at `error` level.

## To 1.16.0

From **1.15.1**: one schema migration when `access_log.enabled` is true (the default with the Doctrine ORM driver);
nothing else to change. A security user that is your `user_class` entity is stored exactly as before.

### Behaviour change: only accepted user classes own shares

Only `user_class` instances create, list, bulk-delete, purge and own shares, unless you list other security-user
classes in `nowo_yopass.accepted_user_classes` (audit JX-Y1). This applies to every driver, the custom one included.
Up to 1.15 the per-share owner check compared `getId()` values whatever the class, so in a host with two identity
domains (Admin#5 next to Customer#5) one could manage the other's shares; it now fails closed. A host whose security
user is not `user_class` (a wrapper or read model, or a custom-driver host's own user class) lists that class;
otherwise those users get a 403 and are no longer the owner of their shares. Ids of 0, negative ids and empty ids are
refused. Single-class hosts change nothing. `SHARE_ACCESS_CHECK` listeners can still grant per share.

### Access log rows outlive their shares (migration)

`share_access_logs.share_id` becomes nullable with `ON DELETE SET NULL` and a new indexed column `share_ref` holds the
SHA-256 (hex) of the share id. Deleting a share — or a user, whose shares are still deleted with them — no longer
deletes its read history. `ShareAccessLog::getShare()` returns `?SecureShare`: code that reads it must handle null.

Prefer `php bin/console doctrine:migrations:diff` (it uses your table prefix and constraint names). The statements
below are for the default `table_prefix` (`yopass_`); the foreign key / index names are Doctrine's for that table name
(`FK_558A5CBE2AE63FDB`, `IDX_558A5CBE2AE63FDB`) — check yours with `SHOW CREATE TABLE` / `\d`. Run the backfill
**before** any share is deleted on 1.16, so the rows of shares deleted later keep their reference.

MySQL 8 / MariaDB:

```sql
ALTER TABLE yopass_share_access_logs DROP FOREIGN KEY FK_558A5CBE2AE63FDB;
ALTER TABLE yopass_share_access_logs ADD share_ref CHAR(64) DEFAULT NULL, CHANGE share_id share_id VARCHAR(36) DEFAULT NULL;
ALTER TABLE yopass_share_access_logs ADD CONSTRAINT FK_558A5CBE2AE63FDB FOREIGN KEY (share_id) REFERENCES yopass_secure_shares (id) ON DELETE SET NULL;
CREATE INDEX yopass_share_access_logs_share_ref_idx ON yopass_share_access_logs (share_ref);
UPDATE yopass_share_access_logs SET share_ref = SHA2(share_id, 256) WHERE share_ref IS NULL AND share_id IS NOT NULL;
```

PostgreSQL (11+):

```sql
ALTER TABLE yopass_share_access_logs DROP CONSTRAINT FK_558A5CBE2AE63FDB;
ALTER TABLE yopass_share_access_logs ADD share_ref CHAR(64) DEFAULT NULL;
ALTER TABLE yopass_share_access_logs ALTER share_id DROP NOT NULL;
ALTER TABLE yopass_share_access_logs ADD CONSTRAINT FK_558A5CBE2AE63FDB FOREIGN KEY (share_id) REFERENCES yopass_secure_shares (id) ON DELETE SET NULL NOT DEFERRABLE;
CREATE INDEX yopass_share_access_logs_share_ref_idx ON yopass_share_access_logs (share_ref);
UPDATE yopass_share_access_logs SET share_ref = encode(sha256(share_id::bytea), 'hex') WHERE share_ref IS NULL AND share_id IS NOT NULL;
```

SQLite (a foreign key change rebuilds the table):

```sql
PRAGMA foreign_keys = OFF;
BEGIN;
CREATE TEMPORARY TABLE __temp__yopass_share_access_logs AS SELECT accessed_at, id, read_number, ip_address, user_agent, share_id FROM yopass_share_access_logs;
DROP TABLE yopass_share_access_logs;
CREATE TABLE yopass_share_access_logs (accessed_at DATETIME NOT NULL, id VARCHAR(36) NOT NULL, read_number INTEGER NOT NULL, ip_address VARCHAR(45) DEFAULT NULL, user_agent VARCHAR(512) DEFAULT NULL, share_id VARCHAR(36) DEFAULT NULL, share_ref CHAR(64) DEFAULT NULL, PRIMARY KEY (id), CONSTRAINT FK_558A5CBE2AE63FDB FOREIGN KEY (share_id) REFERENCES yopass_secure_shares (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE);
INSERT INTO yopass_share_access_logs (accessed_at, id, read_number, ip_address, user_agent, share_id) SELECT accessed_at, id, read_number, ip_address, user_agent, share_id FROM __temp__yopass_share_access_logs;
DROP TABLE __temp__yopass_share_access_logs;
CREATE INDEX IDX_558A5CBE2AE63FDB ON yopass_share_access_logs (share_id);
CREATE INDEX yopass_share_access_logs_share_ref_idx ON yopass_share_access_logs (share_ref);
COMMIT;
PRAGMA foreign_keys = ON;
```

SQLite has no SHA-256 function: backfill `share_ref` once from PHP (for example in the migration's `postUp()`):

```php
foreach ($connection->fetchAllAssociative('SELECT id, share_id FROM yopass_share_access_logs WHERE share_ref IS NULL AND share_id IS NOT NULL') as $row) {
    $connection->update('yopass_share_access_logs', ['share_ref' => hash('sha256', $row['share_id'])], ['id' => $row['id']]);
}
```

Rows of shares deleted **before** the upgrade are already gone (1.15 cascaded them). SQLite applies `ON DELETE`
actions only with `PRAGMA foreign_keys = ON` on the connection.

### Other changes

- **Security user that is no Doctrine entity:** it works now when it exposes the persisted user's id through
  `getId()`; otherwise alias `Nowo\YopassBundle\Creator\CreatorReferenceResolverInterface` to your own resolver
  ([USAGE](USAGE.md#using-it-from-a-ddd--hexagonal-application)).
- **Event listeners:** prefer the new scalar getters (`getCreatorId()`, `getRevokedById()`…) over casting the user
  objects.
- **Custom repositories:** implement `MaxReadsRaisingShareRepositoryInterface` to make the max-reads raise atomic;
  without it `ShareExtender` saves the share as before.
- **MongoDB:** `readsLeft` is now written as an increment; no data change is needed.

## To 1.15.1

From **1.15.0**:

```bash
composer update nowo-tech/yopass-bundle
```

Target **1.15.1**. Nothing to change in your configuration.

- **MongoDB driver:** shares now load with their stored `createdAt` / `revokedAt`, and saving a share keeps its
  remaining reads and its first revocation date. Shares that were extended on an earlier version keep the reads that
  version gave back: if that matters, revoke them (or check `readsLeft` against your own access log). Hosts that set
  `resolve_target_documents` for `UserInterface` only to make loading work can keep it or drop it.
- **Custom repositories:** rebuild loaded shares with `SecureShare::reconstitute()` rather than the constructor and
  setters, so dates and read counts stay as stored.

## To 1.15.0

From **1.14.1**:

```bash
composer update nowo-tech/yopass-bundle
```

To keep shares for good, set `shares.retention.enabled: false` rather than a huge `max_age`. A translator that knows the retention keys but does not format ICU prints the raw message: use Symfony's ICU formatter, or define the key as plain text.

The constraint becomes `nowo-tech/ui-kit-bundle ^2.35`: Extend and Revoke use kinds that UiKit adds in 2.35. No
configuration change.

### Retention: a cutoff not in the past is refused

**Behaviour change: the container can fail to build.** With retention enabled, `shares.retention.max_age` must now put
the cutoff in the past. These values used to be accepted, and each purge then deleted every share of its scope, live ones
included:

| `max_age` | Cutoff on 2026-11-06 | Now |
| --- | --- | --- |
| `-14 days` | 2026-11-20 | refused when the container is built |
| `1 month ago` | 2026-12-06 | refused when the container is built |
| `1 month 2 days ago` | 2026-12-04 | refused when the container is built |
| `0 days` | the current moment | refused when the container is built |
| `1.5 days` | 2026-11-11 (PHP reads it as plus 5 days) | refused when the container is built |
| `100000 years` | a negative year: nothing deleted, the purge throws on MySQL and a create answers 500 with the share saved | refused when the container is built |

The error reads `The "shares.retention.max_age" value must be a valid PHP relative datetime modifier that puts the cutoff
in the past and after the year 1000…`. To fix it, write the age as a positive duration, such as `14 days`. `shares.retention.enabled: false` does
not read the value. Ordinary durations such as `14 days` or `1 month` are not affected.

The check runs when the container is built, not on every boot. `cache:clear` in production fails with exit 1 and leaves
the existing cache serving, but a host that builds its cache on the first request has no application until the value is
fixed. A value that depends on the date, such as `1 month -30 days`, passes the build on some dates and fails it on
others (it passes on 2026-11-06 and fails on 2026-12-06).

The purge has the same guard, for a value that reaches it another way or that depends on the date. It deletes nothing and
logs an error through the bundle's logger. The purge command then prints an error and exits with a failure code; on the
create path the error is only logged.

### Retention: every term of `max_age` counts (it deletes secrets)

Only hosts with **several terms** in `shares.retention.max_age` are affected. Check yours before you update, because the
next purge uses the new cutoff. Single-term values (`14 days`, `+14 days`, `1 month`) give the same cutoff as before.

| `max_age` | Cutoff before (on 2026-11-06) | Cutoff now | Effect |
| --- | --- | --- | --- |
| `1 month 2 days` | one month back, two days forward: 2026-10-08 | one month and two days back: 2026-10-04 | shares live 4 days longer |
| `+1 month +2 days` | 2026-10-08 | 2026-10-04 | shares live 4 days longer |
| `1 month -2 days` | 2026-10-04 | one month back, two days forward: 2026-10-08 | **shares are deleted 4 days sooner** |
| `1 year -1 month` | 2025-10-06 | 2025-12-06 | **shares are deleted 2 months sooner** |
| `1 month -30 days` | 2026-09-06 | 2026-11-05 | **61 days of retention become 1 day** |

A later term with a minus now shortens the retention, so the cutoff moves forward by twice that term. Check any value
with a minus before you update: the shares it now reaches are deleted on the next purge and cannot be recovered.

Spaces, tabs, line breaks, no-break spaces and commas all separate terms, so a YAML block scalar reads the same.

A modifier with anything other than `<N> <unit>` terms keeps the old reading: a single `-` in front. Words can delete far
more than they read: `0 days midnight` deletes everything not created today, and `14 days yesterday` keeps one day. Each
purge with such a value logs a `warning`; refusing them waits for a major version. Use `<N> <unit>` terms only.

### Manage page

For a host that changes nothing:

| Where | Before | After |
| --- | --- | --- |
| View (row) | `variant: primary`: `nowo-ui-btn--primary`, slot `action_primary` | no variant: `nowo-ui-btn--secondary`, slot `action_neutral`. Same kind, label, hooks |
| New share (header and empty state, dialog mode) | `nowo-ui-action--create`, label only | `nowo-ui-action--share`, `share` icon + label. Still primary; same `data-testid` and dialog |
| Delete all (header) | label only | `delete` icon + label. Same confirm dialog, POST and CSRF form |
| Extend (row) | kind `restore`, `nowo-ui-action--restore`, restore icon | kind `extend`, `nowo-ui-action--extend`, its own icon. Same label, hooks, preview dialog |
| Revoke (row) | kind `cancel`, `nowo-ui-action--cancel`, close icon | kind `revoke`, `nowo-ui-action--revoke`, its own icon. Same label, confirm dialog, POST and CSRF form |
| Delete (row) | kind `delete` | unchanged |
| Retention notice, `max_age: 14 days` | `14 days` in every locale | translated: `14 días`, `14 jours`, `14 Tage`… |
| Retention notice, `max_age: +14 days` or `1 days` | printed as written | `14 days`, `1 day` |
| Retention notice, any other modifier, e.g. `1 month 2 days` | printed as written | `yopass.list.retention_notice_unspecified`, no duration |

Row actions follow `nowo_ui_kit.row_actions_display` as before: `text` shows no icon. With `icon_set: none`, the header
actions stay text.

To check on your side:

- Selectors on the manage page: `.nowo-ui-action--create` becomes `.nowo-ui-action--share`, `--restore` becomes
  `--extend`, `--cancel` becomes `--revoke`. The Share created page keeps kind `create`.
- A theme that painted View through `action_primary` now reads `action_neutral` for it.
- With `icon_set: ux_icon` and no `nowo_ui_kit.action_icons` entry for these kinds, UiKit asks UX Icons for `bi:share`,
  `bi:trash` (header), and for `bi:calendar-plus`, `bi:person-x` (rows, when the display shows icons). They must be
  available locally or through Iconify: a host with `ignore_not_found: false` and neither fails the page.
- An override of `yopass.list.retention_notice` keeps working: `%max_age%` is now the translated duration. Translate
  `yopass.list.retention_notice_unspecified` too if you add a locale, plus the `yopass.list.retention_duration.*`
  ICU messages in `NowoYopassBundle+intl-icu.<locale>.yaml`.
- A translator of your own that does not know `yopass.list.retention_duration.<unit>` gets the notice without a
  duration.
- With `ux:icons:lock`, import these by name, because they come from the kit's map:
  `bin/console ux:icons:import bi:share bi:trash bi:calendar-plus bi:person-x`.
- ICU messages need `ext-intl` or `symfony/polyfill-intl-messageformatter`. Without either, the notice has no duration.

## To 1.14.1

From **1.14.0**: `composer update nowo-tech/yopass-bundle`. No configuration change; the constraint stays
`nowo-tech/ui-kit-bundle ^2.29`.

- **Dialog height** comes from UiKit: update to UiKit **2.31** to get the content height (dialog rule v2); on 2.29 /
  2.30 a dialog with fields keeps the size's height. The bundle sets no height, so `nowo_ui_kit.theme.dialog.height`
  (UiKit 2.31) applies to its dialogs as to every other.
- **Create dialog: Done is now a secondary Close** (one primary per dialog, Beacon §16.6). Overrides of
  `manage/_create_dialog.html.twig` or `_create_form.html.twig` should render it with `btn_secondary` and
  `'yopass.preview.close'|trans`; the `data-testid="yopass-create-done"` / `data-nowo-yopass-create-target="done"` /
  `nowo-yopass-create#done` hooks are unchanged. Tests that look the button up by the text "Done" must use "Close"
  (or the test id).

## To 1.14.0

From **1.13.0**:

```bash
composer update nowo-tech/yopass-bundle nowo-tech/ui-kit-bundle   # ui-kit-bundle ^2.29 is required
php bin/console assets:install
```

- **Visual change, no configuration needed.** Dialogs use the UiKit 2.29 sizes (create: medium; preview: wide) with
  a fixed height and a scrolling body. A host that themed `dialog[data-nowo-yopass-dialog]` sizes should set the UiKit
  tokens instead (`--nowo-dialog-width-md`, `--nowo-dialog-height-md`, `--nowo-dialog-width-wide`,
  `--nowo-dialog-height-wide`).
- **Create dialog markup (overrides of `manage/_create_dialog.html.twig` / `_create_form.html.twig`):** the
  `nowo-yopass-create` controller moved from the form's root `<div>` to a wrapper `<div>` around the `<dialog>`
  (attributes in the new `manage/_create_controller_attrs.html.twig`); Create and Done moved to the dialog footer
  (`form="nowo-yopass-create-dialog-form"`), with a new Cancel. Re-copy a full-file override, or pass
  `controller_root`, `form_id` and `footer_actions` like the bundle template does.
- **Create tabs** are UiKit `tabs` links (`<a href="#" role="tab">`) instead of `<button>`s; selectors on
  `[data-yopass-tab]` keep working. Icons come from `web_ui.icons` (set them to `~` for label only).
- **Extend:** no page reload after a successful extension any more — the dialog updates in place. A host that relied
  on the reload to refresh its list should listen to `YopassEvents::SHARE_EXTENDED` server-side or reload on close.
  An override of `_preview_dialog.html.twig` needs the new targets `extendButton`, `extendPreview` and `extendError`
  (without them Extend works as before, and errors show in the dialog-level error region).
- **Stricter configuration:** `web_ui.icons.*` must match `[prefix:]name` (lowercase letters, digits, single
  hyphens) or be null / `''`, and each `shares.expiration_options.*.interval` must be a valid forward PHP relative
  modifier; an invalid value now fails the container build instead of a page.
- **Translations:** `yopass.extend.current` / `submit` / `expiration_field` / `reads_field` were reworded (7 locales);
  new keys listed in the CHANGELOG.

## To 1.13.0

From **1.12.1** (no breaking change):

```bash
composer update nowo-tech/yopass-bundle
php bin/console cache:clear
```

### One create action per screen

In `web_ui.create_mode: dialog` the header **New share** action now appears only when the list has rows; an empty list
shows it in the empty state only. Hosts that removed the duplicate in a `nowo_ui_page_header` override can drop it.

### The list on a host page

A host page that renders the list (forwarding to the list controller) declares itself:

```yaml
nowo_yopass:
    web_ui:
        list_routes: [app_project_secrets]   # host routes allowed to show the list
```

```php
#[AsEventListener(event: YopassEvents::SHARE_LIST_ROUTE)]
public function __invoke(ShareListRouteEvent $event): void
{
    $project = $event->getRequest()->attributes->get('project'); // set by the host before forwarding
    if (\is_string($project)) {
        $event->setRoute('app_project_secrets', ['id' => $project]); // scalars only
    }
}
```

The pager, the filter form and the redirects after revoke / delete / delete all then use that route. The action forms
carry it as a token signed for the viewer (bound to `getUserIdentifier()`; `kernel.secret` must be set; without it the
redirects keep going to the manage route). Hosts that rewrote the bundle's redirects (a "return" subscriber or session trick) can drop it.

### Preview dialog layout and stylesheet

The manage page now links `css/yopass.css` (asset package `nowo_yopass`) in the `nowo_ui_styles` block: run
`php bin/console assets:install` (or your asset pipeline). Your admin layout must render the canonical
`nowo_ui_styles` block (the UiKit layouts and bridge do). The file only lays out the bundle's `nowo-yopass-*` hooks with
UiKit tokens and is CSP-safe (`style-src 'self'`).

`manage/_preview_dialog.html.twig` was restructured (badge in the title, input groups, copy toast, extend grid). An
override of it should start again from the 1.13 partial; the Stimulus targets are unchanged, plus the optional
`unlock` and `outputPanel` targets and the `copyOutput` action. Wording changed: `yopass.preview.key_help`; new key
`yopass.link.copied`.

### Security headers on every route

Every bundle route now sends `Cache-Control: no-store, private`, `Referrer-Policy: no-referrer`,
`X-Robots-Tag: noindex, nofollow`, `X-Frame-Options: DENY` and CSP `frame-ancestors 'none'` (appended to your
`Content-Security-Policy` when it has no `frame-ancestors`, or sent as the only directive when there is no policy).
Hosts that added these headers themselves (e.g. a response subscriber for the secrets pages) can remove that code. To
keep your own headers instead: `nowo_yopass.security_headers.enabled: false`.

### Retention: no purge on GET, new indexes (migration)

- The manage list no longer deletes old shares while rendering. With `shares.retention.enabled`, old shares are removed
  when the user creates a share (their own) and by `php bin/console nowo:yopass:purge-old-shares` (all shares):
  **schedule the command** (cron, Symfony Scheduler) if you relied on the list visit.
- New indexes on the shares table: `created_at` (retention purge) and `expires_at`. Doctrine ORM:

  ```bash
  php bin/console make:migration      # or doctrine:migrations:diff
  # CREATE INDEX <table>_created_at_idx ON <table> (created_at);
  # CREATE INDEX <table>_expires_at_idx ON <table> (expires_at);
  php bin/console doctrine:migrations:migrate
  ```

  `<table>` is your `table_prefix` + `secure_shares` (default `yopass_secure_shares`). MongoDB: run
  `php bin/console doctrine:mongodb:schema:update` (indexes on `createdAt` / `expiresAt`).

### Host list filters

Add filter fields instead of overriding `nowo_ui_list_filters`:

```php
#[AsEventListener(event: YopassEvents::SHARE_LIST_FILTERS)]
public function addFilters(ShareListFiltersEvent $event): void
{
    $event->getFormBuilder()->add('sharedWith', ChoiceType::class, ['required' => false, 'choices' => $this->audiences()]);
}

#[AsEventListener(event: YopassEvents::SHARE_LIST_QUERY)]
public function query(ShareListQueryEvent $event): void
{
    $sharedWith = $event->getFilters()['sharedWith'] ?? null;
    // … $event->overrideList($shares, $total) for that audience and page
}
```

The filter values are user input: validate them (prefer `ChoiceType`), bind them as query parameters, and return
from `overrideList()` only shares the viewer may see (`overrideList()` skips `CreatorSubjectGuard`).

## To 1.12.1

From **1.12.0**:

```bash
composer update nowo-tech/yopass-bundle
```

## To 1.12.0

From **1.11.0** (no breaking change with the default configuration):

```bash
composer update nowo-tech/yopass-bundle
php bin/console assets:install
php bin/console cache:clear
```

`js/yopass.js` changed: run `assets:install` (or your asset pipeline) so the browser gets the new controllers.

### Create in a dialog (opt-in)

```yaml
nowo_yopass:
    web_ui:
        create_mode: dialog   # default: page (1.11 behaviour)
```

- The create card disappears; **New share** (header and empty state) opens the create dialog. The result (links, key,
  copy buttons) is shown inside the dialog; **Done** (or any close) wipes the form, the result and the key, then
  reloads the page. To refresh differently, listen to `nowo-yopass-create:created` (bubbling, cancelable,
  `detail.id`, `null` when the dialog was closed while the request was in flight) and call `event.preventDefault()`.
- **Fetch metadata in both modes:** a create POST whose `Sec-Fetch-Site` header is present and not `same-origin` is
  refused (JSON: `403 {error: CROSS_SITE}`; page mode: 403). Browsers send `same-origin` for the bundle's own forms.
- **CSP:** the dialog posts with a same-origin `fetch`: `connect-src 'self'` (or a `default-src 'self'` fallback) must
  allow it. Nothing else changes (same script, same nonce hook, same `'wasm-unsafe-eval'` routes).
- **JSON endpoint:** `POST` on the create route with `Accept: application/json` answers `201` / `422` / `403` JSON
  (see [Configuration — Create mode](CONFIGURATION.md#create-mode)). Host code calling the route with that header now
  gets JSON instead of a redirect.
- Wording: `yopass.create.open` (New share) and `yopass.create.done` (Done) are new keys; override them in your
  `NowoYopassBundle` catalogue if needed.

### Per-row actions, revoke / extend events, host columns

- **Row actions follow `SHARE_ACCESS_CHECK`.** View / Extend / Revoke / Delete are now built per row through
  `ShareAccessGuard::canManage()` (`Preview`, `Extend`, `Revoke`, `Delete`). A listener that grants only `Preview`
  on someone else's share no longer shows Extend / Revoke / Delete on that row (they answered 404 before). With the
  default creator-only rule nothing visible changes.
- **"Delete all"** is shown only when the viewer owns shares. Hosts that override or re-scope the list can report the
  count with `ShareListQueryEvent::setOwnTotal()`; otherwise the bundle counts the viewer's shares (one extra
  `countByCreator()` when the list is overridden).
- **New events:** `YopassEvents::SHARE_REVOKED` (`ShareRevokedEvent::getRevokedBy()`) and
  `YopassEvents::SHARE_EXTENDED` (`ShareExtendedEvent`, old / new limits) for audit trails; metadata only.
- **Host columns:** listen to `YopassEvents::SHARE_LIST_COLUMNS` and `addColumn(new ShareListColumn('createdBy',
  new Label('secrets.created_by', 'messages'), fn (SecureShare $s) => $names[$s->getId()] ?? null, 2))` instead of
  overriding `nowo_ui_list_head` / `nowo_ui_list_row`. Values are plain text (escaped).
- **Created page:** it reads the key from the creator's `sessionStorage`; do not grant `ShareAccessAction::View` on it to
  other users (they would only see "key unavailable").
- **Retention:** `shares.retention` purges the viewer's own old shares when the list opens; shares of others shown to
  the viewer are purged by `nowo:yopass:purge-old-shares` (schedule it).

### Template overrides

The create form moved to `manage/_create_form.html.twig`, and its `nowo-yopass-create` controller now sits on the
wrapping `<div class="nowo-yopass-create__root">` (it was on the `<form>`). An override of `_create_panel.html.twig`
that still renders the 1.11 form markup keeps working in page mode. Dialog mode needs the bundle's
`_create_form.html.twig` (or an override of it that keeps the `result*` targets). The type switch is rendered only
when file shares are enabled.

## To 1.11.0

From **1.10.1** (no breaking change; every new constructor argument is optional):

```bash
composer update nowo-tech/yopass-bundle
php bin/console cache:clear
```

### Access log table no longer mapped when disabled

With `nowo_yopass.access_log.enabled: false` (and with the MongoDB / custom non-relational backends, which always
disable it) the `Nowo\YopassBundle\Entity\ShareAccessLog` entity is now excluded from the Doctrine ORM mapping
(conditional mapping through `AccessLogMappingPass`). New installs no longer get an empty
`<table_prefix>_share_access_logs` table.

If the table already exists, the next `make:migration` / `doctrine:schema:update --dump-sql` proposes
`DROP TABLE <table_prefix>_share_access_logs`. **Do not apply it blindly:** if the access log was **ever enabled**
(it is the default) the table holds the access history recorded until then (time, read number, client IP and user
agent of every link open), and dropping it deletes that history for good. To keep it, exclude the table from the
schema diff, e.g.:

```yaml
# config/packages/doctrine.yaml
doctrine:
    dbal:
        schema_filter: ~^(?!yopass_share_access_logs$)~   # adapt to your table_prefix
```

Apply the `DROP TABLE` only when you are sure the history is not needed (or the table is empty). Nothing changes when
the access log is enabled.

### CSP: nonce and wasm-unsafe-eval

- `yopass.js` now carries the CSP nonce when the host sets the request attribute `csp_nonce` (same hook as the UiKit
  layouts). Hosts with a nonce-based `script-src` (`'strict-dynamic'`) need nothing else; without a nonce the tag is
  unchanged.
- libsodium compiles WebAssembly: the three pages that load `yopass.js` need `'wasm-unsafe-eval'` in `script-src`.
  Add it only on the route names in the `nowo_yopass.csp.wasm_routes` parameter (by default `nowo_yopass_index`,
  `nowo_yopass_created`, `nowo_yopass_public_share`; renamed routes are followed), or opt in to
  `nowo_yopass.csp.wasm_unsafe_eval: true` to let the bundle append it to your existing policy on those routes. See
  [Configuration — Content-Security-Policy](CONFIGURATION.md#content-security-policy).

### New events

- `YopassEvents::SHARE_CREATED`, `SHARE_DELETED`, `SHARES_BULK_DELETED`: audit / notification hooks with metadata
  only (never ciphertext, keys, passwords or plaintext).
- `YopassEvents::SHARE_DELETE_ALL`: take over (tenant / team scope with your own query + `markHandled()`) or veto
  the manage "delete all". Hosts that replaced the `nowo_yopass_delete_all` route to scope it can drop the override
  and listen to this event instead. `setSubject()` only accepts the viewer or another `nowo_yopass.user_class`
  instance; any other object throws a `LogicException` before anything is removed (a tenant entity would otherwise be
  matched by id against user ids). Veto **before** handling: `veto()` after `markHandled()` is ignored and logged.
- **Behaviour change for `ShareListQueryEvent::setListSubject()`:** a subject that is neither the viewer nor a
  `nowo_yopass.user_class` instance now throws a `LogicException` unless the listener also calls `overrideList()`.
  Up to 1.10 such a subject (team / tenant entity) was silently matched by its id against creator ids. A custom
  `ShareRepositoryInterface` that understood team subjects must now be fed through `overrideList()`.
- `ShareListQueryEvent` exposes `getPage()` / `getPageSize()` / `getOffset()` / `isPaginated()`; `overrideList()`
  listeners should return only the requested page when paginated.

### Translation wording

Spanish (and German, Italian, Portuguese, Dutch, French) wording changed ("share" → "secreto", "Freigabe", …). Hosts
overriding these keys in their own `NowoYopassBundle.<locale>` catalogue keep their values. New key:
`yopass.error.delete_all_denied`.

## To 1.10.1

From **1.10.0**:

```bash
composer update nowo-tech/yopass-bundle
```

No action needed when you import the `nowo_yopass` route loader (`resource: .`, `type: nowo_yopass`, the documented setup). If on Symfony >= 7.3 the share pages answered without that import (through the default `controllers: { resource: routing.controllers }` of `config/routes.yaml`), they are gone now: import the loader (see [INSTALLATION](INSTALLATION.md)).

## To 1.10.0

From **1.9.0**:

```bash
composer update nowo-tech/yopass-bundle
```

```bash
composer update nowo-tech/yopass-bundle nowo-tech/ui-kit-bundle --with-dependencies
php bin/console assets:install public
php bin/console cache:clear
```

### Template contract (UiKit page contract, REQ-UI-003)

The pages render inside the **UiKit layouts** and the **UiKit theme**, configured once for every Nowo bundle:

```yaml
nowo_ui_kit:
    css_framework: bootstrap5            # was nowo_yopass.web_ui.css_framework (default tabler)
    icon_set: bootstrap-icons            # was nowo_yopass.web_ui.icon_set (default tabler-icons)
    layouts:
        admin: 'layouts/admin.html.twig' # renders the canonical nowo_ui_* blocks (extend @NowoUiKit/layout/admin.html.twig or use @NowoUiKit/layout/_bridge.html.twig)
        guest: 'layouts/guest.html.twig' # the public reveal page
twig:
    form_themes: ['bootstrap_5_layout.html.twig']   # the field classes now come from your form theme
```

| 1.9 | 1.10 |
| --- | --- |
| Pages extend `nowo_yopass_layout_template` (default `@NowoYopassBundle/layout.html.twig`, Tabler from a CDN) and fill `title` / `body` / `stylesheets` / `javascripts` | `manage/index.html.twig` extends the UiKit **list** scaffold, `manage/created.html.twig` the **show** scaffold; canonical blocks `nowo_ui_document_title`, `nowo_ui_page_header`, `nowo_ui_flashes`, `nowo_ui_content`, `nowo_ui_modals`, `nowo_ui_scripts` |
| `public/reveal.html.twig`: standalone `<html>` with Tabler from a CDN | unique page on `nowo_ui_kit.layouts.guest` (or `web_ui.public_layout_template`) |
| `layout.html.twig` | **removed** — the value `@NowoYopassBundle/layout.html.twig` maps to null (UiKit layout); load your CSS framework in your layout |
| `_action_icons.html.twig` macro | **removed** — row actions are UiKit `Action`s (`row_actions_display` / `icon_set` from `nowo_ui_kit`) |
| Bootstrap `div.modal` preview, `window.confirm()` on revoke / delete | native `<dialog>` (UiKit `dialog` partial) and the UiKit confirm `<dialog>`; the layout must load the UiKit runtime scripts (`{{ include(nowo_ui_partial('scripts')) }}`, done by the UiKit layouts) |
| Framework classes in markup / form types (`btn`, `card`, `alert`, `form-control`, `d-none`, …) | theme slots + `nowo-ui-*` / `nowo-yopass-*` hooks; `hidden` attribute; FormKit profile `yopass` sets only `nowo-ui-input` |

**Security:** the reveal page now renders inside your guest layout. That layout (or `web_ui.public_layout_template`)
must **not load third-party scripts** (analytics, tag manager, session replay, chat widgets): they could read the
decryption key and the decrypted secret. Point `web_ui.public_layout_template` at a dedicated minimal layout if your
site-wide guest layout carries them. The reveal and "share created" pages now send `Cache-Control: no-store, private`
and `Referrer-Policy: no-referrer`. See [Usage — layout security](USAGE.md#public-reveal-page-layout-security).

- **Host layout still a 1.x layout?** If `web_ui.layout_template` points at a layout that renders `body` (e.g. your
  `base.html.twig` or `@NowoYopassBundle/layout_integrate_host.html.twig`), the pages keep rendering through the
  deprecated `@NowoYopassBundle/_legacy_layout.html.twig` bridge (a deprecation is logged). Move the layout to
  `nowo_ui_kit.layouts.admin` and set `web_ui.layout_template` back to null before 2.0.
- **Template overrides** of `manage/index.html.twig`, `manage/created.html.twig` or `public/reveal.html.twig` written
  for 1.x must be redone: prefer theming UiKit (`nowo_ui_kit.theme`, scaffolds under
  `templates/bundles/NowoUiKitBundle/page/`), or `web_ui.templates.<page>` with a thin
  `{% extends '@!NowoYopassBundle/...' %}` overriding one data block (`nowo_ui_list_row`, `nowo_ui_show_sections`,
  `nowo_ui_content`). Pages, view models and data blocks: [Templates](TEMPLATES.md).
- **Controller wiring** (only if you decorate or instantiate the controllers yourself): `ShareManageController` and
  `PublicShareController` take `Nowo\YopassBundle\Ui\YopassPageFactory` instead of the `$templates` array.
- **Security is unchanged**: one-click links keep the key in the URL fragment, legacy `?decrypt_key=` links are still
  redirected (`303`), the manage routes are registered only with `web_ui.enabled`, and the browser crypto still uses
  libsodium sumo.

### Configuration keys

Old keys keep working in 1.x (deprecation notices) and are removed in 2.0; the canonical key wins when both are set.

| Deprecated | Use |
| --- | --- |
| `route_prefix` | `web_ui.path_prefix` |
| `templates.layout` | `web_ui.layout_template` (null = `nowo_ui_kit.layouts.admin`) |
| `templates.manage` / `templates.created` / `templates.public` | `web_ui.templates.manage` / `.created` / `.public` |
| `security.admin_roles` / `create_roles` / `list_roles` / `revoke_roles` | `security.roles.admin` / `.create` / `.list` / `.revoke` |
| `web_ui.css_framework` / `web_ui.icon_set` | `nowo_ui_kit.css_framework` / `nowo_ui_kit.icon_set` (copied there while set) |
| Twig globals `nowo_yopass_layout_template`, `nowo_yopass_css_framework`, `nowo_yopass_icon_set` | `nowo_ui_layout`, `nowo_ui_kit_css_framework`, `nowo_ui_kit_icon_set` |

New: `web_ui.public_layout_template` (null = `nowo_ui_kit.layouts.guest`). With the built-in role checker and the Web
UI on, the container now refuses to compile when **every** role list is empty (nobody could open the manage UI).

## To 1.9.0

From **1.8.0**:

```bash
composer update nowo-tech/yopass-bundle
```

From **1.8.0**:

```bash
composer update nowo-tech/yopass-bundle
php bin/console assets:install
```

`src/Resources/public/js/yopass.js` changed (fragment links, libsodium sumo build): install the assets again and purge any CDN / HTTP cache that serves `/bundles/yopass/js/yopass.js`.

### Remove the recipe `APP_SECRET` and rotate it (security)

The Flex recipes up to this release appended this block to `.env` (or `.env.dist`):

```dotenv
###> nowo-tech/yopass-bundle ###
APP_SECRET=ChangeMeInProduction
###< nowo-tech/yopass-bundle ###
```

Dotenv keeps the last definition, so that public value could replace your own `APP_SECRET`.

1. Delete the `###> nowo-tech/yopass-bundle ###` block (or at least its `APP_SECRET` line) from `.env` / `.env.dist`. Also check `.env.local.php` (`composer dump-env`) and any image built from those files.
2. If the deployed `kernel.secret` was ever `ChangeMeInProduction`, **rotate** `APP_SECRET`: set a new random value (`php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'`) in the real environment or the secrets vault (`php bin/console secrets:set APP_SECRET`), then redeploy. Remember-me cookies, login links and signed URLs issued with the old secret stop validating; users sign in again.
3. Yopass itself never reads `APP_SECRET`.

### One-click links: key in the URL fragment, embed options honoured (security)

Up to 1.8.0 `sharing.allow_embed_in_url` and `sharing.default_embed_in_url` were ignored: the "share created" page always offered a `/share/{id}?decrypt_key=…` link, so keys reached the server (access logs, router log, APM).

- New one-click links are `/share/{id}#decrypt_key=…`. The fragment is never sent to the server. The reveal page reads it and removes it from the address bar.
- **Old links still work.** A `GET /share/{id}?decrypt_key=…` (or legacy `?key=` / `?password=`) is redirected (`303`) to `/share/{id}#decrypt_key=…` before routing (`ShareKeyQueryRedirectListener`), so the application never logs or renders it. The web server / reverse proxy in front of the app may still have logged the first request of an old link: treat those logs as sensitive, or rotate (recreate) shares sent with old one-click links.
- `sharing.allow_embed_in_url: false` now really hides the one-click link: the created page shows the short link and the key (send them on separate channels), and the manage preview shows the public link without the key. Default stays `true`.
- `sharing.default_embed_in_url: true` lists the one-click link first on the created page; with the default `false` it comes after the short link and the key.
- If you override `@NowoYopassBundle/manage/created.html.twig`: the `links_form.oneClickLink` child exists only when `allow_embed_in_url` is `true`. Guard it with `{% if links_form.oneClickLink is defined %}` and pass `data-nowo-yopass-created-allow-embed-in-url-value` like the bundle template (without it the controller never fills the one-click field). If you override `manage/index.html.twig`, add `data-nowo-yopass-manage-preview-allow-embed-in-url-value="{{ sharing_options.allow_embed_in_url ? 'true' : 'false' }}"` to the preview controller element to keep keys in preview links.
- If something else in your stack builds links with `?decrypt_key=` (a custom integration, e-mails), switch it to `#decrypt_key=` (URL-encoded value).

### Password mode, Web UI flag

- Password-protected shares now work in the browser (`libsodium-wrappers-sumo`). If you build `yopass.js` yourself from `src/Resources/assets`, replace `libsodium-wrappers` with `libsodium-wrappers-sumo@^0.8.4`. The shipped bundle grows from about 490 KiB to about 590 KiB.
- `web_ui.enabled: false` now leaves only the public routes registered (`/share/{id}`, `/share/{id}/consume`). Before, the manage routes stayed reachable. If you relied on them with the Web UI disabled, enable the Web UI again (its CSRF / SecurityBundle compile checks then apply).

## To 1.8.0

From **1.7.0**:

```bash
composer update nowo-tech/yopass-bundle
```

### Clock-aware share creation and public rate limiting

No action is required for most hosts.

- `Nowo\YopassBundle\Service\ShareCreator::__construct()` gains an optional third argument `?Psr\Clock\ClockInterface $clock = null`, and `Nowo\YopassBundle\Security\PublicEndpointRateLimiter::__construct()` an optional fifth one. Both are wired automatically (framework `clock` service when `symfony/clock` is enabled; otherwise the system clock). If you instantiate or decorate these services yourself, existing calls keep working.
- `ShareCreateData::resolveExpiresAt(array $expirationOptions, ?DateTimeImmutable $now = null)` — the new parameter is optional; omitting it keeps the previous “relative to now” behaviour.
- If your application replaces the `clock` service (for example `MockClock` in functional tests), new share expiration dates and the public rate-limit window now follow that clock, like share extension, retrieval and retention already did.
- Demo only: `demo/symfony8` no longer defines the Flex PostgreSQL `database` service. If you ran the demo before, remove the orphan container/volume with `docker compose down --remove-orphans` and `docker volume rm yopass-bundle-demo-symfony-8_database_data` (if present).

## To 1.7.0

From **1.6.0**:

```bash
composer update nowo-tech/yopass-bundle
```

### Manage Web UI requires form CSRF protection at compile time

`symfony/security-csrf` is now required (`composer update nowo-tech/yopass-bundle` installs it). With `web_ui.enabled: true` the container no longer compiles without form CSRF protection (`LogicException`: "requires CSRF protection"). Standard Flex hosts (`framework.csrf_protection` enabled, `framework.form.csrf_protection` not disabled) need no change. Otherwise enable `framework.csrf_protection: true` — also in the `test` environment of functional suites that enable the manage UI — or set `web_ui.enabled: false`.

## To 1.6.0

From **1.5.5**:

```bash
composer update nowo-tech/yopass-bundle
```

### Forms rendered through Form Types (REQ-TWIG-005)

The controllers always pass these new variables; **if you override a template**, replace its raw controls with `form_start` / the child loop / `form_end` on them (see [USAGE — Forms in templates](USAGE.md#forms-in-templates-req-twig-005)):

| Template | New variable(s) | Replaces |
| -------- | --------------- | -------- |
| `manage/index.html.twig` | `create_form.secret`, `create_form.file`, `create_form.encryptionMode`, `create_form.customPassword` | raw `<textarea id="yopass-secret">`, `<input type="file" id="yopass-file">`, `yopass-encryption-mode` radios, `<input id="yopass-custom-password">` |
| `manage/index.html.twig` | `revoke_forms[share.id]`, `delete_forms[share.id]`, `delete_all_form` | hand-rolled `<form>` + `_token` |
| `manage/index.html.twig` | `preview_form` | preview password / key / public link inputs and the extend selects |
| `manage/created.html.twig` | `links_form` | read-only one-click link / short link / key inputs |
| `public/reveal.html.twig` | `reveal_form` | `share-password` / `share-key` inputs |

Ids, `data-nowo-yopass-*` targets and posted field names are unchanged, so the bundled JavaScript works with old and new markup. Because `create_form` now has extra children, an override that renders `create_form` with the child loop but without the browser-only controls would render them twice — render them explicitly (as the shipped template does) before the loop. `ShareCreateType` has two new options, `allow_custom_password` (default `true`) and `default_encryption` (default `auto`), passed by `ShareManageController` from `nowo_yopass.sharing`.

## To 1.5.5

From **1.5.4**:

```bash
composer update nowo-tech/yopass-bundle
```

## To 1.5.4

From **1.5.3**:

```bash
composer update nowo-tech/yopass-bundle
```

## To 1.5.3

From **1.5.2**:

```bash
composer update nowo-tech/yopass-bundle
```

## To 1.5.2

From **1.5.1**:

```bash
composer update nowo-tech/yopass-bundle
```

## To 1.5.1

From **1.5.0** — Vitest 4 (dev); threat model documents payloadKind validation

```bash
composer update nowo-tech/yopass-bundle
```

- No breaking changes. No application upgrade steps.

## To 1.5.0

From **1.4.9** — share links generated via the router, payloadKind validated.

```bash
composer update nowo-tech/yopass-bundle
```

- Share links are now generated by the router, so they include `route_prefix`, route placeholders (e.g. `{_locale}`) and the app base path; links change for apps using those.
- A create form submitted with a `payloadKind` other than `text` or `file` is rejected.

## To 1.4.9

From **1.4.8** — dependency refresh and repository maintenance.

```bash
composer update nowo-tech/yopass-bundle
```

- No breaking changes. No application upgrade steps.

## To 1.4.8

From **1.4.7** — public share rate limiting fix and dependency refresh. No breaking changes.

```bash
composer update nowo-tech/yopass-bundle
php bin/console cache:clear
```

- `public_rate_limit` (enabled by default: 60 requests / 60 s per client IP on `/share/*` show and consume) is now **effectively enforced** when `cache.app` exists. Previously the limiter never received the cache pool and skipped limiting. If legitimate traffic from a shared IP exceeds the limit, raise `public_rate_limit.limit` / `interval_seconds` or set `public_rate_limit.enabled: false`.
- The "cache.app is missing" warning now only fires when the application really has no `cache.app` service.

## To 1.4.7

From **1.4.6** — REQ-CS-008 Igor FrankenPHP worker audit (igor-php require-dev, igor.json, make igor).

```bash
composer update nowo-tech/yopass-bundle
php bin/console cache:clear
```

- No application upgrade steps for require-dev Igor tooling (REQ-CS-008). Consumers do not pull `igor-php/igor-php` transitively.

## From 1.4.5 to 1.4.6

No breaking configuration keys. Behaviour notes (FrankenPHP worker hardening for `FRANKENPHP_RESET_KERNEL` unset/false):

- `DoctrineOrmShareRepository` and `DoctrineOrmShareAccessLogRepository` accept new optional constructor arguments (`?ManagerRegistry $registry`, `?string $managerName`); the bundle wires them automatically from `doctrine`.
- `DoctrineMongoShareRepository` accepts the same optional registry args wired from `doctrine_mongodb`.
- `DoctrineOrmShareRepository::consumeReadIfAvailable()` no longer clears the whole EntityManager. If your code relied on that side effect after opening a public share, clear or refresh your own entities explicitly.
- `find()` always hits the database (one query per call). Custom `ShareRepositoryInterface` implementations should also avoid serving shares from a per-process cache.
- See [`FRANKENPHP-WORKER-AUDIT.md`](FRANKENPHP-WORKER-AUDIT.md) for the full worker audit (forms/model transformers stay request-scoped; FormKit `withBuilder()` restores state in `finally`).

```bash
composer update nowo-tech/yopass-bundle
```

## From 1.4.4 to 1.4.5

No breaking changes. **No application upgrade steps.**

```bash
composer update nowo-tech/yopass-bundle
```

## From 1.4.4 to 1.4.5

No breaking changes. **No application upgrade steps.**

```bash
composer update nowo-tech/yopass-bundle
```

# Upgrading

This document describes how to upgrade between versions of Yopass Bundle.

## 1.4.4 (2026-08-20)

Review Flex `security_nowo_yopass.yaml` (`ROLE_ADMIN` on manage) and keep `sharing.default_embed_in_url: false` in production.

```bash
composer update nowo-tech/yopass-bundle
```

## 1.4.3 (2026-08-19)

No application upgrade steps.

```bash
composer update nowo-tech/yopass-bundle
```

## 1.4.2 (Symfony 8 demos / Hot Reload 1.4)

- No application upgrade steps. **Demos only:** Hot Reload Bundle `^1.4` (FrankenPHP Mercure/`hot_reload`, `dev`/`test`).

## 1.4.1 (2026-08-07)

From **1.4.0** — CI FormKit test wiring + PHPStan cleanup. No host migration.

```bash
composer update nowo-tech/yopass-bundle
```

## 1.4.0 (2026-08-04)

From **1.3.x** — FormKit ^2, UiKit ^1.4, Twig Extra (REQ-TWIG-004), and Twig-CS-Fixer.

```bash
composer update nowo-tech/yopass-bundle
php bin/console cache:clear
php bin/console assets:install
```

### UiKit composition (REQ-UI-001-kit)

Manage/public Twig imports `@NowoUiKitBundle/macros/ui.html.twig` (local `_ui_macros.html.twig` removed; domain icons in `_action_icons.html.twig`). Requires `nowo-tech/ui-kit-bundle` `^1.4`. Extension seeds `nowo_ui_kit` from `web_ui` when the host has not configured UiKit.

### FormKitBundle (admin forms)

Ensure `nowo-tech/form-kit-bundle` ^2.0 is installed (pulled transitively) and `Nowo\FormKitBundle\NowoFormKitBundle` is registered. Form types use profile `yopass` via `#[FormKitConfig]`; the bundle prepends that profile when the host has not defined it.

### Twig Extra Bundle (REQ-TWIG-004)

Hosts that render this bundle's Twig templates must install:

```bash
composer require twig/extra-bundle twig/string-extra
```

and enable `Twig\Extra\TwigExtraBundle\TwigExtraBundle`. Flex recipes usually register it automatically.

### Twig-CS-Fixer (maintainers)

Package maintainers: `composer twig:lint` / `composer twig:fix` use `.twig-cs-fixer.php` over `src/` (and `templates/` when present).

## 1.3.2 (2026-07-29)

Maintainer / QA release. **No configuration or schema changes** for typical consumers.

- PHPStan baseline removed; `ignoreErrors: []` with level-8 fixes in controllers, DI, Doctrine metadata, forms, and Mongo count path.
- `make coverage-check` (99% statements) is part of `release-check`; optional MongoDB ODM repository remains excluded from the PHPUnit source gate.
- Packagist homepage / keywords and SECURITY 12.4.1 SEC-004 row updated.

```bash
composer update nowo-tech/yopass-bundle
```

## 1.3.1 (2026-07-27)

Maintainer / compliance release. **No configuration or schema changes** for typical consumers.

- Services and Doctrine share repositories accept an optional `Psr\Clock\ClockInterface` (autowired in Symfony apps via `symfony/clock`). Manual `new ShareRetriever($repo)` / similar call sites keep working (default wall clock).
- Doctrine entities / documents still stamp `createdAt` / `revokedAt` with `new DateTimeImmutable()` at construction (entity lifecycle; not container services).
- `make release-check` now runs `check-open-prs` (requires authenticated `gh`).
- PHPUnit fails on **direct** Symfony deprecations from this package (`max[direct]=0`).

```bash
composer update nowo-tech/yopass-bundle
```

## 1.3.0 (2026-07-27)

### Web UI contract (REQ-UI-001) and security defaults (REQ-UI-002)

**Action required** if you rely on the previous `ROLE_USER` defaults or hard-coded layout paths.

1. **Role defaults** — `security.access_roles`, `create_roles`, `list_roles`, and `revoke_roles` now default to `[ROLE_ADMIN]`. Either grant your users `ROLE_ADMIN`, or set explicit roles in `config/packages/nowo_yopass.yaml`:

```yaml
nowo_yopass:
    security:
        access_roles: [ROLE_USER]
        create_roles: [ROLE_USER]
        list_roles: [ROLE_USER]
        revoke_roles: [ROLE_USER]
```

2. **Firewall** — align `security.access_control` with your configured roles (e.g. `ROLE_ADMIN` for `/tools/yopass` when using defaults).

3. **Layout integration** — manage pages now extend the Twig global `nowo_yopass_layout_template`. Prefer `web_ui.layout_template` over `templates.layout` (still supported as a BC alias).

```yaml
nowo_yopass:
    web_ui:
        layout_template: 'base.html.twig'
        css_framework: bootstrap5   # or tabler, tailwind, foundation, custom
        icon_set: bootstrap-icons
```

4. **SecurityBundle** — when `security.allow_unauthenticated` is `false` (default), compilation fails without SecurityBundle. Demos may set `allow_unauthenticated: true`; production must not.

5. **Template overrides** — if you override manage templates, use `{% extends nowo_yopass_layout_template %}` and `{{ parent() }}` in `stylesheets` / `javascripts` blocks.

6. **PHPStan FrankenPHP (REQ-CS-005)** — `require-dev` now includes `nowo-tech/phpstan-frankenphp`; `phpstan.neon.dist` includes classic + worker rulesets. Run `composer update nowo-tech/phpstan-frankenphp` in your clone if you develop the bundle.

7. **Demo PHP 8.5** — Symfony 8 demo FrankenPHP image is `dunglas/frankenphp:1-php8.5-bookworm`; recreate the demo container after pull.

8. **Routes (REQ-SF-004)** — controllers declare `#[Route]` attributes; the Flex recipe still imports `type: nowo_yopass` so path/name overrides keep working. Do **not** also attribute-import the controllers or routes will duplicate. The loader reads public `Route` attribute properties (Symfony Routing 8.1+) and remains safe under FrankenPHP worker reloads.

Public reveal pages are unchanged for consumers. Rebuild published assets if you fork the frontend (`pnpm run build`).

```bash
composer update nowo-tech/yopass-bundle
```

## 1.2.8 (2026-07-22)

Maintenance release. **No application, configuration, or schema changes** for bundle consumers.

Applies the PHP-CS-Fixer `import_symbols` pass enabled in 1.2.7 and bumps Doctrine lockfile entries. No action required beyond a normal Composer update if you vendor the package.

```bash
composer update nowo-tech/yopass-bundle
```

## 1.2.7 (2026-07-22)

Maintainer / demo tooling only. **No application, configuration, or schema changes** for bundle consumers.

Expands REQ-GIT-001 docs/scripts, bumps Vite and `setup-node`, and adds demo `FRANKENPHP_MODE` (`classic`|`worker`). If you run the Symfony 8 demo, copy the new `FRANKENPHP_MODE` key from `.env.example` into `.env` and recreate the container after changing it.

```bash
composer update nowo-tech/yopass-bundle
```

## 1.2.6 (2026-07-16)

Maintainer tooling and documentation only. **No application, configuration, or schema changes** for bundle consumers.

Adds [`GITHUB_CI.md`](GITHUB_CI.md) and `make strip-cursor-coauthor-from-history` for REQ-GIT-001 cleanup. Upgrade only if you mirror the repo for development or want the latest docs.

```bash
composer update nowo-tech/yopass-bundle
```

## 1.2.5 (2026-07-15)

Maintainer tooling only. **No application, configuration, or schema changes** for bundle consumers.

Hardens REQ-GIT-001 (git hooks, CI audit, contributor docs) and bumps dev-only lockfile dependencies. If you cloned the repo for development, run `make setup-hooks` once per clone.

```bash
composer update nowo-tech/yopass-bundle
```

## 1.2.4 (2026-07-15)

Documentation and maintainer tooling only. **No application, configuration, or schema changes** for bundle consumers.

Adds Code of Conduct, git commit hygiene checks, and bumps frontend dev dependencies (TypeScript, Vite). Upgrade only if you want updated docs or mirror the repo for development.

```bash
composer update nowo-tech/yopass-bundle
```

## 1.2.3 (2026-07-13)

Maintenance release. **No application, configuration, or schema changes** for bundle consumers.

Updates CI (`actions/setup-node` 6) and dev-only lockfile bumps. Upgrade only if you vendor docs or mirror the repo for development.

```bash
composer update nowo-tech/yopass-bundle
```

## 1.2.2 (2026-07-08)

Documentation and maintainer tooling only. **No application or configuration changes** for bundle consumers.

Adds GitHub Spec Kit baseline (`specs/001-baseline/`), Cursor skills, and [`SPEC-KIT.md`](SPEC-KIT.md). Upgrade only if you want the latest docs in `vendor/nowo-tech/yopass-bundle/docs/`.

```bash
composer update nowo-tech/yopass-bundle
```

## 1.2.1 (2026-07-07)

Patch release. **Required if you upgraded to 1.2.0** and hit container build errors or custom repository fatals.

### Fixes included

- **`PublicEndpointRateLimiter`** autowiring — Symfony apps no longer fail with “Cannot autowire … `$limit`” on `cache:clear` / container compile.
- **Custom repository decorators** — if you wrap `ShareRepositoryInterface` (e.g. offloading file ciphertext to disk/S3), implement `consumeReadIfAvailable()` by delegating to the inner repository, then hydrate references if needed (see demo `LocalOffloadingShareRepository`).

### Upgrade steps

```bash
composer update nowo-tech/yopass-bundle
php bin/console cache:clear
```

No schema or config changes required.

## 1.2.0 (2026-07-05)

Minor release. **No breaking changes** for standard ORM/MongoDB installs. Custom repository implementations must add one new method (see below).

### Public rate limiting

Anonymous `/share/*` routes are rate limited per client IP when enabled (default **on**):

```yaml
nowo_yopass:
    public_rate_limit:
        enabled: true
        limit: 60
        interval_seconds: 60
```

Requires Symfony **`cache.app`**. If your app has no cache pool, set `enabled: false` to restore previous behaviour (no limiting).

### Custom `ShareRepositoryInterface`

If you implement a **custom** repository (`database.driver: custom`), add:

```php
public function consumeReadIfAvailable(string $id): ?SecureShare;
```

Return the updated share after atomically decrementing `reads_left`, or `null` when the share is missing or not consumable. Built-in ORM and MongoDB repositories already implement this.

### Translations

New locales ship with the bundle: **de**, **fr**, **it**, **nl**, **pt** (domain `NowoYopassBundle`). No config change required — Symfony picks them up from the request locale.

### Upgrade steps

```bash
composer update nowo-tech/yopass-bundle
php bin/console cache:clear
```

No schema migration required.

## 1.1.0 (2026-07-04)

Minor release. **No breaking changes** — existing apps keep creator-only list and access behaviour unless you register event listeners.

### Share list and per-share access events

New optional integration points for teams, grants, and role-based rules:

| Event | When |
|-------|------|
| `ShareListQueryEvent` | Before the manage list query |
| `ShareListResultEvent` | After shares are loaded |
| `ShareAccessCheckEvent` | Before preview/extend/revoke/delete/created view |

Copy example listeners from `examples/access-control/` and register them in your `services.yaml`. Full reference: [examples/AccessControl.md](examples/AccessControl.md).

**Layers:**

1. `YopassAccessCheckerInterface` — route-level create/list/revoke (unchanged).
2. Share events — which shares appear and who may act on each share (new).

`delete all` still removes only shares **created by** the current user. Override in your app if team admins need bulk delete.

### Upgrade steps

```bash
composer update nowo-tech/yopass-bundle
php bin/console cache:clear
```

No schema or config changes required.

## 1.0.1 (2026-07-04)

Patch release. No application code changes required.

### Symfony 8 + Doctrine

If you run Symfony 8, ensure **`doctrine/doctrine-bundle` ^3.0** is installed. Version 2.x does not support Symfony 8:

```bash
composer require doctrine/doctrine-bundle:^3.0
```

The bundle already allows `^2.10 || ^3.0` in `composer.json`; Composer resolves the correct major for your Symfony version.

### Assets

After upgrading, reinstall public assets if you vendor-copy them:

```bash
php bin/console assets:install
```

## 1.0.0 (2026-07-04)

First stable release. No upgrade steps when installing for the first time.

### Requirements

- **PHP:** >= 8.2, < 8.6 with `ext-sodium`
- **Symfony:** ^7.4 || ^8.0
- **Doctrine Bundle:** ^2.10 (Symfony 7.x) or ^3.0 (Symfony 8.x)
- **Doctrine ORM:** ^2.15 || ^3.0 (unless using MongoDB ODM or a custom repository)

### Install

```bash
composer require nowo-tech/yopass-bundle
php bin/console assets:install
php bin/console doctrine:schema:update --force
# or create a migration
```

Configure `user_class`, security `access_control` for `/share` (public) and manage routes (authenticated). See [INSTALLATION.md](INSTALLATION.md).

### Public links

One-click links use the query parameter **`decrypt_key`**:

```
/share/{uuid}?decrypt_key=BASE64URL_KEY
```

Short links omit the parameter; recipients paste the key in the reveal page. Legacy `#fragment` and `?key=` URLs are still read by the browser bundle but are no longer generated.
