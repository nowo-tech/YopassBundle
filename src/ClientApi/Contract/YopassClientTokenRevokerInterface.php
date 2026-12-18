<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\ClientApi\Contract;

use Nowo\YopassBundle\ClientApi\Model\YopassClientPrincipal;

/**
 * Optional host port (2.5.0, FR-YC-015, Q-YC-11): revokes the presented token on `POST /logout`. Without it the logout
 * answers `204` and `/options` reports `server_logout: false`.
 */
interface YopassClientTokenRevokerInterface
{
    public function revoke(YopassClientPrincipal $principal): void;
}
