<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\ClientApi\Model;

use InvalidArgumentException;

use function preg_match;

/**
 * One context (tenant) the principal may switch to (2.5.0, FR-YC-013), listed by `GET /options` `contexts`.
 */
final readonly class YopassClientContext
{
    /**
     * @throws InvalidArgumentException when the key breaks {@see YopassClientPrincipal::CONTEXT_PATTERN}
     */
    public function __construct(
        public string $key,
        public string $label,
    ) {
        if (preg_match(YopassClientPrincipal::CONTEXT_PATTERN, $key) !== 1) {
            throw new InvalidArgumentException('A client context key must match ' . YopassClientPrincipal::CONTEXT_PATTERN . '.');
        }
    }
}
