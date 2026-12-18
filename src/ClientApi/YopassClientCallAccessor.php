<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\ClientApi;

use Nowo\YopassBundle\ClientApi\Model\YopassClientCall;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Reads the checked client API call of the current request (2.5.0, FR-YC-014), for host listeners on
 * `share_list_query` / `share_access_check`: on an API request they take the tenant from the call's context instead
 * of the person's web session context. Null outside the client API. Reads the main request each time (no state).
 */
final readonly class YopassClientCallAccessor
{
    public function __construct(private RequestStack $requestStack)
    {
    }

    public function current(): ?YopassClientCall
    {
        $call = $this->requestStack->getMainRequest()?->attributes->get(YopassClientCall::ATTRIBUTE);

        return $call instanceof YopassClientCall ? $call : null;
    }
}
