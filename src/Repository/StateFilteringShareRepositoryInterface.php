<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Repository;

use DateTimeImmutable;
use Nowo\YopassBundle\Entity\SecureShare;
use Nowo\YopassBundle\Service\ShareLister;

/**
 * 2.5.0 (ZMT-M3): a repository that filters a creator's shares by state in its own query, so a filtered list loads one
 * page, never the whole list. Implemented by the Doctrine ORM and MongoDB ODM repositories. A custom repository may
 * implement it; without it the client API's filtered list scans at most
 * {@see ShareLister::STATE_SCAN_CAP} shares (newest first) in pages.
 *
 * Active means: not revoked, `expiresAt` after `$now`, at least one read left. Inactive is every other share.
 */
interface StateFilteringShareRepositoryInterface
{
    /**
     * Counts the shares of the creator that are active (`$active` true) or inactive (false) at `$now`.
     */
    public function countByCreatorInState(object $creator, bool $active, DateTimeImmutable $now): int;

    /**
     * One page of the creator's active (`$active` true) or inactive (false) shares at `$now`, newest first.
     *
     * @return list<SecureShare>
     */
    public function findByCreatorInStatePaginated(object $creator, bool $active, DateTimeImmutable $now, int $limit, int $offset): array;
}
