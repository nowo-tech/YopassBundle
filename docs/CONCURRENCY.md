# Concurrency

How the bundle stays correct when the same share is written at the same time: two readers opening one link, an owner
extending a share while it is read, a retried request, two workers purging. This is
[REQ-RUNTIME-003](https://github.com/nowo-tech/bundles) ("safe writes under contention"), since 1.21.0.

## Table of contents

- [The one-time reveal](#the-one-time-reveal)
- [Write paths](#write-paths)
- [Conflict codes](#conflict-codes)
- [Host options](#host-options)
- [Client API (2.5.0)](#client-api-250)
- [Entity managers and worker mode](#entity-managers-and-worker-mode)
- [Tests](#tests)
- [Residual risks](#residual-risks)

## The one-time reveal

The public consume (`POST /share/{id}/consume`) is the security-critical path: a share with N reads must give its
ciphertext to at most N readers, whatever the timing.

- The read is **one conditional UPDATE**: `reads_left = reads_left - 1` where the id matches, the share is not revoked,
  not expired and `reads_left > 0`. The database applies it atomically. Two concurrent reveals of a one-read share
  cannot both match: the second waits for the first one's row lock, then re-evaluates the condition on the committed
  row (InnoDB and PostgreSQL READ COMMITTED both do) and matches nothing. It answers `410` `{status: "consumed"}`.
  MongoDB uses the equivalent `findAndModify` with the same conditions.
- The read and its **access log row commit together** (Doctrine ORM driver, `ShareWriteUnit`). If the access log
  insert fails, or the request hits a lock conflict, the read is rolled back: nobody received the ciphertext, so
  nothing was spent. Before 1.21.0 the read committed on its own first, and a failure afterwards burnt the read with a
  `500`.
- The ciphertext is returned, and `nowo_yopass.share_consumed` is dispatched, **only after the commit**.
- A reveal that waits too long for another reveal's row lock answers `409` + `Retry-After` + `CONFLICT_001`
  (`{status: "conflict", code: "CONFLICT_001"}`): its own read was not taken. The reveal page shows a "try again" message;
  a retry either gets the ciphertext (the other reveal rolled back) or `410` (it committed).

## Write paths

| Path | Transaction | Concurrency control (rule 4) | Conflict answer (rule 6) |
| --- | --- | --- | --- |
| Public consume (`PublicShareController::consume`) | One unit: the read + the access log row (`ShareWriteUnit`); event after the commit | Conditional `UPDATE … reads_left > 0` (atomic decrement) | `409` JSON `{status, code}`: `CONFLICT_001` + `Retry-After`, or `CONFLICT_002` |
| Create (`ShareManageController::create`, `ShareCreator`) | The retention purge first (its own statements), then one flush for the new row; event after the flush | Random UUID primary key; no "only one" rule | Page: host error page with `409`; dialog (JSON): `{error, code}`. A purge conflict happens before the share exists |
| Extend (`ShareExtender`) | One unit: the max reads raise + the new expiration (`ShareWriteUnit`); event after the commit | Raise: conditional `UPDATE … reads_left + delta` where not revoked and `max_reads` unchanged (concurrent reads are never given back). Expiration: conditional `UPDATE … expires_at = :new` where not revoked and `expires_at < :new`, so it only moves forward. A conditional write that matches nothing because the share was deleted meanwhile is refused with `not_found` (2.1.1), no event | `409` JSON `{error, code}` |
| Revoke (`ShareRevoker`, `ShareCommandsInterface::revoke()`) | One conditional statement (2.1.1), inside a savepoint when the application opened a transaction; event after it | `UPDATE … SET revoked_at, reads_left = 0 WHERE id = ? AND revoked_at IS NULL`: the affected-row count decides, so of two concurrent revokes only one writes and dispatches `share_revoked`, and a share deleted meanwhile is neither revoked nor reported (`revoke()` answers `null`). Every read and raise checks `revoked_at IS NULL` | Host error page with `409` |
| Delete one (`ShareDeleter::delete`) | One flush (one transaction) | Access log rows keep `share_ref` (`ON DELETE SET NULL`) | Host error page with `409` |
| Delete all / retention per creator (`removeAllByCreator`, `removeByCreatorOlderThan`) | One DQL DELETE per chunk of 500 ids (id mapping) or one DQL DELETE (relation mapping); inside a savepoint when the application opened a transaction | Exact creator match (`ExactKeyColumnsInterface` rule, LQ-Y-L1); idempotent | `CONFLICT_002` once a chunk committed, else `CONFLICT_001` |
| Retention purge (`removeOlderThan`, `nowo:yopass:purge-old-shares`) | Chunks of 500 primary keys, each its own statement; the cutoff is checked again in the DELETE | Idempotent; no range DELETE over `created_at` (rule 9: no long range locks on the hot table) | Console: the exception (exit code 1); rerun safely |
| Access log (`ShareAccessLogger`) | Inside the consume unit | Random UUID primary key | As the consume |
| Delete by id (2.1, `ShareCommandsInterface::delete()`, `deleteByIds()`) | One DQL DELETE per chunk of 500 ids, inside a savepoint when the application opened a transaction | The affected-row count decides: of two concurrent deletes of one share only one counts it and dispatches the event; `deleteByIds()` with a creator only removes that creator's shares (exact id, re-checked in PHP) | Through the host (no bundle route) |
| Id commands (2.1, `create`, `revoke`, `extend`) | The same services and units as the rows above | As above | Through the host |
| Lifecycle events (2.1) | Inside an application transaction they wait for its outermost commit (`HostCommitEventRelay`) and are dropped on rollback | — | — |

Every write unit runs on the bundle's private entity manager (see below). No HTTP call, mail or file I/O happens while a
row lock is held: the event listeners run after the commit.

## Conflict codes

A lock conflict is a deadlock, a lock wait timeout or a serialization failure (MySQL 1213 / 1205, MariaDB 1020,
PostgreSQL 40001 / 40P01 / 55P03), or a lost savepoint of unknown outcome. On a route of the bundle,
`YopassConflictListener` answers it instead of a `500`:

| Code | When | Status | Headers |
| --- | --- | --- | --- |
| `CONFLICT_001` | Nothing of the request was committed: retrying is safe | `409` (or `503`) | `X-Conflict-Code: CONFLICT_001`, `Retry-After` |
| `CONFLICT_002` | Part of the request may already be committed: read again, do not repeat blindly | `409` (or `503`) | `X-Conflict-Code: CONFLICT_002`, no `Retry-After` |

"Part committed" covers the whole request: a commit earlier in the same request on the bundle's connection (counted by
transaction-doctrine's commit-tracking middleware), anything transaction-doctrine's request mark saw when its bundle is
registered with `commit_detection`, a committed `ConcurrencyConflict`, or a lost savepoint with no deadlock behind it.

Shapes (existing keys kept, `code` added):

- public consume: `{"status": "conflict", "code": "CONFLICT_001"}` or `{"status": "conflict_committed", "code": "CONFLICT_002"}`, `Cache-Control: no-store`;
- manage JSON endpoints (extend, preview, and create from the dialog): `{"error": "conflict" | "conflict_committed", "code": …}`;
- pages: the application's error page, with the status and the headers above.

Clients key on `code` or on the `X-Conflict-Code` header, never on the message.

**Not conflicts:** unique-constraint violations and lost connections are never mapped. The bundle's ids are random
UUIDs and it has no "only one" unique key, so a unique violation is a real error (`500`). Host routes are never
answered by the bundle.

## Host options

```yaml
nowo_yopass:
    conflict_response:
        status: ~          # 409 (default) or 503; null follows nowo_transaction_doctrine.conflict_response, else 409
        retry_after: ~     # seconds for CONFLICT_001; null follows transaction-doctrine, else 1
        commit_tracking: bundle   # bundle | all | off
```

- `commit_tracking: bundle` (default) registers transaction-doctrine's commit-tracking DBAL middleware on the connection
  of `database.entity_manager` only; `all` on every connection; `off` none (only the failure itself and
  transaction-doctrine's request mark decide). When transaction-doctrine's bundle is registered with
  `commit_detection`, its ledger is reused and the bundle adds no middleware.
- Cross-origin clients of the consume endpoint must list `X-Conflict-Code` in `Access-Control-Expose-Headers`.
- Database lock timeouts are the host's: keep `innodb_lock_wait_timeout` (MySQL / MariaDB) and `lock_timeout`
  (PostgreSQL) short enough that a reveal never waits long.

## Client API (2.5.0)

- **Create**: the `Idempotency-Key` claim is the first statement of the insert's unit of work (ORM), so two concurrent
  creates with one key commit one share; the other blocks on the unique key and replays the first's `201`, or answers
  `409 conflict` (`CONFLICT_001`, `Retry-After`) while the first is still open. A failed write rolls the claim back. On
  MongoDB the claim is a pending record completed after the insert (and released on failure).
- **Never a second share, except a create slower than 60 s on MongoDB or the custom driver** (2.5.1 documents it,
  ZMT-v-I2). There the pending claim is a lease of `YopassClientIdempotency::PENDING_LEASE_SECONDS` (60 s), so a
  claim whose request died never blocks its key for 24 h. The trade-off: a create still running after 60 s (a slow
  insert, a lock wait) loses its claim to a retry with the same key, which creates a second share; the first request
  still answers `201` for its own share, and its `complete()` (keyed by its share id) changes nothing. A request that
  inserted but failed `complete()` likewise leaves a share whose key was discarded. Both cases leave an extra share
  nobody can read (its key is gone), never a leak. The ORM claim is transactional and has no such case.
- **Extend, revoke, delete**: the existing conditional writes; a share removed between the checks and the write is the
  same `404`. Storage conflicts answer the API's JSON envelope through `YopassConflictListener`.
- **Last read and revoke** blank the ciphertext with a second conditional write right after the one that made the share
  unreadable; no reader can match the share any more by then.

## Entity managers and worker mode

- The bundle reads and writes through its **private entity manager** (`YopassEntityManager`, the default since 1.19.0
  and the only mode since 2.0) on the application's connection. The write unit is `DoctrineTransactionRunner::forEntityManager()` on that private
  manager: after a storage failure only the private manager is cleared (or replaced when closed). The application's
  entity manager is never flushed, cleared, closed or reset.
- A unit started inside a transaction of the application runs in a savepoint and rolls back to it on failure
  (`YopassSavepoint`, the runner's nesting repair), so the application's transaction is never left aborted on
  PostgreSQL.
- The listener, the write unit and the commit ledger keep no request state (FrankenPHP worker mode with kernel reset
  off; the ledger is a monotonic counter read by difference only). See [FRANKENPHP-WORKER-AUDIT.md](FRANKENPHP-WORKER-AUDIT.md).
- The bundle has no Messenger handler; the purge command runs one attempt and is safe to rerun.

## Tests

- `tests/Integration/Database/ConcurrencyDatabaseTest.php` (group `database`, CI job "Databases on …", MySQL 8.4,
  MariaDB 11.4, PostgreSQL 16 and 17, DBAL 3 and 4): two connections, each with its own application manager and the
  private manager, a 1 s lock timeout per session:
  - two reveals of a one-time share never both get the ciphertext; the blocked one answers `409` `CONFLICT_001`, and its
    retry gets `410` (other reveal committed) or the ciphertext (other reveal rolled back);
  - a failure after the read rolls the read back;
  - a commit earlier in the request turns a conflict into `CONFLICT_002` without `Retry-After`;
  - concurrent extensions never move the expiration back, and a refused extension rolls its raise back;
  - an extension blocked by a reveal answers `CONFLICT_001` and changes nothing;
  - the retention purge deletes only rows older than the cutoff;
  - two concurrent revokes write and dispatch `share_revoked` once (the second waits for the first one's row lock, then
    matches nothing), and a revoke or extension racing a delete dispatches nothing (2.1.1).
- `tests/Integration/CustomDriverConsumeUnitIntegrationTest.php` (SQLite, 2.4.2): the custom driver's consume with an
  access log that fails (plain DBAL error, lock wait timeout): with the write unit the read is rolled back and the retry
  gets the ciphertext; without one the ciphertext is returned and the failure logged; the same with the ORM driver.
- `tests/Integration/OrmRevokeRaceIntegrationTest.php` (SQLite): the same races through `ShareCommandsInterface`, with
  the other worker's write injected between the load and the conditional write.
- `tests/Unit/EventListener/YopassConflictListenerTest.php`: the mapping of every conflict kind to `CONFLICT_001` /
  `CONFLICT_002`, the shapes, the configured status, and the failures that are not mapped.
- Run locally with `make test-with-db` (starts MySQL, MariaDB and PostgreSQL in the `databases` profile).

## Residual risks

- **MongoDB:** the consume is atomic (`findAndModify`), and since 2.5.1 (ZMT-v-L2) the extension is too: the
  repository implements `MaxReadsRaisingShareRepositoryInterface` and `ExpirationExtendingShareRepositoryInterface`
  with one conditional `updateOne` each (not revoked, `ciphertext` not empty, and the loaded `maxReads` / an earlier
  `expiresAt`). A last read that blanks the share between the extender's load and its write makes the write match
  nothing, so the share is refused as `share_unreadable` instead of coming back active without a ciphertext; two
  concurrent raises from the same state apply once, and an expiration is never moved back. Before 2.5.1 those writes
  were unguarded (last write wins). Since 2.5.2 (ZMU-L2) a request for both limits is one conditional `updateOne`
  (`LimitsExtendingShareRepositoryInterface`), so a refused extension never leaves the raise stored without its event.
  The remaining residuals are the revoke and delete writes, and there is no access
  log or write unit:

  - Revoke and delete (2.1.1 documents it): the MongoDB repository revokes the loaded share and saves it, and deletes
    the loaded document. Two revokes (or two deletes) of one share that both loaded it before either wrote both return
    true and both dispatch the event; a revoke of a share deleted after it was loaded updates nothing
    (the document is matched by id, never re-inserted) but still dispatches its event. A share already revoked in
    memory is not revoked again.

  Use the Doctrine ORM driver for strict accounting.
- **Custom repositories** (`database.driver: custom`): on a **relational platform** they get the bundle's write unit
  (2.4.2; none before): the consume runs the host repository's read and the access log row in one transaction on the
  connection of `database.entity_manager`, so a failure or a lock conflict (`409` `CONFLICT_001`) rolls the read back.
  This holds when the host repository reads through that same connection (a repository built on the application's
  entity manager, or one decorating the bundle's ORM repository, does). A repository writing through **another
  connection** commits its read on its own, as before 2.4.2: when the access log then fails, the read stays spent.
  A transient failure (lock wait timeout, deadlock) answers `409` `CONFLICT_001` and its retry gets `410`; any other
  failure answers `500`. No configuration switch changes this; keep the repository on that connection. On a non-relational platform there is no write unit and no bundle access log; a failing host access log
  (`access_log.repository`) after a committed read is logged as a warning and the ciphertext is still returned (2.4.2;
  before, the answer was an error and the read was spent). A custom repository that implements `RevokingShareRepositoryInterface` (2.1.1), `ShareSummaryRepositoryInterface::removeByIds()`,
  `MaxReadsRaisingShareRepositoryInterface` and `ExpirationExtendingShareRepositoryInterface` gets the ORM guarantees
  above; otherwise the MongoDB residuals apply. Without a write unit (a non-relational platform), implement
  `LimitsExtendingShareRepositoryInterface` (2.5.2) too: with only the two separate capabilities, a raise can be stored
  while the expiration of the same request is refused, with no `share_extended` event.
  A custom `consumeReadIfAvailable()` should consume with one conditional update (a DQL or DBAL `UPDATE ... WHERE
  reads_left > 0`, checked by its affected-row count) and must not `flush()` unrelated work: a flush inside the unit
  commits or rolls back whatever else the manager holds. After a rolled-back unit, the host's application entity
  manager can still hold the share with its read already decremented; clear or refresh it before reusing it.
- **Lost commit outcome:** a connection lost during the commit of a consume leaves its outcome unknown; the answer is a
  `500` (not a conflict), and the read may be spent without a reader. The reader sees `410` on retry.
- **Two owners extending at once:** the later expiration wins whatever the commit order; the losing request answers
  `400` `expiration_not_extended` and changes nothing.
