<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\ClientApi\Idempotency;

use DateTimeImmutable;
use Nowo\YopassBundle\Entity\ClientIdempotencyRecord;

/**
 * Storage of the client API idempotency records (2.5.0, FR-YC-065): a Doctrine ORM table or a MongoDB collection,
 * `(token_id, key)` unique. Internal port of the bundle (the API's idempotency service is its only caller).
 *
 * @internal
 */
interface YopassClientIdempotencyStoreInterface
{
    /**
     * Inserts the record in one statement: inside the caller's transaction (Doctrine ORM) it blocks while another
     * open transaction holds the same key.
     *
     * @throws YopassIdempotencyKeyTakenException when a record with this token id and key already exists
     */
    public function claim(ClientIdempotencyRecord $record): void;

    /**
     * The record of this token id and key, or null.
     */
    public function find(string $tokenId, string $key): ?ClientIdempotencyRecord;

    /**
     * Sets the status of the record of this token id and key (a pending claim completed after its insert). With
     * `$shareId` (ZMT-L3), only while the record is still the claim for that share id.
     */
    public function complete(string $tokenId, string $key, int $status, ?string $shareId = null): void;

    /**
     * Removes the record of this token id and key (an expired record). With `$shareId` (ZMT-L3), only while it is
     * still the pending claim for that share id: a request releases its own claim, never a newer request's.
     */
    public function release(string $tokenId, string $key, ?string $shareId = null): void;

    /**
     * Removes the records created before `$before`; with `$tokenId`, only that token's. Returns the number removed.
     */
    public function removeOlderThan(DateTimeImmutable $before, ?string $tokenId = null): int;

    /**
     * Removes every record of the person (erasure, FR-YC-072). Returns the number removed.
     */
    public function removeAllOfUser(string $userId): int;
}
