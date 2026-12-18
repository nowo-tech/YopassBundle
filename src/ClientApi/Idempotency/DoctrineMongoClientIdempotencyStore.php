<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\ClientApi\Idempotency;

use DateTimeImmutable;
use MongoDB\BSON\UTCDateTime;
use MongoDB\Collection;
use MongoDB\Driver\Exception\BulkWriteException;
use Nowo\YopassBundle\Doctrine\YopassDocumentManager;
use Nowo\YopassBundle\Document\SecureShareDocument;
use Nowo\YopassBundle\Entity\ClientIdempotencyRecord;

use function hash;
use function is_array;
use function is_int;
use function is_string;

/**
 * MongoDB store of the client API idempotency records (2.5.0, FR-YC-065): the collection
 * `<table_prefix>_client_idempotency` in the shares' database. The `_id` is the SHA-256 of the token id and key, so the claim is one `insertOne` that the server refuses
 * for a key already held (duplicate key): no index to create. MongoDB has no transaction around the claim and the
 * insert here: a second request sees the first's claim at once and answers `409 conflict` until the share exists; a
 * claim whose insert failed is released by the API.
 *
 * @internal
 */
final readonly class DoctrineMongoClientIdempotencyStore implements YopassClientIdempotencyStoreInterface
{
    /** MongoDB's duplicate key error. */
    private const DUPLICATE_KEY = 11000;

    public function __construct(
        private YopassDocumentManager $ownManager,
        private string $collectionName,
    ) {
    }

    public function claim(ClientIdempotencyRecord $record): void
    {
        try {
            $this->collection()->insertOne([
                '_id'             => self::id($record->getTokenId(), $record->getIdempotencyKey()),
                'token_id'        => $record->getTokenId(),
                'idempotency_key' => $record->getIdempotencyKey(),
                'user_id'         => $record->getUserId(),
                'body_hash'       => $record->getBodyHash(),
                'route'           => $record->getRoute(),
                'share_id'        => $record->getShareId(),
                'status'          => $record->getStatus(),
                'created_at'      => new UTCDateTime($record->getCreatedAt()),
            ]);
        } catch (BulkWriteException $failure) {
            if ($this->isDuplicate($failure)) {
                throw new YopassIdempotencyKeyTakenException($failure);
            }

            throw $failure; // @codeCoverageIgnore
        }
    }

    public function find(string $tokenId, string $key): ?ClientIdempotencyRecord
    {
        $row       = $this->collection()->findOne(['_id' => self::id($tokenId, $key)], ['typeMap' => ['root' => 'array', 'document' => 'array']]);
        $createdAt = is_array($row) ? ($row['created_at'] ?? null) : null;
        if (!is_array($row) || ($row['token_id'] ?? null) !== $tokenId || ($row['idempotency_key'] ?? null) !== $key || !$createdAt instanceof UTCDateTime) {
            return null;
        }

        return new ClientIdempotencyRecord(
            $tokenId,
            $key,
            is_string($row['user_id'] ?? null) ? $row['user_id'] : '',
            is_string($row['body_hash'] ?? null) ? $row['body_hash'] : '',
            is_string($row['route'] ?? null) ? $row['route'] : '',
            is_string($row['share_id'] ?? null) ? $row['share_id'] : null,
            is_int($row['status'] ?? null) ? $row['status'] : 0,
            DateTimeImmutable::createFromInterface($createdAt->toDateTime()),
        );
    }

    public function complete(string $tokenId, string $key, int $status, ?string $shareId = null): void
    {
        $this->collection()->updateOne($this->own($tokenId, $key, $shareId), ['$set' => ['status' => $status]]);
    }

    public function release(string $tokenId, string $key, ?string $shareId = null): void
    {
        $filter = $this->own($tokenId, $key, $shareId);
        if ($shareId !== null) {
            $filter['status'] = YopassClientIdempotency::STATUS_PENDING;
        }
        $this->collection()->deleteOne($filter);
    }

    /**
     * The document of this token id and key; with a share id, only while it is the claim for that share.
     *
     * @return array<string, string>
     */
    private function own(string $tokenId, string $key, ?string $shareId): array
    {
        $filter = ['_id' => self::id($tokenId, $key)];
        if ($shareId !== null) {
            $filter['share_id'] = $shareId;
        }

        return $filter;
    }

    public function removeOlderThan(DateTimeImmutable $before, ?string $tokenId = null): int
    {
        $filter = ['created_at' => ['$lt' => new UTCDateTime($before)]];
        if ($tokenId !== null) {
            $filter['token_id'] = $tokenId;
        }

        return $this->collection()->deleteMany($filter)->getDeletedCount();
    }

    public function removeAllOfUser(string $userId): int
    {
        return $this->collection()->deleteMany(['user_id' => $userId])->getDeletedCount();
    }

    /**
     * The `_id` of a record: SHA-256 of the token id and the key (the token id never contains a NUL byte).
     */
    public static function id(string $tokenId, string $key): string
    {
        return hash('sha256', $tokenId . "\0" . $key);
    }

    private function collection(): Collection
    {
        return $this->ownManager->get()->getDocumentDatabase(SecureShareDocument::class)->selectCollection($this->collectionName);
    }

    private function isDuplicate(BulkWriteException $failure): bool
    {
        foreach ($failure->getWriteResult()->getWriteErrors() as $error) {
            if ($error->getCode() === self::DUPLICATE_KEY) {
                return true;
            }
        }

        return false; // @codeCoverageIgnore
    }
}
