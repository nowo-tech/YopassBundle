<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Tests\Integration\ClientApi;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception as DbalException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\HttpKernelInterface;

use function str_repeat;
use function strtoupper;

use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;

/**
 * 2.5.0: the races between the client API's checks and its writes — a concurrent create with the same
 * `Idempotency-Key` (FR-YC-066), a write that fails after the claim, and a share removed between the guard and the
 * command (FR-YC-048: the same `404`).
 */
final class ClientApiRaceTest extends ClientApiKernelTestCase
{
    private const TOKEN_ID = 'id-test-token-ann';

    public function testAKeyTakenByARequestThatHasNotCommittedIsAConflict(): void
    {
        $this->boot();
        $connection = $this->connection();
        // A case-insensitive key column (as a server collation could make it): the other request's row blocks the
        // claim, but is never read back as this key's record.
        $connection->executeStatement('DROP TABLE yopass_client_idempotency');
        $connection->executeStatement('CREATE TABLE yopass_client_idempotency (token_id VARCHAR(128) NOT NULL COLLATE NOCASE, idempotency_key VARCHAR(128) NOT NULL COLLATE NOCASE, user_id VARCHAR(128) NOT NULL, body_hash CHAR(64) NOT NULL, route VARCHAR(16) NOT NULL, share_id VARCHAR(36) DEFAULT NULL, status SMALLINT NOT NULL, created_at DATETIME NOT NULL, PRIMARY KEY(token_id, idempotency_key))');
        $key = 'race-key-' . str_repeat('a', 16);
        $this->insertRecord(strtoupper($key), 0);

        $answer = self::assertError($this->createWith($key), 409, 'conflict');
        self::assertSame('CONFLICT_001', $answer['code']);
        self::assertSame(0, (int) $connection->fetchOne('SELECT COUNT(*) FROM yopass_secure_shares'));
    }

    public function testAKeyClaimedByAConcurrentRequestIsReadBack(): void
    {
        $this->boot();
        $key                       = self::key();
        $this->policy()->onChoices = fn () => $this->insertRecord($key, 201);

        // The concurrent request sent another body: this one may not reuse its key.
        self::assertError($this->createWith($key), 422, 'idempotency_key_reused');
        self::assertSame(0, (int) $this->connection()->fetchOne('SELECT COUNT(*) FROM yopass_secure_shares'));
    }

    public function testAKeyWhoseWriteIsStillPendingIsAConflict(): void
    {
        $this->boot();
        $key = self::key();
        self::assertSame(201, $this->createWith($key)->getStatusCode());
        $this->connection()->executeStatement('UPDATE yopass_client_idempotency SET status = 0');

        self::assertSame('CONFLICT_001', self::assertError($this->createWith($key), 409, 'conflict')['code']);
    }

    public function testAFailedWriteFreesTheKey(): void
    {
        $this->boot();
        $connection = $this->connection();
        $connection->executeStatement('DROP TABLE yopass_secure_shares');
        self::assertNotNull($this->kernel);
        $request = Request::create(self::PREFIX . '/shares', 'POST', [], [], [], [
            'REMOTE_ADDR'           => '192.0.2.10',
            'HTTP_AUTHORIZATION'    => 'Bearer test-token-ann',
            'HTTP_X_YOPASS_CONTEXT' => 'acme',
            'HTTP_IDEMPOTENCY_KEY'  => self::key(),
            'CONTENT_TYPE'          => 'application/json',
        ], '{"payload":' . json_encode(self::envelope(), JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . '}');

        try {
            $this->kernel->handle($request, HttpKernelInterface::MAIN_REQUEST, false);
            self::fail('the write fails');
        } catch (DbalException) {
            self::assertSame(0, (int) $connection->fetchOne('SELECT COUNT(*) FROM yopass_client_idempotency'));
        }
    }

    public function testAShareRemovedBetweenTheChecksAndTheWriteIsNotFound(): void
    {
        $this->boot();
        $remove = fn (string $id): int|string => $this->connection()->executeStatement('DELETE FROM yopass_secure_shares WHERE id = ?', [$id]);

        foreach ([['POST', '/revoke', null], ['DELETE', '', null], ['POST', '/extend', ['expiry' => '7d']]] as [$method, $suffix, $body]) {
            $row                        = $this->create();
            $this->policy()->onIncludes = $remove;
            self::assertError($this->call($method, 'shares/' . $row['id'] . $suffix, body: $body ?? '{}', headers: ['Content-Type' => 'application/json']), 404, 'not_found');
        }
    }

    public function testAnIntegerPageFromASubRequestIsRead(): void
    {
        $this->boot();
        $this->create();
        self::assertNotNull($this->kernel);
        $request = Request::create(self::PREFIX . '/shares', 'GET', ['page' => 0], [], [], [
            'REMOTE_ADDR'           => '192.0.2.10',
            'HTTP_AUTHORIZATION'    => 'Bearer test-token-ann',
            'HTTP_X_YOPASS_CONTEXT' => 'acme',
        ]);

        self::assertSame(1, self::json($this->kernel->handle($request))['page']);
    }

    private ?string $payload = null;

    private function createWith(string $key): Response
    {
        $this->payload ??= self::envelope();

        return $this->call('POST', 'shares', body: ['payload' => $this->payload, 'audience' => 'team'], headers: ['Idempotency-Key' => $key]);
    }

    private function insertRecord(string $key, int $status): void
    {
        $this->connection()->insert('yopass_client_idempotency', [
            'token_id'        => self::TOKEN_ID,
            'idempotency_key' => $key,
            'user_id'         => 'ann',
            'body_hash'       => str_repeat('b', 64),
            'route'           => 'create',
            'share_id'        => null,
            'status'          => $status,
            'created_at'      => (new DateTimeImmutable())->format('Y-m-d H:i:s'),
        ]);
    }

    private function connection(): Connection
    {
        return $this->service('doctrine.dbal.default_connection', Connection::class);
    }
}
