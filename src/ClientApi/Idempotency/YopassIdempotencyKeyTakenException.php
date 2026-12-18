<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\ClientApi\Idempotency;

use RuntimeException;
use Throwable;

/**
 * The idempotency key of this token already has a record (2.5.0): the request is a replay (same body), a reuse
 * (another body) or concurrent with the request that holds the key.
 *
 * @internal
 */
final class YopassIdempotencyKeyTakenException extends RuntimeException
{
    public function __construct(?Throwable $previous = null)
    {
        parent::__construct('idempotency_key_taken', 0, $previous);
    }
}
