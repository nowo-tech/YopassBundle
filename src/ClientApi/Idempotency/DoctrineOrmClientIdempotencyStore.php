<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\ClientApi\Idempotency;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Nowo\YopassBundle\Doctrine\YopassEntityManager;
use Nowo\YopassBundle\Entity\ClientIdempotencyRecord;

use function is_numeric;
use function is_string;

/**
 * Doctrine ORM store of the client API idempotency records (2.5.0, FR-YC-065) on the bundle's own entity manager.
 *
 * Plain DBAL statements on the mapped table (`<table_prefix>_client_idempotency`): the claim is one INSERT on the
 * composite primary key `(token_id, idempotency_key)`, so inside the create's transaction a second request with the
 * same key blocks on the key until the first commits (then it fails with a unique violation and replays) or rolls back
 * (then it goes on), or its lock wait times out (409 CONFLICT_001). Never a second share. No entity is managed: the
 * unit of work is not touched.
 *
 * @internal
 */
final readonly class DoctrineOrmClientIdempotencyStore implements YopassClientIdempotencyStoreInterface
{
    public function __construct(
        private YopassEntityManager $ownManager,
    ) {
    }

    public function claim(ClientIdempotencyRecord $record): void
    {
        try {
            $this->connection()->insert($this->table(), [
                'token_id'        => $record->getTokenId(),
                'idempotency_key' => $record->getIdempotencyKey(),
                'user_id'         => $record->getUserId(),
                'body_hash'       => $record->getBodyHash(),
                'route'           => $record->getRoute(),
                'share_id'        => $record->getShareId(),
                'status'          => $record->getStatus(),
                'created_at'      => $record->getCreatedAt(),
            ], [
                'status'     => Types::SMALLINT,
                'created_at' => Types::DATETIME_IMMUTABLE,
            ]);
        } catch (UniqueConstraintViolationException $taken) {
            throw new YopassIdempotencyKeyTakenException($taken);
        }
    }

    public function find(string $tokenId, string $key): ?ClientIdempotencyRecord
    {
        $row = $this->connection()->createQueryBuilder()
            ->select('token_id', 'idempotency_key', 'user_id', 'body_hash', 'route', 'share_id', 'status', 'created_at')
            ->from($this->table())
            ->where('token_id = :token')
            ->andWhere('idempotency_key = :key')
            ->setParameter('token', $tokenId)
            ->setParameter('key', $key)
            ->executeQuery()
            ->fetchAssociative();
        if ($row === false) {
            return null;
        }

        $connection = $this->connection();
        $createdAt  = $connection->convertToPHPValue($row['created_at'], Types::DATETIME_IMMUTABLE);
        // The key columns compare exactly on every platform the bundle documents (binary collation on MySQL), so the
        // row is the one asked for; checked again to never replay another key's answer.
        if ($row['token_id'] !== $tokenId || $row['idempotency_key'] !== $key || !$createdAt instanceof DateTimeImmutable) {
            return null;
        }

        return new ClientIdempotencyRecord(
            $tokenId,
            $key,
            (string) $row['user_id'],
            (string) $row['body_hash'],
            (string) $row['route'],
            is_string($row['share_id']) ? $row['share_id'] : null,
            is_numeric($row['status']) ? (int) $row['status'] : 0,
            $createdAt,
        );
    }

    public function complete(string $tokenId, string $key, int $status): void
    {
        $this->connection()->update($this->table(), ['status' => $status], ['token_id' => $tokenId, 'idempotency_key' => $key], ['status' => Types::SMALLINT]);
    }

    public function release(string $tokenId, string $key): void
    {
        $this->connection()->delete($this->table(), ['token_id' => $tokenId, 'idempotency_key' => $key]);
    }

    public function removeOlderThan(DateTimeImmutable $before, ?string $tokenId = null): int
    {
        $builder = $this->connection()->createQueryBuilder()
            ->delete($this->table())
            ->where('created_at < :before')
            ->setParameter('before', $before, Types::DATETIME_IMMUTABLE);
        if ($tokenId !== null) {
            $builder->andWhere('token_id = :token')->setParameter('token', $tokenId);
        }

        return (int) $builder->executeStatement();
    }

    public function removeAllOfUser(string $userId): int
    {
        return (int) $this->connection()->delete($this->table(), ['user_id' => $userId]);
    }

    private function manager(): EntityManagerInterface
    {
        return $this->ownManager->get();
    }

    private function connection(): Connection
    {
        return $this->manager()->getConnection();
    }

    private function table(): string
    {
        return $this->manager()->getClassMetadata(ClientIdempotencyRecord::class)->getTableName();
    }
}
