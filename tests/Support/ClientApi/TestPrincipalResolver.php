<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Tests\Support\ClientApi;

use Nowo\YopassBundle\ClientApi\Contract\YopassClientPrincipalResolverInterface;
use Nowo\YopassBundle\ClientApi\Contract\YopassClientTokenRevokerInterface;
use Nowo\YopassBundle\ClientApi\Contract\YopassModuleForbiddenException;
use Nowo\YopassBundle\ClientApi\Model\YopassClientPrincipal;
use Nowo\YopassBundle\ClientApi\Model\YopassClientRequest;

use function array_key_exists;
use function array_keys;

/**
 * Test tokens of the client API: a fixed table of bearer tokens (test values, not secrets) and a revoker that removes
 * them. The tables are public so a test can flip a grant mid-way.
 */
final class TestPrincipalResolver implements YopassClientPrincipalResolverInterface, YopassClientTokenRevokerInterface
{
    public const ROLES = ['ROLE_YOPASS', 'ROLE_YOPASS_CREATE', 'ROLE_YOPASS_REVOKE'];

    /** @var array<string, array{0: string, 1: bool, 2: bool, 3?: ?string, 4?: list<string>}> bearer => [user, read, write, bound context, roles] */
    public array $tokens = [
        'test-token-ann'      => ['ann', true, true],
        'test-token-ann-ro'   => ['ann', true, false],
        'test-token-ann-wo'   => ['ann', false, true],
        'test-token-bob'      => ['bob', true, true],
        'test-token-bound'    => ['ann', true, true, 'acme'],
        'test-token-nocreate' => ['carol', true, true, null, ['ROLE_YOPASS']],
        'test-token-noaccess' => ['dave', true, true, null, []],
        'test-token-norevoke' => ['frank', true, true, null, ['ROLE_YOPASS', 'ROLE_YOPASS_CREATE']],
    ];

    /** @var array<string, string|null> bearer => user of a validated token whose person lost the module (null: no principal) */
    public array $forbidden = [
        'test-token-closed'      => 'erin',
        'test-token-closed-anon' => null,
    ];

    /** @var list<string> */
    public array $revoked = [];

    /** Whether a revoked token stops resolving (false: a test spends the logout budget of one token). */
    public bool $revokeRemoves = true;

    /** @var list<YopassClientRequest> */
    public array $requests = [];

    public function resolve(string $bearer, YopassClientRequest $request): ?YopassClientPrincipal
    {
        $this->requests[] = $request;
        if (array_key_exists($bearer, $this->forbidden)) {
            $user = $this->forbidden[$bearer];

            throw new YopassModuleForbiddenException($user === null ? null : new YopassClientPrincipal($user, 'id-' . $bearer, true, true, 'desktop'));
        }
        $token = $this->tokens[$bearer] ?? null;
        if ($token === null) {
            return null;
        }

        return new YopassClientPrincipal($token[0], 'id-' . $bearer, $token[1], $token[2], 'desktop', $token[3] ?? null, $token[0] . '@example.test', $token[4] ?? self::ROLES);
    }

    public function revoke(YopassClientPrincipal $principal): void
    {
        $this->revoked[] = $principal->tokenId;
        if (!$this->revokeRemoves) {
            return;
        }
        foreach ([...array_keys($this->tokens), ...array_keys($this->forbidden)] as $bearer) {
            if ('id-' . $bearer === $principal->tokenId) {
                unset($this->tokens[$bearer], $this->forbidden[$bearer]);
            }
        }
    }
}
