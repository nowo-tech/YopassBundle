<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Tests\Integration\ClientApi;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Nowo\YopassBundle\Entity\SecureShare;

use function array_column;
use function array_slice;
use function array_unique;
use function array_values;
use function count;

/**
 * 2.5.0 (ZMT-M3): `GET /shares?state=active|inactive` filters by state in the query. With many shares, one filtered
 * page hydrates at most one page of shares (never the whole list with its ciphertexts), and `total` / `last_page`
 * count exactly the shares in that state.
 */
final class ClientApiStateListTest extends ClientApiKernelTestCase
{
    private const SHARES = 45;

    private const REVOKED = 17;

    public function testAFilteredPageHydratesOnePageOfSharesWithExactTotals(): void
    {
        $this->boot();
        $ids = [];
        for ($i = 0; $i < self::SHARES; ++$i) {
            $ids[] = $this->create()['id'];
        }
        foreach (array_slice($ids, 0, self::REVOKED) as $id) {
            self::assertSame(200, $this->call('POST', 'shares/' . $id . '/revoke')->getStatusCode());
        }

        $active = $this->page('active', 2);
        self::assertSame(self::SHARES - self::REVOKED, $active['total']);
        self::assertSame(2, $active['last_page']);
        self::assertCount(self::SHARES - self::REVOKED - 20, $active['items']);
        self::assertSame(['active'], array_values(array_unique(array_column($active['items'], 'state'))));
        self::assertLessThanOrEqual(20, $this->hydrated(), 'Only the requested page is hydrated, not every active share.');

        $inactive = $this->page('inactive', 1);
        self::assertSame(self::REVOKED, $inactive['total']);
        self::assertSame(1, $inactive['last_page']);
        self::assertCount(self::REVOKED, $inactive['items']);
        self::assertSame(['revoked'], array_values(array_unique(array_column($inactive['items'], 'state'))));
        self::assertLessThanOrEqual(self::REVOKED, $this->hydrated());
    }

    /**
     * @return array<string, mixed>
     */
    private function page(string $state, int $page): array
    {
        $this->manager()->clear();

        return self::json($this->call('GET', 'shares?state=' . $state . '&page=' . $page));
    }

    /**
     * Shares the bundle's manager holds after the request (each one hydrated with its ciphertext).
     */
    private function hydrated(): int
    {
        return count($this->manager()->getUnitOfWork()->getIdentityMap()[SecureShare::class] ?? []);
    }

    private function manager(): EntityManagerInterface
    {
        $manager = $this->service('doctrine', ManagerRegistry::class)->getManagerForClass(SecureShare::class);
        self::assertInstanceOf(EntityManagerInterface::class, $manager);

        return $manager;
    }
}
