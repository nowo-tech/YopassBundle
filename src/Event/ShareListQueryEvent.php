<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Event;

use DateTimeImmutable;
use InvalidArgumentException;
use Nowo\YopassBundle\Entity\SecureShare;
use Nowo\YopassBundle\Service\ShareLister;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Contracts\EventDispatcher\Event;

use function in_array;
use function intdiv;

use const PHP_INT_MAX;

/**
 * Dispatched before loading shares for the manage list.
 *
 * By default the bundle queries shares where {@see getListSubject()} is the creator.
 * Listeners may change the subject to another instance of the configured creator class (`nowo_yopass.user_class`)
 * or call {@see overrideList()} to skip the built-in repository query and supply a custom result set. A tenant / team
 * scope needs {@see overrideList()} (or a custom repository): any other subject makes
 * {@see ShareLister} throw a LogicException, because the creator queries would match
 * that entity's id against creator ids.
 *
 * {@see getPage()} / {@see getPageSize()} / {@see getOffset()} expose the requested page so an override can query
 * only that page (page size 0 = no pagination: return every share).
 *
 * 2.5.0 (ZMT-M3): the client API's filtered list (`?state=active|inactive`) sets {@see getState()} and
 * {@see getStateInstant()}. An override must then return only the shares in that state at that instant (active: not
 * revoked, `expiresAt` after the instant, a read left), one page of them, and their total; the API drops any row in
 * the other state, so an override that ignores the state shows short pages, never a wrong row.
 */
final class ShareListQueryEvent extends Event
{
    /** Highest page number honoured; larger values are clamped (no offset overflow, no 500 on ?page=PHP_INT_MAX). */
    public const MAX_PAGE = 1_000_000;

    /** 2.5.0: {@see getState()} for the active shares only. */
    public const STATE_ACTIVE = 'active';

    /** 2.5.0: {@see getState()} for the inactive (revoked, expired or consumed) shares only. */
    public const STATE_INACTIVE = 'inactive';

    /** @var list<SecureShare>|null */
    private ?array $overrideShares = null;

    private ?int $overrideTotal = null;

    private ?int $ownTotal = null;

    private readonly int $page;

    private readonly int $pageSize;

    /**
     * Creates the event for the viewer, the subject used for list queries and the requested page.
     *
     * @param int $pageSize Shares per page (0 = no pagination)
     * @param int $page 1-based page number
     * @param array<string, mixed> $filters Data of the host filter form ({@see ShareListFiltersEvent}; empty without fields)
     * @param string|null $state 2.5.0: `active` or `inactive`: only the shares in this state at `$stateInstant` (null: every share)
     *
     * @throws InvalidArgumentException when a state is given without an instant, or is unknown
     */
    public function __construct(
        private readonly UserInterface $viewer,
        private object $listSubject,
        int $pageSize = 0,
        int $page = 1,
        private readonly array $filters = [],
        private readonly ?string $state = null,
        private readonly ?DateTimeImmutable $stateInstant = null,
    ) {
        if ($state !== null && (!$stateInstant instanceof DateTimeImmutable || !in_array($state, [self::STATE_ACTIVE, self::STATE_INACTIVE], true))) {
            throw new InvalidArgumentException('A list state must be "active" or "inactive" and come with its instant.');
        }
        $this->pageSize = max(0, $pageSize);
        $maxPage        = $this->pageSize > 0 ? min(self::MAX_PAGE, intdiv(PHP_INT_MAX, $this->pageSize)) : 1;
        $this->page     = min(max(1, $page), max(1, $maxPage));
    }

    /**
     * Returns the requested 1-based page number (always 1 when the list is not paginated).
     */
    public function getPage(): int
    {
        return $this->pageSize > 0 ? $this->page : 1;
    }

    /**
     * Returns the number of shares per page (0 = no pagination).
     */
    public function getPageSize(): int
    {
        return $this->pageSize;
    }

    /**
     * Returns the 0-based offset of the requested page (0 when the list is not paginated).
     */
    public function getOffset(): int
    {
        return ($this->getPage() - 1) * $this->pageSize;
    }

    /**
     * Whether the manage list is paginated (list_page_size > 0).
     */
    public function isPaginated(): bool
    {
        return $this->pageSize > 0;
    }

    /**
     * 2.5.0 (ZMT-M3): the state the list is filtered on (`active`, `inactive`), or null for every share.
     *
     * @return string|null `active`, `inactive` or null
     */
    public function getState(): ?string
    {
        return $this->state;
    }

    /**
     * 2.5.0 (ZMT-M3): the instant {@see getState()} is computed for (null without a state).
     */
    public function getStateInstant(): ?DateTimeImmutable
    {
        return $this->stateInstant;
    }

    /**
     * Returns the user viewing the list.
     */
    public function getViewer(): UserInterface
    {
        return $this->viewer;
    }

    /**
     * Entity/object passed to ShareRepositoryInterface creator queries.
     */
    public function getListSubject(): object
    {
        return $this->listSubject;
    }

    /**
     * Replaces the subject passed to the repository creator queries: the viewer or another instance of the configured
     * creator class only (see the class description; use {@see overrideList()} for tenant / team scopes).
     */
    public function setListSubject(object $listSubject): void
    {
        // @igor-ignore - Request-scoped Event DTO; not a shared worker service.
        $this->listSubject = $listSubject;
    }

    /**
     * Whether a listener provided shares that replace the repository query.
     */
    public function hasOverride(): bool
    {
        return $this->overrideShares !== null;
    }

    /**
     * Returns the listener-provided shares that replace the repository query, if any.
     *
     * @return list<SecureShare>
     */
    public function getOverrideShares(): array
    {
        return $this->overrideShares ?? [];
    }

    /**
     * Returns the listener-provided total that replaces the repository count, if any.
     */
    public function getOverrideTotal(): int
    {
        return $this->overrideTotal ?? 0;
    }

    /**
     * Skip the default repository query and use the provided shares instead.
     *
     * When {@see isPaginated()}, $shares should be the requested page only and $total the overall count.
     *
     * @param list<SecureShare> $shares
     */
    public function overrideList(array $shares, int $total): void
    {
        // @igor-ignore - Request-scoped Event DTO; not a shared worker service.
        $this->overrideShares = $shares;
        // @igor-ignore - Request-scoped Event DTO; not a shared worker service.
        $this->overrideTotal = $total;
    }

    /**
     * Sets how many shares the viewer owns (what "delete all" would remove). The "Delete all" header action is hidden
     * at 0. Hosts that override or re-scope the list should set it; otherwise the bundle counts the viewer's shares.
     */
    public function setOwnTotal(int $ownTotal): void
    {
        // @igor-ignore - Request-scoped Event DTO; not a shared worker service.
        $this->ownTotal = max(0, $ownTotal);
    }

    /**
     * Returns the viewer's own share count set by a listener, or null when none was set.
     */
    public function getOwnTotal(): ?int
    {
        return $this->ownTotal;
    }

    /**
     * Returns the submitted data of the host filter fields ({@see ShareListFiltersEvent}); empty when the host added no
     * field or nothing was submitted. Apply it in an {@see overrideList()} / {@see setListSubject()} listener.
     *
     * @return array<string, mixed>
     */
    public function getFilters(): array
    {
        return $this->filters;
    }
}
