<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\ClientApi\Idempotency;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\TableNotFoundException;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Nowo\YopassBundle\Doctrine\YopassEntityManager;
use Nowo\YopassBundle\Entity\ClientIdempotencyRecord;
use Psr\Log\LoggerInterface;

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
    /**
     * @param LoggerInterface|null $logger 2.5.0 (ZMT-L1): warned when erasure meets a host without the table yet
     */
    public function __construct(
        private YopassEntityManager $ownManager,
        private ?LoggerInterface $logger = null,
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

    public function complete(string $tokenId, string $key, int $status, ?string $shareId = null): void
    {
        $this->connection()->update($this->table(), ['status' => $status], $this->own($tokenId, $key, $shareId), ['status' => Types::SMALLINT]);
    }

    public function release(string $tokenId, string $key, ?string $shareId = null): void
    {
        $criteria = $this->own($tokenId, $key, $shareId);
        if ($shareId !== null) {
            $criteria['status'] = YopassClientIdempotency::STATUS_PENDING;
        }
        $this->connection()->delete($this->table(), $criteria);
    }

    /**
     * The row of this token id and key; with a share id, only while it is the claim for that share.
     *
     * @return array<string, string>
     */
    private function own(string $tokenId, string $key, ?string $shareId): array
    {
        $criteria = ['token_id' => $tokenId, 'idempotency_key' => $key];
        if ($shareId !== null) {
            $criteria['share_id'] = $shareId;
        }

        return $criteria;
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

    /**
     * ZMT-L1: a host that has not run the 2.5.0 migration yet has no table; erasure of the person's shares must still
     * work, so that case removes nothing and logs a warning naming the table.
     */
    public function removeAllOfUser(string $userId): int
    {
        try {
            return (int) $this->connection()->delete($this->table(), ['user_id' => $userId]);
        } catch (TableNotFoundException) {
            $this->logger?->warning('nowo_yopass: the client API idempotency table {table} does not exist; run the 2.5.0 migration (UPGRADING "To 2.5.0"). Erasure went on without it.', ['table' => $this->table()]);

            return 0;
        }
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
