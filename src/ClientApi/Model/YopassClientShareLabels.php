<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\ClientApi\Model;

/**
 * Host labels of one share row (2.5.0, FR-YC-016): who it is shared with, and the creator as the host shows them.
 * `creatorId` is the host's public id of the person, never the bundle's stored creator id. Null members are sent as
 * `null`.
 */
final readonly class YopassClientShareLabels
{
    public function __construct(
        public ?YopassClientAudience $sharedWith = null,
        public ?string $creatorId = null,
        public ?string $creatorName = null,
    ) {
    }
}
