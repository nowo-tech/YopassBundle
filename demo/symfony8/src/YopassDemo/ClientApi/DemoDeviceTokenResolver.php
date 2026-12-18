<?php

declare(strict_types=1);

namespace App\YopassDemo\ClientApi;

use App\Entity\User;
use Doctrine\Persistence\ManagerRegistry;
use Nowo\YopassBundle\ClientApi\Contract\YopassClientPrincipalResolverInterface;
use Nowo\YopassBundle\ClientApi\Contract\YopassClientTokenRevokerInterface;
use Nowo\YopassBundle\ClientApi\Model\YopassClientPrincipal;
use Nowo\YopassBundle\ClientApi\Model\YopassClientRequest;
use Psr\Cache\CacheItemPoolInterface;

use function hash;
use function hash_equals;
use function preg_match;
use function str_starts_with;
use function strlen;
use function substr;

/**
 * Demo only (2.5.0 client API): device tokens derived from YOPASS_DEMO_API_TOKEN, all for demo@example.com.
 *
 * - `<token>`              read and write;
 * - `<token>:ro`           read only;
 * - `<token>:tmp-<suffix>` read and write, for logout tests (revocations are kept in the cache pool).
 *
 * A real host resolves its own device tokens (hashed, expiring, per device) and maps its scopes to canRead / canWrite.
 * An empty YOPASS_DEMO_API_TOKEN accepts no token.
 */
final readonly class DemoDeviceTokenResolver implements YopassClientPrincipalResolverInterface, YopassClientTokenRevokerInterface
{
    private const DEMO_EMAIL = 'demo@example.com';

    public function __construct(
        private string $token,
        private ManagerRegistry $doctrine,
        private CacheItemPoolInterface $cache,
    ) {
    }

    public function resolve(string $bearer, YopassClientRequest $request): ?YopassClientPrincipal
    {
        if (strlen($this->token) < 16) {
            return null;
        }

        $writable = true;
        if (hash_equals($this->token, $bearer)) {
            $variant = 'rw';
        } elseif (hash_equals($this->token . ':ro', $bearer)) {
            $variant  = 'ro';
            $writable = false;
        } elseif (str_starts_with($bearer, $this->token . ':tmp-') && preg_match('/^[A-Za-z0-9_-]{1,32}$/D', substr($bearer, strlen($this->token) + 5)) === 1) {
            $variant = 'tmp';
        } else {
            return null;
        }

        $tokenId = 'demo-' . $variant . '-' . substr(hash('sha256', $bearer), 0, 16);
        if ($this->cache->getItem($this->revokedKey($tokenId))->isHit()) {
            return null;
        }

        $user = $this->doctrine->getRepository(User::class)->findOneBy(['email' => self::DEMO_EMAIL]);
        if (!$user instanceof User || $user->getId() === null) {
            return null;
        }

        return new YopassClientPrincipal((string) $user->getId(), $tokenId, true, $writable, 'desktop', null, self::DEMO_EMAIL, $user->getRoles());
    }

    public function revoke(YopassClientPrincipal $principal): void
    {
        $item = $this->cache->getItem($this->revokedKey($principal->tokenId));
        $this->cache->save($item->set(true));
    }

    private function revokedKey(string $tokenId): string
    {
        return 'yopass_demo_revoked_' . hash('sha256', $tokenId);
    }
}
