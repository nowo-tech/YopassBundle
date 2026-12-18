<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Service;

use Closure;
use Nowo\YopassBundle\Entity\SecureShare;
use Nowo\YopassBundle\Entity\ShareAccessLog;
use Psr\Log\LoggerInterface;
use Throwable;

use function substr;

/**
 * 2.4.2 (ZMO-L3): runs the work that follows a read already committed on its own (no write unit: MongoDB, a custom
 * driver on a non-relational platform). The read cannot be undone, so a failure of that work (the access log) is
 * logged as a warning and swallowed: the reader still receives the ciphertext, and the failure is never turned into an
 * error answer (a `409` `CONFLICT_001` would tell the reader to retry a read that is gone).
 *
 * The warning carries the first 12 hex characters of the share reference (SHA-256 of the id, as the access log's
 * `share_ref`) and the exception class: never the share id, the exception message or any share content. This class
 * never reads the ciphertext.
 */
final readonly class CommittedReadFollowUp
{
    public function __construct(
        private ?LoggerInterface $logger = null,
    ) {
    }

    /**
     * @param Closure(SecureShare): void $work
     */
    public function run(SecureShare $share, Closure $work): void
    {
        try {
            $work($share);
        } catch (Throwable $failure) {
            $this->logger?->warning('Yopass: the work after a committed read failed; the read is spent and the ciphertext is returned.', [
                'share_ref' => substr(ShareAccessLog::referenceFor($share->getId()), 0, 12),
                'exception' => $failure::class,
            ]);
        }
    }
}
