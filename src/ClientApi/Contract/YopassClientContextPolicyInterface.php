<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\ClientApi\Contract;

use Nowo\YopassBundle\ClientApi\Model\YopassClientContext;
use Nowo\YopassBundle\ClientApi\Model\YopassClientPrincipal;
use Nowo\YopassBundle\Share\ShareView;

/**
 * Optional host port (2.5.0, FR-YC-013): the tenants of the client API. With a policy the context header is required on
 * every route except logout (bound tokens included, equal to their bound key); asked on every request.
 */
interface YopassClientContextPolicyInterface
{
    /**
     * The contexts the principal may switch to (`GET /options` `contexts`).
     *
     * @return list<YopassClientContext>
     */
    public function contextsFor(YopassClientPrincipal $principal): array;

    /**
     * Whether the principal may act in this context now (false: `403 context_forbidden`).
     */
    public function allows(YopassClientPrincipal $principal, string $contextKey): bool;

    /**
     * Whether the share belongs to this context (false: left out of lists, `404` on its own routes).
     */
    public function includes(YopassClientPrincipal $principal, string $contextKey, ShareView $share): bool;
}
