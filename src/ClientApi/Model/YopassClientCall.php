<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\ClientApi\Model;

use Nowo\YopassBundle\ClientApi\YopassClientCallAccessor;

/**
 * The checked client API call (2.5.0, FR-YC-014): the principal, the context of this request (null without a context
 * policy) and the validated `audience` list filter. Stored in the request attributes under {@see self::ATTRIBUTE}
 * (never in a service: FrankenPHP worker mode); host listeners read it through {@see YopassClientCallAccessor}.
 */
final readonly class YopassClientCall
{
    /** The request attribute holding the call. */
    public const ATTRIBUTE = '_nowo_yopass_client';

    public function __construct(
        public YopassClientPrincipal $principal,
        public ?string $contextKey,
        public ?string $audienceFilter = null,
    ) {
    }

    /**
     * The same call with a list audience filter.
     */
    public function withAudienceFilter(?string $audience): self
    {
        return new self($this->principal, $this->contextKey, $audience);
    }
}
