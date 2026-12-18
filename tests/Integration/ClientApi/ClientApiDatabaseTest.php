<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Tests\Integration\ClientApi;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Nowo\YopassBundle\ClientApi\Idempotency\DoctrineOrmClientIdempotencyStore;
use Nowo\YopassBundle\Entity\ClientIdempotencyRecord;
use Nowo\YopassBundle\Service\ShareRetentionPurger;
use PHPUnit\Framework\Attributes\Group;

use function array_column;
use function getenv;
use function is_string;
use function str_repeat;
use function strtoupper;

/**
 * 2.5.0 on a database server (YOPASS_TEST_DATABASE_URL: MySQL, MariaDB, PostgreSQL; `make test-db-all`): the create,
 * its replay and a reused key, exact key compare (binary collation on MySQL / MariaDB), the read-back of a record and
 * the purge blanking, and the list filtered by state in the query.
 */
#[Group('database')]
final class ClientApiDatabaseTest extends ClientApiKernelTestCase
{
    public function testTheApiOnADatabaseServer(): void
    {
        $url = getenv('YOPASS_TEST_DATABASE_URL');
        if (!is_string($url) || $url === '') {
            self::markTestSkipped('Set YOPASS_TEST_DATABASE_URL to run the client API on a database server.');
        }
        $this->boot([], true, $url);

        $key     = self::key();
        $payload = self::envelope();
        $first   = $this->call('POST', 'shares', body: ['payload' => $payload], headers: ['Idempotency-Key' => $key]);
        self::assertSame(201, $first->getStatusCode(), (string) $first->getContent());
        $replay = $this->call('POST', 'shares', body: ['payload' => $payload], headers: ['Idempotency-Key' => $key]);
        self::assertSame(201, $replay->getStatusCode());
        self::assertSame('true', $replay->headers->get('Idempotent-Replayed'));
        self::assertSame(self::json($first)['id'], self::json($replay)['id']);
        self::assertError($this->call('POST', 'shares', body: ['payload' => self::envelope()], headers: ['Idempotency-Key' => $key]), 422, 'idempotency_key_reused');

        // The upper-case variant of a key is another key (exact compare on every platform).
        $other = $this->call('POST', 'shares', body: ['payload' => $payload], headers: ['Idempotency-Key' => strtoupper($key)]);
        self::assertSame(201, $other->getStatusCode(), (string) $other->getContent());
        self::assertNotSame(self::json($first)['id'], self::json($other)['id']);

        $store = $this->service(DoctrineOrmClientIdempotencyStore::class, DoctrineOrmClientIdempotencyStore::class);
        $at    = new DateTimeImmutable('2026-01-01 10:00:00');
        $store->claim(new ClientIdempotencyRecord('tok-db', 'key-db-0000000000', 'ann', str_repeat('a', 64), 'create', null, 0, $at));
        self::assertEquals($at, $store->find('tok-db', 'key-db-0000000000')?->getCreatedAt());
        self::assertNull($store->find('tok-db', 'KEY-DB-0000000000'));

        $connection = $this->service('doctrine.dbal.default_connection', Connection::class);
        $revoked    = self::json($this->call('POST', 'shares/' . self::json($other)['id'] . '/revoke', body: '{}', headers: ['Content-Type' => 'application/json']));
        self::assertSame('revoked', $revoked['state']);
        self::assertSame('', $connection->fetchOne('SELECT ciphertext FROM yopass_secure_shares WHERE id = ?', [$revoked['id']]));
        $connection->executeStatement('UPDATE yopass_secure_shares SET reads_left = 0 WHERE id = ?', [self::json($first)['id']]);
        self::assertSame(1, $this->service(ShareRetentionPurger::class, ShareRetentionPurger::class)->blankUnreadable());

        // ZMT-M3: the state filter runs in the query on the server too (the revoked and the consumed share are inactive).
        $active   = self::json($this->call('GET', 'shares?state=active'));
        $inactive = self::json($this->call('GET', 'shares?state=inactive'));
        self::assertSame(0, $active['total']);
        self::assertSame(2, $inactive['total']);
        self::assertEqualsCanonicalizing([$revoked['id'], self::json($first)['id']], array_column($inactive['items'], 'id'));
    }
}
