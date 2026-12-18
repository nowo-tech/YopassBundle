<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Tests\Support;

use DateTimeImmutable;
use Nowo\YopassBundle\ClientApi\Idempotency\YopassClientIdempotencyStoreInterface;
use Nowo\YopassBundle\ClientApi\Idempotency\YopassIdempotencyKeyTakenException;
use Nowo\YopassBundle\Entity\ClientIdempotencyRecord;

use function count;

/**
 * Idempotency records in an array (unit tests).
 */
final class InMemoryIdempotencyStore implements YopassClientIdempotencyStoreInterface
{
    /** @var array<string, ClientIdempotencyRecord> */
    public array $records = [];

    public function claim(ClientIdempotencyRecord $record): void
    {
        $id = $record->getTokenId() . "\0" . $record->getIdempotencyKey();
        if (isset($this->records[$id])) {
            throw new YopassIdempotencyKeyTakenException();
        }
        $this->records[$id] = $record;
    }

    public function find(string $tokenId, string $key): ?ClientIdempotencyRecord
    {
        return $this->records[$tokenId . "\0" . $key] ?? null;
    }

    public function complete(string $tokenId, string $key, int $status, ?string $shareId = null): void
    {
        $record = $this->find($tokenId, $key);
        if ($record instanceof ClientIdempotencyRecord && ($shareId === null || $record->getShareId() === $shareId)) {
            $this->records[$tokenId . "\0" . $key] = new ClientIdempotencyRecord($tokenId, $key, $record->getUserId(), $record->getBodyHash(), $record->getRoute(), $record->getShareId(), $status, $record->getCreatedAt());
        }
    }

    public function release(string $tokenId, string $key, ?string $shareId = null): void
    {
        $record = $this->find($tokenId, $key);
        if ($shareId === null || ($record?->getShareId() === $shareId && $record->getStatus() === 0)) {
            unset($this->records[$tokenId . "\0" . $key]);
        }
    }

    public function removeOlderThan(DateTimeImmutable $before, ?string $tokenId = null): int
    {
        $count = count($this->records);
        foreach ($this->records as $id => $record) {
            if ($record->getCreatedAt() < $before && ($tokenId === null || $record->getTokenId() === $tokenId)) {
                unset($this->records[$id]);
            }
        }

        return $count - count($this->records);
    }

    public function removeAllOfUser(string $userId): int
    {
        $count = count($this->records);
        foreach ($this->records as $id => $record) {
            if ($record->getUserId() === $userId) {
                unset($this->records[$id]);
            }
        }

        return $count - count($this->records);
    }
}
