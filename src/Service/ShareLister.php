<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Service;

use DateTimeImmutable;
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
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

use function count;

/**
 * Loads shares for the manage list, dispatching events so applications can customize queries and filtering.
 */
final readonly class ShareLister
{
    /**
     * 2.5.0 (ZMT-M3): most shares a state-filtered list scans on a repository without
     * {@see StateFilteringShareRepositoryInterface} (newest first); the answer then covers those shares only.
     */
    public const STATE_SCAN_CAP = 1000;

    /** 2.5.0: shares loaded per step of that scan. */
    private const STATE_SCAN_CHUNK = 50;

    /**
     * Creates the lister with the repository, the event dispatcher and the configured creator class
     * ({@code nowo_yopass.user_class}, accepted as a list subject besides the viewer).
     */
    public function __construct(
        private ShareRepositoryInterface $shareRepository,
        private EventDispatcherInterface $eventDispatcher,
        private ?string $creatorClass = null,
        private ?CreatorReferenceResolverInterface $creators = null,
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

        $page    = [];
        $matches = 0;
        for ($scanned = 0; $scanned < self::STATE_SCAN_CAP; $scanned += self::STATE_SCAN_CHUNK) {
            $chunk = $this->shareRepository->findByCreatorPaginated($creator, self::STATE_SCAN_CHUNK, $scanned);
            foreach ($chunk as $share) {
                if ((ShareView::fromShare($share, $now)->state === ShareView::STATE_ACTIVE) !== $active) {
                    continue;
                }
                if ($matches >= $event->getOffset() && ($pageSize === 0 || count($page) < $pageSize)) {
                    $page[] = $share;
                }
                ++$matches;
            }
            if (count($chunk) < self::STATE_SCAN_CHUNK) {
                break;
            }
        }

        return [$page, $matches];
    }

    /**
     * The creator to query for a user: refused (AccessDeniedException) unless it is accepted (JX-Y6, every driver).
     */
    private function creator(object $user): object
    {
        return $this->creators?->reference($user) ?? $user;
    }
}
