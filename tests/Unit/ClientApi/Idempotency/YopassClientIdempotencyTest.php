<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Tests\Unit\ClientApi\Idempotency;

use DateTimeImmutable;
use Nowo\YopassBundle\ClientApi\Idempotency\YopassClientIdempotency;
use Nowo\YopassBundle\ClientApi\Idempotency\YopassIdempotencyKeyTakenException;
use Nowo\YopassBundle\ClientApi\Model\YopassClientPrincipal;
use Nowo\YopassBundle\Entity\ClientIdempotencyRecord;
use Nowo\YopassBundle\Tests\Support\InMemoryIdempotencyStore;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

final class YopassClientIdempotencyTest extends TestCase
{
    private const KEY = 'key-0123456789abcdef';

    private InMemoryIdempotencyStore $store;

    private MockClock $clock;

    private YopassClientPrincipal $principal;

    protected function setUp(): void
    {
        $this->store     = new InMemoryIdempotencyStore();
        $this->clock     = new MockClock(new DateTimeImmutable('2026-12-18 10:00:00'));
        $this->principal = new YopassClientPrincipal('user-1', 'tok-1', true, true, 'desktop');
    }

    public function testKeysFollowThePattern(): void
    {
        self::assertTrue(YopassClientIdempotency::isValidKey(self::KEY));
        self::assertFalse(YopassClientIdempotency::isValidKey('short'));
        self::assertFalse(YopassClientIdempotency::isValidKey('key with spaces in it'));
    }

    public function testTheTtlFallsBackToOneDay(): void
    {
        self::assertSame(3600, (new YopassClientIdempotency($this->store, '1 hour'))->ttlSeconds());
        self::assertSame(86400, (new YopassClientIdempotency($this->store, 'never'))->ttlSeconds());
    }

    public function testTheBodyHashIgnoresMemberOrderAndNamesTheRoute(): void
    {
        $idempotency = new YopassClientIdempotency($this->store);

        self::assertSame($idempotency->bodyHash('create', ['a' => 1, 'b' => 'x']), $idempotency->bodyHash('create', ['b' => 'x', 'a' => 1]));
        self::assertNotSame($idempotency->bodyHash('create', ['a' => 1]), $idempotency->bodyHash('extend', ['a' => 1]));
    }

    public function testAnAtomicClaimIsStoredAsCreatedAndNeedsNoCompletion(): void
    {
        $idempotency = new YopassClientIdempotency($this->store, '24 hours', $this->clock, true);
        ($idempotency->claimer($this->principal, self::KEY, 'hash', 'create'))('share-1');

        $record = $idempotency->lookup('tok-1', self::KEY);
        self::assertInstanceOf(ClientIdempotencyRecord::class, $record);
        self::assertSame(201, $record->getStatus());
        self::assertSame('share-1', $record->getShareId());
        self::assertSame('user-1', $record->getUserId());

        $idempotency->complete('tok-1', self::KEY);
        $idempotency->abandon('tok-1', self::KEY);
        self::assertNotNull($this->store->find('tok-1', self::KEY), 'the write unit owns the claim: abandon leaves it');

        $this->expectException(YopassIdempotencyKeyTakenException::class);
        ($idempotency->claimer($this->principal, self::KEY, 'hash', 'create'))('share-2');
    }

    public function testAPendingClaimIsCompletedOrAbandoned(): void
    {
        $idempotency = new YopassClientIdempotency($this->store, '24 hours', $this->clock);
        ($idempotency->claimer($this->principal, self::KEY, 'hash', 'create'))('share-1');
        self::assertSame(YopassClientIdempotency::STATUS_PENDING, $this->store->find('tok-1', self::KEY)?->getStatus());

        $idempotency->complete('tok-1', self::KEY);
        self::assertSame(YopassClientIdempotency::STATUS_CREATED, $this->store->find('tok-1', self::KEY)?->getStatus());

        $idempotency->abandon('tok-1', self::KEY);
        self::assertNull($this->store->find('tok-1', self::KEY));
    }

    public function testExpiredRecordsAreRemoved(): void
    {
        $idempotency = new YopassClientIdempotency($this->store, '24 hours', $this->clock);
        $idempotency->remember($this->principal, self::KEY, 'hash', 'revoke', 'share-1', 200);
        $idempotency->remember($this->principal, self::KEY, 'other', 'revoke', 'share-1', 200);
        self::assertSame('hash', $this->store->find('tok-1', self::KEY)?->getBodyHash(), 'a taken key keeps its first record');

        $this->clock->modify('+25 hours');
        self::assertNull($idempotency->lookup('tok-1', self::KEY));
        self::assertSame([], $this->store->records);

        $idempotency->remember($this->principal, self::KEY, 'hash', 'revoke', 'share-1', 200);
        $idempotency->remember(new YopassClientPrincipal('user-2', 'tok-2', true, true, 'desktop'), self::KEY, 'hash', 'revoke', 'share-2', 200);
        $this->clock->modify('+25 hours');
        $idempotency->purgeExpiredOf('tok-1');
        self::assertNull($this->store->find('tok-1', self::KEY));
        self::assertNotNull($this->store->find('tok-2', self::KEY));
        self::assertSame(1, $idempotency->purgeExpired());
    }
}
