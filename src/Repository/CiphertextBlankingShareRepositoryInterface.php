<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Repository;

use DateTimeImmutable;

/**
 * 2.5.0 (Q-YC-14, data minimisation): a repository that blanks the stored ciphertext of shares that can no longer be
 * read. Implemented by the Doctrine ORM and MongoDB ODM repositories; the purge command calls it. A custom repository
 * may implement it too.
 *
 * Revoke and the last read blank the ciphertext in the same write already; this sweep catches expired shares and the
 * revoked or consumed shares written before 2.5.0. The row (metadata) stays until retention removes it.
 */
interface CiphertextBlankingShareRepositoryInterface
{
    /**
     * Sets the ciphertext to `''` on every share that is expired at `$now`, revoked or without reads left, and still
     * holds one. Returns the number of shares blanked.
     */
    public function blankUnreadable(DateTimeImmutable $now): int;
}
