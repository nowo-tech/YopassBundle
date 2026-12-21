<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Repository;

use DateTimeImmutable;
use Nowo\YopassBundle\Entity\SecureShare;
use Nowo\YopassBundle\Service\ShareExtender;

/**
 * Optional capability of a {@see ShareRepositoryInterface} (2.5.2, ZMU-L2): raise the max reads and move the expiration
 * of a share forward in one conditional write, for a storage without the bundle's write unit (transaction). There, two
 * separate writes could commit the raise while the extension is refused. {@see ShareExtender} uses it when both limits
 * are requested; a request for one limit uses that limit's own method. Implemented by the MongoDB repository.
 */
interface LimitsExtendingShareRepositoryInterface extends MaxReadsRaisingShareRepositoryInterface, ExpirationExtendingShareRepositoryInterface
{
    /**
     * Applies both limits, or none: only when the stored share is not revoked, still has the share's current max reads
     * and its stored expiration is earlier than `$expiresAt`. Returns false when nothing was updated.
     */
    public function extendLimits(SecureShare $share, int $maxReads, DateTimeImmutable $expiresAt): bool;
}
