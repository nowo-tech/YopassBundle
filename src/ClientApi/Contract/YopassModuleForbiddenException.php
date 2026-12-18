<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\ClientApi\Contract;

use Nowo\YopassBundle\ClientApi\Model\YopassClientPrincipal;
use RuntimeException;

/**
 * Thrown by a principal resolver (2.5.0, FR-YC-012) **after** it validated the token, when secret sharing is closed to
 * its person now: every route except logout answers `403 module_forbidden` (no `WWW-Authenticate`; the client keeps its
 * token). Never thrown for an invalid token (no oracle).
 *
 * The validated principal, when the resolver passes it, spends the token's budget first, names the token in the denied
 * event, and lets `POST /logout` still revoke the token (FR-YC-047).
 */
final class YopassModuleForbiddenException extends RuntimeException
{
    public function __construct(
        public readonly ?YopassClientPrincipal $principal = null,
    ) {
        parent::__construct('module_forbidden');
    }
}
