<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Tests\Unit\Service;

use DateTimeImmutable;
use DateTimeZone;
use Nowo\YopassBundle\Entity\SecureShare;
use Nowo\YopassBundle\Event\YopassEvents;
use Nowo\YopassBundle\Exception\ShareExtendException;
use Nowo\YopassBundle\Repository\LimitsExtendingShareRepositoryInterface;
use Nowo\YopassBundle\Repository\MaxReadsRaisingShareRepositoryInterface;
use Nowo\YopassBundle\Repository\ShareRepositoryInterface;
use Nowo\YopassBundle\Service\ShareExtender;
use Nowo\YopassBundle\Tests\Stub\TestUser;
use Nowo\YopassBundle\Tests\Support\DefaultShareOptions;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\EventDispatcher\EventDispatcher;

use function date_default_timezone_get;

final class ShareExtenderTest extends TestCase
{
    public function testExtendExpirationFromCurrentExpiry(): void
    {
        $share = $this->share();
        $share->setExpiresAt(new DateTimeImmutable('2026-07-27 13:00:00', new DateTimeZone('UTC')));

        $repository = $this->repositoryWithShare($share);
        $repository->expects(self::once())->method('persist')->with($share);
        $repository->expects(self::once())->method('flush');

        $clock = new MockClock('2026-07-27 12:00:00');
        (new ShareExtender($repository, DefaultShareOptions::get(), $clock))->extend($share, '24h', null);

        self::assertSame('2026-07-28T13:00:00+00:00', $share->getExpiresAt()->setTimezone(new DateTimeZone('UTC'))->format(DateTimeImmutable::ATOM));
    }

    public function testExtendExpirationFromClockWhenShareAlreadyExpired(): void
    {
        $share = $this->share();
        $share->setExpiresAt(new DateTimeImmutable('2026-07-27 10:00:00', new DateTimeZone('UTC')));

        $repository = $this->repositoryWithShare($share);
        $repository->expects(self::once())->method('persist');
        $repository->expects(self::once())->method('flush');

        $clock = new MockClock('2026-07-27 12:00:00');
        (new ShareExtender($repository, DefaultShareOptions::get(), $clock))->extend($share, '1h', null);

        self::assertSame('2026-07-27T13:00:00+00:00', $share->getExpiresAt()->setTimezone(new DateTimeZone('UTC'))->format(DateTimeImmutable::ATOM));
    }

    public function testExtendMaxReadsAddsRemainingReads(): void
    {
        $share = $this->share();
        $share->setMaxReads(3);
        $share->consumeRead();
        $share->consumeRead();

        $repository = $this->repositoryWithShare($share);
        $repository->expects(self::once())->method('persist');
        $repository->expects(self::once())->method('flush');

        (new ShareExtender($repository, DefaultShareOptions::get()))->extend($share, null, 10);

        self::assertSame(10, $share->getMaxReads());
        self::assertSame(8, $share->getReadsLeft());
    }

    public function testExtendRejectsRevokedShare(): void
    {
        $share = $this->share();
        $share->revoke();

        $this->expectException(ShareExtendException::class);
        $this->expectExceptionMessage('revoked');

        (new ShareExtender($this->repositoryWithShare($share), DefaultShareOptions::get()))->extend($share, '1h', null);
    }

    /**
     * ZMT-M2: a share whose ciphertext was blanked (its last read, or the purge after expiry) is refused with
     * "unreadable" before anything is written.
     */
    public function testExtendRejectsABlankedShare(): void
    {
        $share = $this->share();
        $share->setCiphertext('');
        $repository = $this->repositoryWithShare($share);
        $repository->expects(self::never())->method('persist');

        $this->expectException(ShareExtendException::class);
        $this->expectExceptionMessage('unreadable');

        (new ShareExtender($repository, DefaultShareOptions::get()))->extend($share, null, 10);
    }

    /**
     * ZMT-M2: a share blanked between the load and the conditional write is refused with "unreadable" too.
     */
    public function testAShareBlankedMeanwhileIsRefusedAsUnreadable(): void
    {
        $share  = $this->share();
        $stored = $this->share();
        $stored->setCiphertext('');
        $repository = $this->createMockForIntersectionOfInterfaces([ShareRepositoryInterface::class, MaxReadsRaisingShareRepositoryInterface::class]);
        $repository->method('find')->willReturn($stored);
        $repository->method('raiseMaxReads')->willReturn(false);

        $this->expectException(ShareExtendException::class);
        $this->expectExceptionMessage('unreadable');

        (new ShareExtender($repository, DefaultShareOptions::get()))->extend($share, null, 10);
    }

    /**
     * 2.5.2 (ZMU-L2): both limits go through one write when the repository can do it; a single limit keeps its own.
     */
    public function testBothLimitsAreOneWriteWhenTheRepositorySupportsIt(): void
    {
        $share      = $this->share();
        $repository = $this->createMockForIntersectionOfInterfaces([ShareRepositoryInterface::class, LimitsExtendingShareRepositoryInterface::class]);
        $repository->expects(self::once())->method('extendLimits')->with($share, 10, new DateTimeImmutable('2026-07-28 12:00:00'))->willReturn(true);
        $repository->expects(self::once())->method('raiseMaxReads')->with($share, 3)->willReturn(true);
        $repository->expects(self::never())->method('extendExpiration');
        $repository->expects(self::exactly(2))->method('persist')->with($share);
        $repository->expects(self::exactly(2))->method('flush');
        $events = 0;

        $share->setExpiresAt(new DateTimeImmutable('2026-07-27 11:00:00'));
        $extender = new ShareExtender($repository, DefaultShareOptions::get(), new MockClock('2026-07-27 12:00:00', date_default_timezone_get()), $this->countingDispatcher($events));
        $extender->extend($share, '24h', 10);
        $extender->extend($share, null, 3);

        self::assertSame(2, $events);
    }

    /**
     * 2.5.2 (ZMU-L2): a refused write of both limits names the limit that changed meanwhile and dispatches no event.
     */
    public function testARefusedWriteOfBothLimitsNamesTheReason(): void
    {
        $raised = $this->share();
        $raised->setMaxReads(3);
        $revoked = $this->share();
        $revoked->revoke();
        foreach ([[$this->share(), 'expiration_not_extended'], [$raised, 'max_reads_not_increased'], [$revoked, 'revoked'], [null, 'not_found']] as [$stored, $reason]) {
            $repository = $this->createMockForIntersectionOfInterfaces([ShareRepositoryInterface::class, LimitsExtendingShareRepositoryInterface::class]);
            $repository->method('extendLimits')->willReturn(false);
            $repository->method('find')->willReturn($stored);
            $repository->expects(self::never())->method('raiseMaxReads');
            $repository->expects(self::never())->method('flush');
            $events = 0;
            try {
                (new ShareExtender($repository, DefaultShareOptions::get(), null, $this->countingDispatcher($events)))->extend($this->share(), '24h', 10);
                self::fail('Nothing was written, yet the extension succeeded.');
            } catch (ShareExtendException $refused) {
                self::assertSame($reason, $refused->errorCode);
            }
            self::assertSame(0, $events);
        }
    }

    public function testExtendRequiresAtLeastOneChange(): void
    {
        $share = $this->share();

        $this->expectException(ShareExtendException::class);
        $this->expectExceptionMessage('nothing_to_extend');

        (new ShareExtender($this->repositoryWithShare($share), DefaultShareOptions::get()))->extend($share, null, null);
    }

    public function testExtendRejectsUnknownExpirationOption(): void
    {
        $share = $this->share();

        $this->expectException(ShareExtendException::class);
        $this->expectExceptionMessage('invalid_expiration');

        (new ShareExtender($this->repositoryWithShare($share), DefaultShareOptions::get()))->extend($share, '30d', null);
    }

    public function testExtendRejectsExpirationThatDoesNotMoveForward(): void
    {
        $share = $this->share();

        $this->expectException(ShareExtendException::class);
        $this->expectExceptionMessage('expiration_not_extended');

        (new ShareExtender($this->repositoryWithShare($share), [
            'expiration_options' => [['id' => 'noop', 'interval' => '0 seconds']],
            'max_reads_options'  => [1, 3, 10],
        ]))->extend($share, 'noop', null);
    }

    public function testExtendRejectsInvalidMaxReadsOption(): void
    {
        $share = $this->share();

        $this->expectException(ShareExtendException::class);
        $this->expectExceptionMessage('invalid_max_reads');

        (new ShareExtender($this->repositoryWithShare($share), DefaultShareOptions::get()))->extend($share, null, 99);
    }

    public function testExtendRejectsNonIncreasingMaxReads(): void
    {
        $share = $this->share();
        $share->setMaxReads(3);

        $this->expectException(ShareExtendException::class);
        $this->expectExceptionMessage('max_reads_not_increased');

        (new ShareExtender($this->repositoryWithShare($share), DefaultShareOptions::get()))->extend($share, null, 3);
    }

    private function countingDispatcher(int &$events): EventDispatcher
    {
        $dispatcher = new EventDispatcher();
        $dispatcher->addListener(YopassEvents::SHARE_EXTENDED, static function () use (&$events): void {
            ++$events;
        });

        return $dispatcher;
    }

    private function share(): SecureShare
    {
        $share = new SecureShare('00000000-0000-4000-8000-000000000030', new TestUser());
        $share
            ->setCiphertext('cipher')
            ->setExpiresAt(new DateTimeImmutable('+1 hour'))
            ->setMaxReads(1);

        return $share;
    }

    private function repositoryWithShare(SecureShare $share): ShareRepositoryInterface
    {
        $repository = $this->createMock(ShareRepositoryInterface::class);
        $repository->method('find')->willReturn($share);

        return $repository;
    }
}
