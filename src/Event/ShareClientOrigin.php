<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Event;

/**
 * Where a lifecycle write came from when it came through the client API (2.5.0, FR-YC-060, Q-YC-9): the client
 * channel (e.g. `desktop`), the non-secret token id, the context of the request and, on create, the chosen audience
 * value. Scalars only, never a token, a body value or an IP. Web and console writes carry none.
 */
final readonly class ShareClientOrigin
{
    public function __construct(
        public string $channel,
        public string $tokenId,
        public ?string $contextKey = null,
        public ?string $audience = null,
    ) {
    }
}
