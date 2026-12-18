<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Tests\Integration\ClientApi;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Nowo\YopassBundle\ClientApi\Idempotency\DoctrineOrmClientIdempotencyStore;
use Nowo\YopassBundle\ClientApi\Idempotency\YopassIdempotencyKeyTakenException;
use Nowo\YopassBundle\Creator\CreatorId;
use Nowo\YopassBundle\Entity\ClientIdempotencyRecord;
use Nowo\YopassBundle\Service\ShareCommands;
use Nowo\YopassBundle\Service\ShareRetentionPurger;
use Nowo\YopassBundle\Tests\Support\SecretCapturingLogger;

use function array_column;
use function str_repeat;

/**
 * 2.5.0 (FR-YC-065, FR-YC-072): the Doctrine ORM idempotency store on the bundle's own entity manager, the erasure
 * of a person's records and the purge blanking of unreadable shares (Q-YC-14).
 */
final class OrmClientIdempotencyStoreTest extends ClientApiKernelTestCase
{
    public function testTheStoreClaimsFindsCompletesAndRemoves(): void
    {
        $this->boot();
        $store = $this->service(DoctrineOrmClientIdempotencyStore::class, DoctrineOrmClientIdempotencyStore::class);
        $old   = new DateTimeImmutable('2026-01-01 10:00:00');

        $store->claim($this->record('tok-1', 'key-a', 'ann', 0, $old));
        $store->claim($this->record('tok-1', 'key-b', 'ann', 201, new DateTimeImmutable()));
        $store->claim($this->record('tok-2', 'key-a', 'bob', 201, $old));
        try {
            $store->claim($this->record('tok-1', 'key-a', 'ann', 201, $old));
            self::fail('a taken key is refused');
        } catch (YopassIdempotencyKeyTakenException $taken) {
            self::assertNotNull($taken->getPrevious());
        }

        $found = $store->find('tok-1', 'key-a');
        self::assertInstanceOf(ClientIdempotencyRecord::class, $found);
        self::assertSame(['ann', 'create', 'share-1', 0], [$found->getUserId(), $found->getRoute(), $found->getShareId(), $found->getStatus()]);
        self::assertEquals($old, $found->getCreatedAt());
        self::assertNull($store->find('tok-1', 'key-z'));

        $store->complete('tok-1', 'key-a', 201);
        self::assertSame(201, $store->find('tok-1', 'key-a')?->getStatus());

        self::assertSame(1, $store->removeOlderThan(new DateTimeImmutable('2026-06-01'), 'tok-1'));
        self::assertNotNull($store->find('tok-2', 'key-a'));
        self::assertSame(1, $store->removeOlderThan(new DateTimeImmutable('2026-06-01')));
        $store->release('tok-1', 'key-b');
        self::assertNull($store->find('tok-1', 'key-b'));
        // ZMT-L3: completing or releasing with a share id touches only that pending claim.
        $store->claim($this->record('tok-5', 'key-a', 'ann', 0, new DateTimeImmutable()));
        $store->release('tok-5', 'key-a', 'other-share');
        $store->complete('tok-5', 'key-a', 201, 'other-share');
        self::assertSame(0, $store->find('tok-5', 'key-a')?->getStatus());
        $store->complete('tok-5', 'key-a', 201, 'share-1');
        $store->release('tok-5', 'key-a', 'share-1');
        self::assertSame(201, $store->find('tok-5', 'key-a')?->getStatus(), 'A completed record is never released as a claim.');
        $store->release('tok-5', 'key-a');
        $store->claim($this->record('tok-5', 'key-a', 'ann', 0, new DateTimeImmutable()));
        $store->release('tok-5', 'key-a', 'share-1');
        self::assertNull($store->find('tok-5', 'key-a'));
    }

    public function testALookAlikeRowIsNeverReplayed(): void
    {
        $this->boot();
        $connection = $this->service('doctrine.dbal.default_connection', Connection::class);
        // A case-insensitive table, as a server collation could make it.
        $connection->executeStatement('DROP TABLE yopass_client_idempotency');
        $connection->executeStatement('CREATE TABLE yopass_client_idempotency (token_id VARCHAR(128) NOT NULL COLLATE NOCASE, idempotency_key VARCHAR(128) NOT NULL COLLATE NOCASE, user_id VARCHAR(128) NOT NULL, body_hash CHAR(64) NOT NULL, route VARCHAR(16) NOT NULL, share_id VARCHAR(36) DEFAULT NULL, status SMALLINT NOT NULL, created_at DATETIME NOT NULL, PRIMARY KEY(token_id, idempotency_key))');
        $store = $this->service(DoctrineOrmClientIdempotencyStore::class, DoctrineOrmClientIdempotencyStore::class);

        $store->claim($this->record('tok-1', 'key-a', 'ann', 201, new DateTimeImmutable()));
        self::assertNotNull($store->find('tok-1', 'key-a'));
        self::assertNull($store->find('TOK-1', 'KEY-A'));
    }

    public function testErasureRemovesThePersonsRecords(): void
    {
        $this->boot();
        $this->create();
        $this->create('test-token-bob');

        $this->service(ShareCommands::class, ShareCommands::class)->deleteAllOf(new CreatorId('ann'));

        $connection = $this->service('doctrine.dbal.default_connection', Connection::class);
        self::assertSame(['bob'], $connection->fetchFirstColumn('SELECT user_id FROM yopass_client_idempotency'));
    }

    /**
     * ZMT-L1: a host that has not run the 2.5.0 migration still erases a person's shares; the missing idempotency
     * table is only logged.
     */
    public function testErasureWorksBeforeTheMigrationCreatedTheTable(): void
    {
        $this->boot();
        $this->create();
        $connection = $this->service('doctrine.dbal.default_connection', Connection::class);
        $connection->executeStatement('DROP TABLE yopass_client_idempotency');
        $logger = $this->service('logger', SecretCapturingLogger::class);

        self::assertSame(1, $this->service(ShareCommands::class, ShareCommands::class)->deleteAllOf(new CreatorId('ann')));
        self::assertSame(0, (int) $connection->fetchOne('SELECT COUNT(*) FROM yopass_secure_shares'));
        $tables = array_column(array_column($logger->records, 'context'), 'table');
        self::assertContains('yopass_client_idempotency', $tables, 'The missing table is named in a warning.');
    }

    public function testThePurgeBlanksSharesThatCanNoLongerBeRead(): void
    {
        $this->boot();
        $expired    = $this->create();
        $consumed   = $this->create();
        $active     = $this->create();
        $connection = $this->service('doctrine.dbal.default_connection', Connection::class);
        $connection->executeStatement('UPDATE yopass_secure_shares SET expires_at = ? WHERE id = ?', ['2000-01-01 00:00:00', $expired['id']]);
        $connection->executeStatement('UPDATE yopass_secure_shares SET reads_left = 0 WHERE id = ?', [$consumed['id']]);

        self::assertSame(2, $this->service(ShareRetentionPurger::class, ShareRetentionPurger::class)->blankUnreadable());
        self::assertSame('', $connection->fetchOne('SELECT ciphertext FROM yopass_secure_shares WHERE id = ?', [$expired['id']]));
        self::assertSame('', $connection->fetchOne('SELECT ciphertext FROM yopass_secure_shares WHERE id = ?', [$consumed['id']]));
        self::assertNotSame('', $connection->fetchOne('SELECT ciphertext FROM yopass_secure_shares WHERE id = ?', [$active['id']]));
        self::assertSame(0, $this->service(ShareRetentionPurger::class, ShareRetentionPurger::class)->blankUnreadable());
    }

    private function record(string $token, string $key, string $user, int $status, DateTimeImmutable $at): ClientIdempotencyRecord
    {
        return new ClientIdempotencyRecord($token, $key, $user, str_repeat('a', 64), 'create', 'share-1', $status, $at);
    }
}
