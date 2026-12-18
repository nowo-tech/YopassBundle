<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\ClientApi\Contract;

use Nowo\YopassBundle\ClientApi\Model\YopassClientPrincipal;
use Nowo\YopassBundle\ClientApi\Model\YopassClientRequest;

/**
 * Host port (2.5.0, FR-YC-010): validates a client API bearer token on every request. The bundle issues and stores no
 * token, and caches nothing across requests. Setting `nowo_yopass.client_api.principal_resolver` turns the API on.
 */
interface YopassClientPrincipalResolverInterface
{
    /**
     * The principal of a token (1–4096 bytes, as sent), or null for an unknown, expired or revoked token, a token of
     * another client family, a disabled or deleted account (`401 invalid_token`).
     *
     * @throws YopassModuleForbiddenException when the token is valid but secret sharing is closed to its person
     */
    public function resolve(string $bearer, YopassClientRequest $request): ?YopassClientPrincipal;
}
