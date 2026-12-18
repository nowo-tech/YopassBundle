<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Service;

use LogicException;
use Nowo\YopassBundle\Creator\CreatorId;
use Nowo\YopassBundle\Creator\CreatorReferenceResolverInterface;
use Nowo\YopassBundle\Entity\SecureShare;
use Nowo\YopassBundle\Event\ShareListQueryEvent;
use Nowo\YopassBundle\Event\ShareListResultEvent;
use Nowo\YopassBundle\Event\YopassEvents;
use Nowo\YopassBundle\Repository\ShareRepositoryInterface;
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
     *
     * @throws LogicException When a listener set an unsupported list subject without overriding the list
     *
     * @return array{shares: list<SecureShare>, total: int, own_total: int}
     */
    public function list(UserInterface $viewer, int $pageSize, int $page, array $filters = [], ?object $listSubject = null): array
    {
        $subject    = $listSubject ?? $viewer;
        $queryEvent = new ShareListQueryEvent($viewer, $subject, $pageSize, $page, $filters);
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
            ?? (!$queryEvent->hasOverride() && $queryEvent->getListSubject() === $subject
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
     * The creator to query for a user: refused (AccessDeniedException) unless it is accepted (JX-Y6, every driver).
     */
    private function creator(object $user): object
    {
        return $this->creators?->reference($user) ?? $user;
    }
}
