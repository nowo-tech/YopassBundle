<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Service;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use LogicException;
use Nowo\YopassBundle\Creator\CreatorId;
use Nowo\YopassBundle\Creator\CreatorReferenceResolverInterface;
use Nowo\YopassBundle\Entity\SecureShare;
use Nowo\YopassBundle\Event\ShareListQueryEvent;
use Nowo\YopassBundle\Event\ShareListResultEvent;
use Nowo\YopassBundle\Event\YopassEvents;
use Nowo\YopassBundle\Repository\ShareRepositoryInterface;
use Nowo\YopassBundle\Repository\StateFilteringShareRepositoryInterface;
use Nowo\YopassBundle\Share\ShareView;
use Nowo\YopassBundle\Support\CreatorSubjectGuard;
use Psr\Log\LoggerInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use WeakReference;

use function array_key_exists;
use function count;
use function in_array;

/**
 * Loads shares for the manage list, dispatching events so applications can customize queries and filtering.
 */
final class ShareLister
{
    /**
     * 2.5.0 (ZMT-M3): most shares a state-filtered list scans on a repository without
     * {@see StateFilteringShareRepositoryInterface} (newest first); the answer then covers those shares only. 1000 in
     * 2.5.0, 200 since 2.5.1 (ZMT-v-L3).
     */
    public const STATE_SCAN_CAP = 200;

    /** 2.5.0: shares loaded per step of that scan. */
    private const STATE_SCAN_CHUNK = 50;

    /** 2.5.1: whether the scan notice was logged by this worker. */
    private bool $scanNoticed = false;

    /**
     * Creates the lister with the repository, the event dispatcher and the configured creator class
     * ({@code nowo_yopass.user_class}, accepted as a list subject besides the viewer).
     *
     * @param LoggerInterface|null $logger 2.5.1: one notice per worker when a repository without
     *                                     {@see StateFilteringShareRepositoryInterface} is scanned (never share content)
     * @param ManagerRegistry|null $doctrine 2.5.1: detaches the scanned shares not returned that the scan loaded into a
     *                                       host entity manager (2.5.2: never one it already held)
     */
    public function __construct(
        private readonly ShareRepositoryInterface $shareRepository,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly ?string $creatorClass = null,
        private readonly ?CreatorReferenceResolverInterface $creators = null,
        private readonly ?LoggerInterface $logger = null,
        private readonly ?ManagerRegistry $doctrine = null,
    ) {
    }

    /**
     * Lists the viewer's shares (one page) letting listeners alter the query and the result.
     *
     * A list subject other than the viewer or a {@code nowo_yopass.user_class} instance is refused with a
     * LogicException unless a listener supplied the result ({@see ShareListQueryEvent::overrideList()}).
     *
     * @param array<string, mixed> $filters Data of the host filter form (ShareListFiltersEvent), handed to the query event
     * @param object|null $listSubject 2.5.0: the initial list subject (default: the viewer); the client API passes the
     *                                 principal's {@see CreatorId}, its viewer being a
     *                                 stand-in security user
     * @param ShareListQueryEvent::STATE_*|null $state 2.5.0 (ZMT-M3): only the shares in this state at `$now`, filtered
     *                                                 in the query (one page loaded, `total` counts that state)
     *
     * @throws LogicException When a listener set an unsupported list subject without overriding the list
     *
     * @return array{shares: list<SecureShare>, total: int, own_total: int}
     */
    public function list(UserInterface $viewer, int $pageSize, int $page, array $filters = [], ?object $listSubject = null, ?string $state = null, ?DateTimeImmutable $now = null): array
    {
        $subject    = $listSubject ?? $viewer;
        $queryEvent = new ShareListQueryEvent($viewer, $subject, $pageSize, $page, $filters, $state, $state === null ? null : ($now ?? new DateTimeImmutable()));
        $this->eventDispatcher->dispatch($queryEvent, YopassEvents::SHARE_LIST_QUERY);

        if (!$queryEvent->hasOverride()) {
            CreatorSubjectGuard::assertSupported(
                $queryEvent->getListSubject(),
                $viewer,
                $this->creatorClass,
                'Load tenant / team scoped shares with your own query and call ShareListQueryEvent::overrideList(), or use a custom ShareRepositoryInterface.',
            );
        }

        if ($queryEvent->hasOverride()) {
            $shares = $queryEvent->getOverrideShares();
            $total  = $queryEvent->getOverrideTotal();
        } elseif ($queryEvent->getState() !== null) {
            [$shares, $total] = $this->inState($queryEvent);
        } elseif ($pageSize > 0) {
            $creator = $this->creator($queryEvent->getListSubject());
            $total   = $this->shareRepository->countByCreator($creator);
            $shares  = $this->shareRepository->findByCreatorPaginated($creator, $pageSize, $queryEvent->getOffset());
        } else {
            $creator = $this->creator($queryEvent->getListSubject());
            $shares  = $this->shareRepository->findByCreator($creator);
            $total   = count($shares);
        }

        // What "delete all" would remove: a listener's figure, else the default query's total, else a count.
        $ownTotal = $queryEvent->getOwnTotal()
            ?? (!$queryEvent->hasOverride() && $queryEvent->getState() === null && $queryEvent->getListSubject() === $subject
                ? $total
                : $this->shareRepository->countByCreator($this->creator($subject)));

        $resultEvent = new ShareListResultEvent($viewer, $shares, $total);
        $this->eventDispatcher->dispatch($resultEvent, YopassEvents::SHARE_LIST_RESULT);

        return [
            'shares'    => $resultEvent->getShares(),
            'total'     => $resultEvent->getTotal(),
            'own_total' => $ownTotal,
        ];
    }

    /**
     * 2.5.0 (ZMT-M3): one page of the subject's shares in the event's state, and their total: in the repository's own
     * query when it can filter by state, else by a capped scan in pages (never the whole list at once).
     *
     * @return array{list<SecureShare>, int}
     */
    private function inState(ShareListQueryEvent $event): array
    {
        $creator  = $this->creator($event->getListSubject());
        $active   = $event->getState() === ShareListQueryEvent::STATE_ACTIVE;
        $now      = $event->getStateInstant() ?? new DateTimeImmutable();
        $pageSize = $event->getPageSize();
        if ($this->shareRepository instanceof StateFilteringShareRepositoryInterface) {
            $total = $this->shareRepository->countByCreatorInState($creator, $active, $now);
            $limit = $pageSize > 0 ? $pageSize : $total;

            return [$limit > 0 ? $this->shareRepository->findByCreatorInStatePaginated($creator, $active, $now, $limit, $event->getOffset()) : [], $total];
        }

        $this->noticeScan();
        $manager            = $this->doctrine?->getManagerForClass(SecureShare::class);
        $manager            = $manager instanceof EntityManagerInterface ? $manager : null;
        [$held, $unchanged] = $manager instanceof EntityManagerInterface ? $this->releaseUnusedShares($manager) : [[], []];
        $page               = [];
        $matches            = 0;
        for ($scanned = 0; $scanned < self::STATE_SCAN_CAP; $scanned += self::STATE_SCAN_CHUNK) {
            $chunk = $this->shareRepository->findByCreatorPaginated($creator, self::STATE_SCAN_CHUNK, $scanned);
            foreach ($chunk as $share) {
                if ($manager instanceof EntityManagerInterface && $manager->isOpen() && in_array($share, $unchanged, true)) {
                    // The query does not update an instance the manager already holds.
                    $manager->refresh($share);
                }
                if ((ShareView::fromShare($share, $now)->state === ShareView::STATE_ACTIVE) === $active) {
                    if ($matches >= $event->getOffset() && ($pageSize === 0 || count($page) < $pageSize)) {
                        $page[] = $share;
                    }
                    ++$matches;
                }
                if ($manager instanceof EntityManagerInterface && !in_array($share, $page, true) && !in_array($share, $held, true) && $manager->contains($share)) {
                    // 2.5.1 (ZMT-v-L3): the scan never keeps every loaded ciphertext in the identity map.
                    $manager->detach($share);
                }
            }
            if (count($chunk) < self::STATE_SCAN_CHUNK) {
                break;
            }
        }

        return [$page, $matches];
    }

    /**
     * 2.5.1 (ZMT-v-L3): the scan is a fallback; a notice (once per worker) recommends the repository interface.
     */
    private function noticeScan(): void
    {
        if ($this->scanNoticed) {
            return;
        }
        // @igor-ignore - A once-per-worker log flag; it never holds request or share data.
        $this->scanNoticed = true;
        $this->logger?->notice('Yopass: the share repository {repository} does not implement StateFilteringShareRepositoryInterface, so a list by state scans at most {cap} shares in memory. Implement the interface to filter in the query (see docs/CONFIGURATION.md).', [
            'repository' => $this->shareRepository::class,
            'cap'        => self::STATE_SCAN_CAP,
        ]);
    }

    /**
     * 2.5.2 (ZMU-L1, ZNX-L1): what the host entity manager still holds once the shares nobody uses any more left it. A
     * share is let go only when it has no pending change and nothing but the manager references it, so one an earlier
     * request left behind is loaded again with its current state, and a change the application made (or still can make)
     * is never dropped. Decided from the manager alone: no state is kept between requests.
     *
     * @return array{list<SecureShare>, list<SecureShare>} every share still held, and those of them without a change
     */
    private function releaseUnusedShares(EntityManagerInterface $manager): array
    {
        $unit      = $manager->getUnitOfWork();
        $held      = [];
        $unchanged = [];
        foreach ($this->managedShares($manager) as $reference) {
            $share = $reference->get();
            if ($share instanceof SecureShare && $this->isUnchanged($manager, $share)) {
                $id       = $unit->getEntityIdentifier($share);
                $original = $unit->getOriginalEntityData($share);
                $manager->detach($share);
                // Our own variable must not count as a reference.
                unset($share);
                $share = $reference->get();
                if ($share instanceof SecureShare) {
                    // Still there without the manager: the application holds it, so it is managed again as it was.
                    $unit->registerManaged($share, $id, $original);
                    $unchanged[] = $share;
                }
            }
            if ($share instanceof SecureShare) {
                $held[] = $share;
            }
        }

        return [$held, $unchanged];
    }

    /**
     * Weak references only: a copy of the identity map would itself keep every share alive.
     *
     * @return list<WeakReference<SecureShare>>
     */
    private function managedShares(EntityManagerInterface $manager): array
    {
        $references = [];
        foreach ($manager->getUnitOfWork()->getIdentityMap() as $entities) {
            foreach ($entities as $entity) {
                if ($entity instanceof SecureShare) {
                    $references[] = WeakReference::create($entity);
                }
            }
        }

        return $references;
    }

    /**
     * Whether a managed share has nothing to write, compared as Doctrine does at a flush. Also false, so the share
     * is left alone, for one not stored yet (within a flush it already has original data), one not loaded yet (a
     * reference, no original data) and one marked read-only (letting it go would lose the mark).
     */
    private function isUnchanged(EntityManagerInterface $manager, SecureShare $share): bool
    {
        $unit     = $manager->getUnitOfWork();
        $original = $unit->getOriginalEntityData($share);
        if ($original === [] || !$manager->contains($share) || $unit->isScheduledForInsert($share) || $unit->isScheduledForUpdate($share) || $unit->isReadOnly($share)) {
            return false;
        }
        $metadata = $manager->getClassMetadata($share::class);
        foreach ([...$metadata->getFieldNames(), ...$metadata->getAssociationNames()] as $name) {
            if (array_key_exists($name, $original) && $metadata->getFieldValue($share, $name) !== $original[$name]) {
                return false;
            }
        }

        return true;
    }

    /**
     * The creator to query for a user: refused (AccessDeniedException) unless it is accepted (JX-Y6, every driver).
     */
    private function creator(object $user): object
    {
        return $this->creators?->reference($user) ?? $user;
    }
}
