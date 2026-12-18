<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Tests\Support\ClientApi;

use Psr\Log\AbstractLogger;
use Stringable;

use function str_starts_with;

/**
 * Counts the SQL statements logged by Doctrine's DBAL logging middleware (SC-004 query budget).
 */
final class QueryCounter extends AbstractLogger
{
    public int $count = 0;

    public function log($level, string|Stringable $message, array $context = []): void
    {
        if (str_starts_with((string) $message, 'Executing')) {
            ++$this->count;
        }
    }
}
