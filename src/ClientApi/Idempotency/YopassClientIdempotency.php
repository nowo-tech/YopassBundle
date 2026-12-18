<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\ClientApi\Idempotency;

use Closure;
use DateTimeImmutable;
use Nowo\YopassBundle\ClientApi\Model\YopassClientPrincipal;
use Nowo\YopassBundle\Entity\ClientIdempotencyRecord;
use Nowo\YopassBundle\Support\RelativeInterval;
use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\Clock;

use function hash;
use function json_encode;
use function ksort;
use function preg_match;

use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;
use const JSON_UNESCAPED_UNICODE;

/**
 * The client API's idempotency rules (2.5.0, FR-YC-065, FR-YC-066, Q-YC-10) over the store: keys per token, kept for
 * `client_api.idempotency_ttl`; a record is written only for a success; the body hash is the SHA-256 of the canonical
 * JSON of the parsed members after defaults (white space and member order do not matter).
 *
 * Stateless (FrankenPHP worker mode): every value lives in the store or the request.
 */
final readonly class YopassClientIdempotency
{
    /** The `Idempotency-Key` header. */
    public const HEADER = 'Idempotency-Key';

    /** The answer header of a replay. */
    public const REPLAYED_HEADER = 'Idempotent-Replayed';

    /** The status of a create record whose insert committed. */
    public const STATUS_CREATED = 201;

    /** The status of a claim whose insert has not committed yet (stores without a transaction around both). */
    public const STATUS_PENDING = 0;

    /** An accepted key. */
    public const KEY_PATTERN = '/^[A-Za-z0-9_-]{16,128}$/D';

    private ClockInterface $clock;

    private int $ttlSeconds;

    /**
     * @param string $ttl `client_api.idempotency_ttl` (a relative interval, default `24 hours`)
     * @param bool $atomicClaim whether the create's claim commits with the insert (Doctrine ORM driver: the bundle's
     *                          write unit); otherwise the claim is written first as pending and completed after the
     *                          insert, or released when the insert fails
     */
    public function __construct(
        private YopassClientIdempotencyStoreInterface $store,
        string $ttl = '24 hours',
        ?ClockInterface $clock = null,
        private bool $atomicClaim = false,
    ) {
        $this->clock      = $clock ?? new Clock();
        $this->ttlSeconds = RelativeInterval::seconds($ttl) ?? 86400;
    }

    public static function isValidKey(string $key): bool
    {
        return preg_match(self::KEY_PATTERN, $key) === 1;
    }

    public function ttlSeconds(): int
    {
        return $this->ttlSeconds;
    }

    /**
     * SHA-256 of the canonical JSON of a route and its parsed members (keys sorted, no white space).
     *
     * @param array<string, scalar|null> $members
     */
    public function bodyHash(string $route, array $members): string
    {
        $members['_route'] = $route;
        ksort($members);

        return hash('sha256', json_encode($members, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    /**
     * The live record of this token's key, or null; an expired record is removed and answers null.
     */
    public function lookup(string $tokenId, string $key): ?ClientIdempotencyRecord
    {
        $record = $this->store->find($tokenId, $key);
        if ($record instanceof ClientIdempotencyRecord && $record->getCreatedAt() < $this->cutoff()) {
            $this->store->release($tokenId, $key);

            return null;
        }

        return $record;
    }

    /**
     * The claim of a create (FR-YC-065): called with the new share id as the first statement of the insert's unit of
     * work.
     *
     * @return Closure(string): void
     */
    public function claimer(YopassClientPrincipal $principal, string $key, string $bodyHash, string $route): Closure
    {
        $status = $this->atomicClaim ? self::STATUS_CREATED : self::STATUS_PENDING;

        return function (string $shareId) use ($principal, $key, $bodyHash, $route, $status): void {
            $this->store->claim($this->record($principal, $key, $bodyHash, $route, $shareId, $status));
        };
    }

    /**
     * Marks a pending claim done after its insert (stores without a transaction around both).
     */
    public function complete(string $tokenId, string $key): void
    {
        if (!$this->atomicClaim) {
            $this->store->complete($tokenId, $key, self::STATUS_CREATED);
        }
    }

    /**
     * Releases a pending claim whose insert failed (stores without a transaction around both; with the write unit the
     * rollback already removed it, and releasing could remove another request's claim).
     */
    public function abandon(string $tokenId, string $key): void
    {
        if (!$this->atomicClaim) {
            $this->store->release($tokenId, $key);
        }
    }

    /**
     * Removes this token's records older than the TTL (opportunistically, before a create).
     */
    public function purgeExpiredOf(string $tokenId): void
    {
        // @igor-ignore - Service coordinates I/O (deletes database rows); not unsafe worker singleton state.
        $this->store->removeOlderThan($this->cutoff(), $tokenId);
    }

    /**
     * Records the success of an optional-key write (extend, revoke, delete). A key taken meanwhile by a concurrent
     * request with the same key is left as it is.
     */
    public function remember(YopassClientPrincipal $principal, string $key, string $bodyHash, string $route, ?string $shareId, int $status): void
    {
        try {
            $this->store->claim($this->record($principal, $key, $bodyHash, $route, $shareId, $status));
        } catch (YopassIdempotencyKeyTakenException) {
            // Concurrent request with the same key: its record stands.
        }
    }

    /**
     * Removes every record older than the TTL (the purge command). Returns the number removed.
     */
    public function purgeExpired(): int
    {
        // @igor-ignore - Service coordinates I/O (deletes database rows); not unsafe worker singleton state.
        return $this->store->removeOlderThan($this->cutoff());
    }

    private function record(YopassClientPrincipal $principal, string $key, string $bodyHash, string $route, ?string $shareId, int $status): ClientIdempotencyRecord
    {
        return new ClientIdempotencyRecord($principal->tokenId, $key, $principal->userId, $bodyHash, $route, $shareId, $status, $this->now());
    }

    private function cutoff(): DateTimeImmutable
    {
        return $this->now()->modify('-' . $this->ttlSeconds . ' seconds');
    }

    private function now(): DateTimeImmutable
    {
        return $this->clock->now();
    }
}
