<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Tests\Unit\Service;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\UnitOfWork;
use Doctrine\Persistence\ManagerRegistry;
use InvalidArgumentException;
use LogicException;
use Nowo\YopassBundle\Entity\SecureShare;
use Nowo\YopassBundle\Event\ShareListQueryEvent;
use Nowo\YopassBundle\Event\ShareListResultEvent;
use Nowo\YopassBundle\Event\YopassEvents;
use Nowo\YopassBundle\Repository\ShareRepositoryInterface;
use Nowo\YopassBundle\Repository\StateFilteringShareRepositoryInterface;
use Nowo\YopassBundle\Service\ShareLister;
use Nowo\YopassBundle\Tests\Stub\TestUser;
use Nowo\YopassBundle\Tests\Support\SecretCapturingLogger;
use PHPUnit\Framework\TestCase;
use stdClass;
use Symfony\Component\EventDispatcher\EventDispatcher;

use function array_fill;
use function array_map;
use function array_slice;
use function range;
use function sprintf;

use const PHP_INT_MAX;

final class ShareListerTest extends TestCase
{
    public function testListUsesDefaultCreatorQuery(): void
    {
        $user  = new TestUser('viewer');
        $share = new SecureShare('00000000-0000-4000-8000-000000000001', $user);
        $share->setCiphertext('x')->setExpiresAt(new DateTimeImmutable('+1 hour'))->setMaxReads(1);

        $repository = $this->createMock(ShareRepositoryInterface::class);
        $repository->expects(self::once())->method('countByCreator')->with($user)->willReturn(1);
        $repository->expects(self::once())->method('findByCreatorPaginated')->with($user, 10, 0)->willReturn([$share]);

        $lister = new ShareLister($repository, new EventDispatcher());
        $result = $lister->list($user, 10, 1);

        self::assertSame([$share], $result['shares']);
        self::assertSame(1, $result['total']);
    }

    public function testListQueryEventCanOverrideResults(): void
    {
        $user  = new TestUser('viewer');
        $share = new SecureShare('00000000-0000-4000-8000-000000000002', new TestUser('other'));
        $share->setCiphertext('x')->setExpiresAt(new DateTimeImmutable('+1 hour'))->setMaxReads(1);

        $repository = $this->createMock(ShareRepositoryInterface::class);
        $repository->expects(self::never())->method('findByCreator');

        $dispatcher = new EventDispatcher();
        $dispatcher->addListener(YopassEvents::SHARE_LIST_QUERY, static function (ShareListQueryEvent $event) use ($share): void {
            $event->overrideList([$share], 1);
        });

        $lister = new ShareLister($repository, $dispatcher);
        $result = $lister->list($user, 0, 1);

        self::assertSame([$share], $result['shares']);
        self::assertSame(1, $result['total']);
    }

    public function testListResultEventCanFilterShares(): void
    {
        $user = new TestUser('viewer');
        $keep = new SecureShare('00000000-0000-4000-8000-000000000003', $user);
        $keep->setCiphertext('x')->setExpiresAt(new DateTimeImmutable('+1 hour'))->setMaxReads(1);
        $drop = new SecureShare('00000000-0000-4000-8000-000000000004', $user);
        $drop->setCiphertext('y')->setExpiresAt(new DateTimeImmutable('+1 hour'))->setMaxReads(1);

        $repository = $this->createMock(ShareRepositoryInterface::class);
        $repository->method('findByCreator')->willReturn([$keep, $drop]);

        $dispatcher = new EventDispatcher();
        $dispatcher->addListener(YopassEvents::SHARE_LIST_RESULT, static function (ShareListResultEvent $event) use ($keep): void {
            $event->setShares([$keep]);
            $event->setTotal(1);
        });

        $lister = new ShareLister($repository, $dispatcher);
        $result = $lister->list($user, 0, 1);

        self::assertSame([$keep], $result['shares']);
        self::assertSame(1, $result['total']);
    }

    public function testListQueryEventCarriesThePageAndPageSize(): void
    {
        $user       = new TestUser('viewer');
        $repository = $this->createMock(ShareRepositoryInterface::class);
        $repository->expects(self::once())->method('countByCreator')->willReturn(25);
        $repository->expects(self::once())->method('findByCreatorPaginated')->with($user, 10, 20)->willReturn([]);

        $seen       = [];
        $dispatcher = new EventDispatcher();
        $dispatcher->addListener(YopassEvents::SHARE_LIST_QUERY, static function (ShareListQueryEvent $event) use (&$seen): void {
            $seen = [$event->getPage(), $event->getPageSize(), $event->getOffset(), $event->isPaginated()];
        });

        (new ShareLister($repository, $dispatcher))->list($user, 10, 3);

        self::assertSame([3, 10, 20, true], $seen);
    }

    public function testListQueryEventWithoutPaginationIsBackwardCompatible(): void
    {
        $user  = new TestUser('viewer');
        $event = new ShareListQueryEvent($user, $user);

        self::assertSame(1, $event->getPage());
        self::assertSame(0, $event->getPageSize());
        self::assertSame(0, $event->getOffset());
        self::assertFalse($event->isPaginated());

        $unpaginated = new ShareListQueryEvent($user, $user, 0, 5);
        self::assertSame(1, $unpaginated->getPage());

        $clamped = new ShareListQueryEvent($user, $user, -5, -2);
        self::assertSame(0, $clamped->getPageSize());
        self::assertSame(1, $clamped->getPage());
    }

    public function testListRefusesANonUserSubjectWithoutOverride(): void
    {
        $user       = new TestUser('viewer');
        $repository = $this->createMock(ShareRepositoryInterface::class);
        $repository->expects(self::never())->method('findByCreator');

        $dispatcher = new EventDispatcher();
        $dispatcher->addListener(YopassEvents::SHARE_LIST_QUERY, static function (ShareListQueryEvent $event): void {
            $event->setListSubject(new stdClass());
        });

        $this->expectException(LogicException::class);
        (new ShareLister($repository, $dispatcher, TestUser::class))->list($user, 0, 1);
    }

    public function testListAcceptsANonUserSubjectWhenTheListenerOverrides(): void
    {
        $user       = new TestUser('viewer');
        $repository = $this->createMock(ShareRepositoryInterface::class);

        $dispatcher = new EventDispatcher();
        $dispatcher->addListener(YopassEvents::SHARE_LIST_QUERY, static function (ShareListQueryEvent $event): void {
            $event->setListSubject(new stdClass());
            $event->overrideList([], 0);
        });

        self::assertSame(0, (new ShareLister($repository, $dispatcher, TestUser::class))->list($user, 0, 1)['total']);
    }

    public function testPageIsClampedSoTheOffsetNeverOverflows(): void
    {
        $user = new TestUser('viewer');

        $event = new ShareListQueryEvent($user, $user, 20, PHP_INT_MAX);
        self::assertSame(ShareListQueryEvent::MAX_PAGE, $event->getPage());
        self::assertSame((ShareListQueryEvent::MAX_PAGE - 1) * 20, $event->getOffset());

        $huge = new ShareListQueryEvent($user, $user, PHP_INT_MAX, PHP_INT_MAX);
        self::assertSame(1, $huge->getPage());
        self::assertSame(0, $huge->getOffset());

        $repository = $this->createMock(ShareRepositoryInterface::class);
        $repository->method('countByCreator')->willReturn(1);
        $repository->expects(self::once())->method('findByCreatorPaginated')
            ->with($user, 20, (ShareListQueryEvent::MAX_PAGE - 1) * 20)->willReturn([]);

        (new ShareLister($repository, new EventDispatcher()))->list($user, 20, PHP_INT_MAX);
    }

    public function testOwnTotalDefaultsToTheViewerTotal(): void
    {
        $user       = new TestUser('viewer');
        $repository = $this->createMock(ShareRepositoryInterface::class);
        $repository->expects(self::once())->method('countByCreator')->willReturn(4);
        $repository->method('findByCreatorPaginated')->willReturn([]);

        self::assertSame(4, (new ShareLister($repository, new EventDispatcher()))->list($user, 10, 1)['own_total']);
    }

    public function testOwnTotalIsCountedWhenAListenerOverridesTheList(): void
    {
        $user       = new TestUser('viewer');
        $repository = $this->createMock(ShareRepositoryInterface::class);
        $repository->expects(self::once())->method('countByCreator')->with($user)->willReturn(0);

        $dispatcher = new EventDispatcher();
        $dispatcher->addListener(YopassEvents::SHARE_LIST_QUERY, static function (ShareListQueryEvent $event): void {
            $event->overrideList([], 5);
        });

        self::assertSame(0, (new ShareLister($repository, $dispatcher))->list($user, 0, 1)['own_total']);
    }

    public function testOwnTotalSetByAListenerWins(): void
    {
        $user       = new TestUser('viewer');
        $repository = $this->createMock(ShareRepositoryInterface::class);
        $repository->expects(self::never())->method('countByCreator');

        $dispatcher = new EventDispatcher();
        $dispatcher->addListener(YopassEvents::SHARE_LIST_QUERY, static function (ShareListQueryEvent $event): void {
            self::assertNull($event->getOwnTotal());
            $event->overrideList([], 9);
            $event->setOwnTotal(-3);
        });

        self::assertSame(0, (new ShareLister($repository, $dispatcher))->list($user, 0, 1)['own_total']);
    }

    /**
     * 2.5.0 (ZMT-M3): a state-filtered list asks a state-filtering repository for one page and the state's total.
     */
    public function testAStateFilteredListPagesInTheRepositoryQuery(): void
    {
        $user  = new TestUser('viewer');
        $now   = new DateTimeImmutable('2026-12-18 12:00:00');
        $share = $this->share(1, $user, '+1 hour');

        $repository = $this->createMockForIntersectionOfInterfaces([ShareRepositoryInterface::class, StateFilteringShareRepositoryInterface::class]);
        $repository->expects(self::once())->method('countByCreatorInState')->with($user, false, $now)->willReturn(31);
        $repository->expects(self::once())->method('findByCreatorInStatePaginated')->with($user, false, $now, 10, 20)->willReturn([$share]);
        $repository->expects(self::never())->method('findByCreator');
        $repository->expects(self::once())->method('countByCreator')->with($user)->willReturn(40);

        $seen       = [];
        $dispatcher = new EventDispatcher();
        $dispatcher->addListener(YopassEvents::SHARE_LIST_QUERY, static function (ShareListQueryEvent $event) use (&$seen): void {
            $seen = [$event->getPageSize(), $event->getState(), $event->getStateInstant()];
        });

        $result = (new ShareLister($repository, $dispatcher))->list($user, 10, 3, [], null, ShareListQueryEvent::STATE_INACTIVE, $now);

        self::assertSame([$share], $result['shares']);
        self::assertSame(31, $result['total']);
        self::assertSame(40, $result['own_total'], 'What "delete all" removes is not the filtered total.');
        self::assertSame([10, 'inactive', $now], $seen, 'A host listener sees the real page size and the state.');
    }

    public function testAStateFilteredListWithoutPaginationLoadsTheStatesSharesOnly(): void
    {
        $user       = new TestUser('viewer');
        $repository = $this->createMockForIntersectionOfInterfaces([ShareRepositoryInterface::class, StateFilteringShareRepositoryInterface::class]);
        $repository->method('countByCreatorInState')->willReturnOnConsecutiveCalls(2, 0);
        $repository->expects(self::once())->method('findByCreatorInStatePaginated')->with($user, true, self::anything(), 2, 0)->willReturn([]);
        $lister = new ShareLister($repository, new EventDispatcher());

        self::assertSame(2, $lister->list($user, 0, 1, [], null, ShareListQueryEvent::STATE_ACTIVE)['total']);
        self::assertSame([], $lister->list($user, 0, 1, [], null, ShareListQueryEvent::STATE_ACTIVE)['shares'], 'Nothing in that state: no page query.');
    }

    /**
     * 2.5.0 (ZMT-M3): a repository that cannot filter by state is scanned in pages, newest first, never all at once.
     */
    public function testARepositoryWithoutStateFilteringIsScannedInPages(): void
    {
        $user = new TestUser('viewer');
        $now  = new DateTimeImmutable();
        // 60 shares, newest first: every third one is expired.
        $shares     = array_map(fn (int $i): SecureShare => $this->share($i, $user, $i % 3 === 0 ? '-1 hour' : '+1 hour'), range(1, 60));
        $repository = $this->createMock(ShareRepositoryInterface::class);
        $repository->expects(self::never())->method('findByCreator');
        $repository->method('findByCreatorPaginated')->willReturnCallback(static fn (object $creator, int $limit, int $offset): array => array_slice($shares, $offset, $limit));

        $lister = new ShareLister($repository, new EventDispatcher());
        $active = $lister->list($user, 15, 3, [], null, ShareListQueryEvent::STATE_ACTIVE, $now);
        self::assertSame(40, $active['total']);
        self::assertCount(10, $active['shares']);
        self::assertSame($shares[45], $active['shares'][0]);

        $all = $lister->list($user, 0, 1, [], null, ShareListQueryEvent::STATE_INACTIVE, $now);
        self::assertSame(20, $all['total']);
        self::assertCount(20, $all['shares']);
    }

    public function testTheScanStopsAtItsCap(): void
    {
        $user       = new TestUser('viewer');
        $share      = $this->share(1, $user, '+1 hour');
        $repository = $this->createMock(ShareRepositoryInterface::class);
        $repository->expects(self::exactly(ShareLister::STATE_SCAN_CAP / 50))->method('findByCreatorPaginated')->willReturn(array_fill(0, 50, $share));

        $result = (new ShareLister($repository, new EventDispatcher()))->list($user, 20, 1, [], null, ShareListQueryEvent::STATE_ACTIVE);

        self::assertSame(ShareLister::STATE_SCAN_CAP, $result['total']);
        self::assertCount(20, $result['shares']);
    }

    /**
     * 2.5.1 (ZMT-v-L3): the scan notice is logged once per worker, and every scanned share that is not returned leaves
     * the host entity manager. 2.5.2 (ZMU-L1): except the ones that manager held before the scan.
     */
    public function testTheScanDetachesWhatItDoesNotReturnAndNoticesOnce(): void
    {
        $user   = new TestUser('viewer');
        $now    = new DateTimeImmutable();
        $shares = [];
        for ($i = 0; $i < 60; ++$i) {
            $shares[] = $this->share($i, $user, $i % 2 === 0 ? '+1 hour' : '-1 hour');
        }
        $repository = $this->createMock(ShareRepositoryInterface::class);
        $repository->method('findByCreatorPaginated')->willReturnCallback(static fn (object $creator, int $limit, int $offset): array => array_slice($shares, $offset, $limit));

        $detached = [];
        $unit     = $this->createMock(UnitOfWork::class);
        $unit->method('getIdentityMap')->willReturn([stdClass::class => [new stdClass()], SecureShare::class => [$shares[1], $shares[58]]]);
        $manager = $this->createMock(EntityManagerInterface::class);
        $manager->method('getUnitOfWork')->willReturn($unit);
        $manager->method('contains')->willReturnCallback(static fn (object $share): bool => $share !== $shares[59]);
        $manager->method('detach')->willReturnCallback(static function (object $share) use (&$detached): void {
            $detached[] = $share;
        });
        $doctrine = $this->createMock(ManagerRegistry::class);
        $doctrine->method('getManagerForClass')->willReturn($manager);
        $logger = new SecretCapturingLogger();

        $lister = new ShareLister($repository, new EventDispatcher(), null, null, $logger, $doctrine);
        $result = $lister->list($user, 5, 1, [], null, ShareListQueryEvent::STATE_ACTIVE, $now);
        $lister->list($user, 5, 1, [], null, ShareListQueryEvent::STATE_ACTIVE, $now);

        self::assertSame(30, $result['total']);
        self::assertCount(5, $result['shares']);
        self::assertCount(2 * (60 - 5 - 1 - 2), $detached, 'Every scanned share but the page, one the manager does not hold and two it held before.');
        self::assertNotContains($shares[1], $detached);
        self::assertNotContains($shares[58], $detached);
        foreach ($result['shares'] as $share) {
            self::assertNotContains($share, $detached);
        }
        self::assertCount(1, $logger->records);
        self::assertSame('notice', $logger->records[0]['level']);
        self::assertSame(ShareLister::STATE_SCAN_CAP, $logger->records[0]['context']['cap']);
    }

    public function testAListStateNeedsAKnownValueAndAnInstant(): void
    {
        foreach ([['active', null], ['all', new DateTimeImmutable()]] as [$state, $instant]) {
            try {
                new ShareListQueryEvent(new TestUser('viewer'), new TestUser('viewer'), 10, 1, [], $state, $instant);
                self::fail(sprintf('State "%s" was accepted.', $state));
            } catch (InvalidArgumentException) {
                self::addToAssertionCount(1);
            }
        }
    }

    private function share(int $number, TestUser $creator, string $expires): SecureShare
    {
        $share = new SecureShare(sprintf('00000000-0000-4000-8000-%012d', $number), $creator);
        $share->setCiphertext('x')->setExpiresAt(new DateTimeImmutable($expires))->setMaxReads(1);

        return $share;
    }
}
