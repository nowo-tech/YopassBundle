<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Tests\Integration;

use Closure;
use DateTimeImmutable;
use Doctrine\Common\EventManager;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\Configuration;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Events;
use Doctrine\ORM\ORMSetup;
use Doctrine\ORM\Tools\SchemaTool;
use Doctrine\Persistence\ManagerRegistry;
use Nowo\YopassBundle\Creator\CreatorClassPolicy;
use Nowo\YopassBundle\Creator\CreatorId;
use Nowo\YopassBundle\Creator\CreatorMapping;
use Nowo\YopassBundle\Creator\DoctrineCreatorReferenceResolver;
use Nowo\YopassBundle\Doctrine\SecureShareMetadataListener;
use Nowo\YopassBundle\Dto\ShareCreateData;
use Nowo\YopassBundle\Entity\SecureShare;
use Nowo\YopassBundle\Event\ShareAccessAction;
use Nowo\YopassBundle\Event\ShareCreatedEvent;
use Nowo\YopassBundle\Event\ShareListQueryEvent;
use Nowo\YopassBundle\Event\YopassEvents;
use Nowo\YopassBundle\Repository\DoctrineOrmShareRepository;
use Nowo\YopassBundle\Service\ShareAccessGuard;
use Nowo\YopassBundle\Service\ShareCreator;
use Nowo\YopassBundle\Service\ShareLister;
use Nowo\YopassBundle\Tests\Support\Ddd\SecurityUserDto;
use Nowo\YopassBundle\Tests\Support\DefaultShareOptions;
use Nowo\YopassBundle\Tests\Support\Orm\GuardAdmin;
use Nowo\YopassBundle\Tests\Support\RacingShareRepository;
use PHPUnit\Framework\TestCase;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

use function array_map;
use function array_values;
use function dirname;
use function extension_loaded;
use function method_exists;
use function str_replace;
use function sys_get_temp_dir;
use function tempnam;
use function unlink;

use const PHP_VERSION_ID;

/**
 * Strict DDD host (1.18.0, `user_mapping: id`): only the bundle entities are mapped (no host user entity at all), the
 * security user is a plain read model with a UUID id, and the share stores that id in a string column without any
 * foreign key. Creating, listing, owner checks, id-typed queries and the erasure by id work; another identity domain
 * fails closed.
 */
final class OrmIdMappingIntegrationTest extends TestCase
{
    private const ALICE = '0b5f2c1e-1111-4a1a-8a1a-000000000001';

    private EntityManager $em;

    private DoctrineOrmShareRepository $repository;

    private DoctrineCreatorReferenceResolver $creators;

    protected function setUp(): void
    {
        if (!extension_loaded('pdo_sqlite')) {
            self::markTestSkipped('pdo_sqlite is required.');
        }

        $paths  = [dirname(__DIR__, 2) . '/src/Entity'];
        $config = PHP_VERSION_ID >= 80400 && method_exists(ORMSetup::class, 'createAttributeMetadataConfig')
            ? ORMSetup::createAttributeMetadataConfig($paths, true)
            : ORMSetup::createAttributeMetadataConfiguration($paths, true, sys_get_temp_dir() . '/yopass-orm-id-proxies');
        $this->enableLazyObjects($config);

        $events = new EventManager();
        $events->addEventListener(Events::loadClassMetadata, new SecureShareMetadataListener('yopass_secure_shares', SecurityUserDto::class, 'yopass_share_access_logs', CreatorMapping::ID));

        $this->em = new EntityManager(DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true], $config), $config, $events);
        (new SchemaTool($this->em))->createSchema($this->em->getMetadataFactory()->getAllMetadata());

        $this->creators   = new DoctrineCreatorReferenceResolver(SecurityUserDto::class, null, null, new CreatorClassPolicy(SecurityUserDto::class), CreatorMapping::ID);
        $this->repository = new DoctrineOrmShareRepository($this->em, null, null, null, $this->creators);
    }

    public function testSchemaStoresTheCreatorIdWithoutForeignKey(): void
    {
        $table = $this->em->getConnection()->createSchemaManager()->introspectTable('yopass_secure_shares');

        self::assertSame(CreatorMapping::ID_LENGTH, $table->getColumn('creator_id')->getLength());
        self::assertTrue($table->getColumn('creator_id')->getNotnull());
        self::assertCount(0, $table->getForeignKeys());
    }

    public function testPlainSecurityUserCreatesListsAndOwnsShares(): void
    {
        $alice      = new SecurityUserDto(self::ALICE, 'alice');
        $dispatcher = new EventDispatcher();
        $ids        = [];
        $dispatcher->addListener(YopassEvents::SHARE_CREATED, static function (ShareCreatedEvent $event) use (&$ids): void {
            $ids[] = $event->getCreatorId();
        });

        $share = (new ShareCreator($this->repository, DefaultShareOptions::get()['expiration_options'], null, $dispatcher, $this->creators))->create($alice, $this->data());
        self::assertSame([self::ALICE], $ids);
        $this->em->clear();

        $stored = $this->repository->find($share->getId());
        self::assertInstanceOf(SecureShare::class, $stored);
        self::assertEquals(new CreatorId(self::ALICE), $stored->getCreator());
        self::assertSame(self::ALICE, $stored->getCreatorId());

        $guard = new ShareAccessGuard(new EventDispatcher(), new CreatorClassPolicy(SecurityUserDto::class));
        self::assertTrue($guard->canManage($alice, $stored, ShareAccessAction::Delete));
        self::assertFalse($guard->canManage(new SecurityUserDto('0b5f2c1e-2222-4a1a-8a1a-000000000002'), $stored, ShareAccessAction::Delete));

        $list = (new ShareLister($this->repository, new EventDispatcher(), SecurityUserDto::class, $this->creators))->list($alice, 10, 1);
        self::assertSame(1, $list['total']);
        self::assertSame($share->getId(), $list['shares'][0]->getId());
        self::assertSame(1, $this->repository->countByCreator($stored->getCreator()));
        self::assertCount(1, $this->repository->findByCreatorPaginated($alice, 10, 0));
        self::assertSame(0, $this->repository->removeByCreatorOlderThan($alice, new DateTimeImmutable('-1 day')));
    }

    public function testIdTypedQueriesAndErasureById(): void
    {
        $creator = new ShareCreator($this->repository, DefaultShareOptions::get()['expiration_options'], null, null, $this->creators);
        $creator->create(new SecurityUserDto(self::ALICE), $this->data());
        $creator->create(new SecurityUserDto(self::ALICE), $this->data());
        $creator->create(new SecurityUserDto('someone-else'), $this->data());
        $this->em->clear();

        self::assertCount(2, $this->repository->findByCreatorId(self::ALICE));
        self::assertSame(2, $this->repository->countByCreatorId(self::ALICE));
        self::assertSame(2, $this->repository->removeAllByCreatorId(self::ALICE));
        self::assertSame(0, $this->repository->countByCreatorId(self::ALICE));
        self::assertSame(1, $this->repository->countByCreatorId('someone-else'));
    }

    /**
     * 2.5.2 (ZMU-L1): the state scan of a repository that cannot filter by state leaves a share the application had
     * already loaded in its manager, so a change not flushed yet is still written; the shares only the scan loaded
     * leave the manager.
     */
    public function testTheStateScanKeepsThePendingChangesOfAShareTheHostLoaded(): void
    {
        $alice   = new SecurityUserDto(self::ALICE);
        $creator = new ShareCreator($this->repository, DefaultShareOptions::get()['expiration_options'], null, null, $this->creators);
        $id      = $creator->create($alice, $this->data())->getId();
        $creator->create($alice, $this->data());
        $creator->create($alice, $this->data());
        $this->em->clear();

        $loaded = $this->em->find(SecureShare::class, $id);
        self::assertInstanceOf(SecureShare::class, $loaded);
        $loaded->setExpiresAt(new DateTimeImmutable('2099-01-01 00:00:00'));

        $registry = $this->createStub(ManagerRegistry::class);
        $registry->method('getManagerForClass')->willReturn($this->em);
        $lister = new ShareLister(new RacingShareRepository($this->repository), new EventDispatcher(), SecurityUserDto::class, $this->creators, null, $registry);
        self::assertSame(0, $lister->list($alice, 10, 1, [], null, ShareListQueryEvent::STATE_INACTIVE)['total']);

        self::assertSame([$loaded], array_values($this->em->getUnitOfWork()->getIdentityMap()[SecureShare::class] ?? []));
        $this->em->flush();
        $this->em->clear();
        self::assertSame('2099-01-01', $this->em->find(SecureShare::class, $id)?->getExpiresAt()->format('Y-m-d'));
    }

    public function testAnotherIdentityDomainFailsClosed(): void
    {
        $creator = new ShareCreator($this->repository, DefaultShareOptions::get()['expiration_options'], null, null, $this->creators);
        $creator->create(new SecurityUserDto('7'), $this->data());

        try {
            $this->repository->countByCreator(new GuardAdmin(7));
            self::fail('Counting with a foreign identity must be refused.');
        } catch (AccessDeniedException) {
        }

        $this->expectException(AccessDeniedException::class);
        $creator->create(new GuardAdmin(7), $this->data());
    }

    /**
     * REQ-SEC-006 item 6 (1.20.4): a page holds the creator's own shares even when the column folds case (here SQLite
     * NOCASE, like a host's MySQL `*_ci` column) and newer shares of a look-alike creator come first: the exact match
     * happens before the page is cut. Before 1.20.4 the first page of `abc` was empty.
     */
    public function testPagesMatchTheCreatorExactlyBeforeTheLimit(): void
    {
        $connection = $this->em->getConnection();
        $tool       = new SchemaTool($this->em);
        $metadata   = $this->em->getMetadataFactory()->getAllMetadata();
        $tool->dropSchema($metadata);
        foreach ($tool->getCreateSchemaSql($metadata) as $sql) {
            $connection->executeStatement(str_replace('creator_id VARCHAR(128) NOT NULL', 'creator_id VARCHAR(128) NOT NULL COLLATE NOCASE', $sql));
        }

        $creator = new ShareCreator($this->repository, DefaultShareOptions::get()['expiration_options'], null, null, $this->creators);
        $own     = [];
        foreach (['abc', 'AbC', 'abc', 'AbC', 'ABC', 'abc'] as $minute => $id) {
            $share = $creator->create(new SecurityUserDto($id), $this->data());
            $connection->executeStatement('UPDATE yopass_secure_shares SET created_at = ? WHERE id = ?', ['2026-11-13 10:0' . $minute . ':00', $share->getId()]);
            if ($id === 'abc') {
                $own[] = $share->getId();
            }
        }
        $this->em->clear();
        self::assertSame(6, (int) $connection->fetchOne("SELECT COUNT(*) FROM yopass_secure_shares WHERE creator_id = 'abc'"), 'The collation folds case.');

        $page = static fn (array $shares): array => array_map(static fn (SecureShare $s): string => $s->getId(), $shares);
        self::assertSame([$own[2], $own[1]], $page($this->repository->findByCreatorPaginated(new SecurityUserDto('abc'), 2, 0)));
        self::assertSame([$own[0]], $page($this->repository->findByCreatorPaginated(new SecurityUserDto('abc'), 2, 2)));
        self::assertSame([], $this->repository->findByCreatorPaginated(new SecurityUserDto('abc'), 2, 4));
        self::assertSame([], $this->repository->findByCreatorPaginated(new SecurityUserDto('Abc'), 2, 0), 'nobody is Abc');
        self::assertCount(2, $this->repository->findByCreatorPaginated(new SecurityUserDto('AbC'), 5, 0));
        self::assertSame(3, $this->repository->countByCreatorId('abc'));
    }

    /**
     * 2.5.2 (ZNX-L1): one manager kept across requests (no kernel reset): the pages of earlier lists leave it.
     */
    public function testConsecutiveStateListsKeepTheIdentityMapBounded(): void
    {
        $alice  = new SecurityUserDto(self::ALICE);
        $lister = $this->scanningLister($this->em);
        $this->createShares($alice, 60);

        for ($page = 1; $page <= 6; ++$page) {
            self::assertCount(10, $lister->list($alice, 10, $page, [], null, ShareListQueryEvent::STATE_ACTIVE)['shares']);
            self::assertCount(10, $this->em->getUnitOfWork()->getIdentityMap()[SecureShare::class] ?? []);
        }
    }

    /**
     * 2.5.2 (ZNX-L1): a revoke made through another connection shows on the next list of the same manager, also for a
     * page the caller still references and for shares another query left in the manager.
     */
    public function testARevokeOfAnotherConnectionShowsOnTheNextStateList(): void
    {
        $file  = tempnam(sys_get_temp_dir(), 'yopass-scan');
        $other = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'path' => $file]);
        try {
            $this->useConnection(DriverManager::getConnection(['driver' => 'pdo_sqlite', 'path' => $file], $this->em->getConfiguration()));
            $alice  = new SecurityUserDto(self::ALICE);
            $lister = $this->scanningLister($this->em);
            $this->createShares($alice, 6);

            $kept = $lister->list($alice, 3, 1, [], null, ShareListQueryEvent::STATE_ACTIVE);
            $this->repository->findByCreator($alice);
            self::assertSame(6, $kept['total']);

            self::assertSame(6, $other->executeStatement('UPDATE yopass_secure_shares SET revoked_at = ?, reads_left = 0', ['2026-12-21 10:00:00']));

            self::assertSame(0, $lister->list($alice, 3, 1, [], null, ShareListQueryEvent::STATE_ACTIVE)['total']);
            self::assertSame(6, $lister->list($alice, 3, 1, [], null, ShareListQueryEvent::STATE_INACTIVE)['total']);
            self::assertInstanceOf(DateTimeImmutable::class, $kept['shares'][0]->getRevokedAt());
            self::assertTrue($this->em->contains($kept['shares'][0]), 'A share the caller references stays managed.');
        } finally {
            $other->close();
            $this->em->getConnection()->close();
            unlink($file);
        }
    }

    /**
     * 2.5.2 (ZNX-L1): a share an earlier list returned and the application then changes, or takes to change it after the
     * next list, is still written; a removal and an unloaded reference are left alone too.
     */
    public function testAHostChangeOnAPreviouslyReturnedShareSurvivesTheNextStateList(): void
    {
        $alice                              = new SecurityUserDto(self::ALICE);
        $lister                             = $this->scanningLister($this->em);
        [$changed, $later, $removed, $lazy] = $this->createShares($alice, 5);
        self::assertCount(4, $lister->list($alice, 4, 1, [], null, ShareListQueryEvent::STATE_ACTIVE)['shares']);

        // No variable keeps the changed share or the removed one: only the manager knows them.
        $this->em->find(SecureShare::class, $changed)?->setExpiresAt(new DateTimeImmutable('2099-01-01 00:00:00'));
        $gone = $this->em->find(SecureShare::class, $removed);
        self::assertInstanceOf(SecureShare::class, $gone);
        $this->em->remove($gone);
        unset($gone);
        $taken     = $this->em->find(SecureShare::class, $later);
        $reference = $this->em->getReference(SecureShare::class, $lazy);

        self::assertSame(0, $lister->list($alice, 4, 1, [], null, ShareListQueryEvent::STATE_INACTIVE)['total']);
        $taken?->setExpiresAt(new DateTimeImmutable('2098-01-01 00:00:00'));
        $reference?->setExpiresAt(new DateTimeImmutable('2097-01-01 00:00:00'));
        $this->em->flush();
        $this->em->clear();

        $year = fn (string $id): ?string => $this->em->find(SecureShare::class, $id)?->getExpiresAt()->format('Y');
        self::assertSame(['2099', '2098', null, '2097'], [$year($changed), $year($later), $year($removed), $year($lazy)]);
    }

    /**
     * 2.5.2 (ZNX-v-L1): a new share whose change set is already computed is still inserted after a state list.
     */
    public function testAStateListKeepsAPendingInsertWithAComputedChangeSet(): void
    {
        $alice = new SecurityUserDto(self::ALICE);
        $id    = $this->persistNewShare($alice);
        $this->em->getUnitOfWork()->computeChangeSets();

        $this->scanningLister($this->em)->list($alice, 10, 1, [], null, ShareListQueryEvent::STATE_ACTIVE);
        $this->em->flush();
        $this->em->clear();

        self::assertInstanceOf(SecureShare::class, $this->em->find(SecureShare::class, $id));
    }

    /**
     * 2.5.2 (ZNX-v-L1): the same for a state list called from an onFlush listener.
     */
    public function testAStateListInAnOnFlushListenerKeepsTheInsert(): void
    {
        $alice    = new SecurityUserDto(self::ALICE);
        $lister   = $this->scanningLister($this->em);
        $listener = new class(static fn (): array => $lister->list($alice, 10, 1, [], null, ShareListQueryEvent::STATE_ACTIVE)) {
            public int $calls = 0;

            public function __construct(private readonly Closure $list)
            {
            }

            public function onFlush(): void
            {
                ++$this->calls;
                ($this->list)();
            }
        };
        $this->em->getEventManager()->addEventListener(Events::onFlush, $listener);
        $id = $this->persistNewShare($alice);
        $this->em->flush();
        $this->em->clear();

        self::assertSame(1, $listener->calls);
        self::assertInstanceOf(SecureShare::class, $this->em->find(SecureShare::class, $id));
    }

    /**
     * 2.5.2 (ZNX-v-L1): a share the application marked read-only keeps the mark, so a later change is not written.
     */
    public function testAStateListKeepsAReadOnlyMark(): void
    {
        $alice = new SecurityUserDto(self::ALICE);
        [$id]  = $this->createShares($alice, 1);
        $share = $this->em->find(SecureShare::class, $id);
        self::assertInstanceOf(SecureShare::class, $share);
        $this->em->getUnitOfWork()->markReadOnly($share);

        $this->scanningLister($this->em)->list($alice, 10, 1, [], null, ShareListQueryEvent::STATE_ACTIVE);
        $share->setExpiresAt(new DateTimeImmutable('2099-01-01 00:00:00'));
        $this->em->flush();
        $this->em->clear();

        self::assertNotSame('2099', $this->em->find(SecureShare::class, $id)?->getExpiresAt()->format('Y'));
    }

    /**
     * 2.5.2 (ZNX-L1): the lister follows the registry: a second manager and a closed one replaced by a new one work.
     */
    public function testStateListsFollowTheRegistrysCurrentManager(): void
    {
        $alice = new SecurityUserDto(self::ALICE);
        $this->createShares($alice, 5);
        $first    = $this->em;
        $second   = new EntityManager($first->getConnection(), $first->getConfiguration(), $first->getEventManager());
        $current  = $first;
        $registry = $this->createStub(ManagerRegistry::class);
        $registry->method('getManagerForClass')->willReturnCallback(static function () use (&$current): EntityManager {
            return $current;
        });
        $scan = function (EntityManager $manager) use ($alice, $registry): array {
            $repository = new DoctrineOrmShareRepository($manager, null, null, null, $this->creators);

            return (new ShareLister(new RacingShareRepository($repository), new EventDispatcher(), SecurityUserDto::class, $this->creators, null, $registry))->list($alice, 2, 1, [], null, ShareListQueryEvent::STATE_ACTIVE)['shares'];
        };

        $kept = $scan($first);
        $first->close();
        self::assertCount(2, $scan($first), 'A closed manager still reads.');
        $current = $second;
        self::assertNotSame($kept[0], $scan($second)[0]);
        self::assertCount(2, $scan($second));
        self::assertCount(2, $second->getUnitOfWork()->getIdentityMap()[SecureShare::class] ?? []);
    }

    private function scanningLister(EntityManager $manager): ShareLister
    {
        $registry = $this->createStub(ManagerRegistry::class);
        $registry->method('getManagerForClass')->willReturn($manager);

        return new ShareLister(new RacingShareRepository($this->repository), new EventDispatcher(), SecurityUserDto::class, $this->creators, null, $registry);
    }

    /**
     * @return list<string> the ids of the shares created
     */
    private function createShares(SecurityUserDto $user, int $count): array
    {
        $creator = new ShareCreator($this->repository, DefaultShareOptions::get()['expiration_options'], null, null, $this->creators);
        $ids     = [];
        for ($i = 0; $i < $count; ++$i) {
            $ids[] = $creator->create($user, $this->data())->getId();
        }
        $this->em->clear();

        return $ids;
    }

    /**
     * Persists a share without flushing and keeps no reference to it.
     */
    private function persistNewShare(SecurityUserDto $user): string
    {
        $id    = '00000000-0000-4000-8000-0000000000e1';
        $share = new SecureShare($id, new CreatorId((string) $user->getId()));
        $share->setCiphertext('cipher')->setExpiresAt(new DateTimeImmutable('+1 hour'))->setMaxReads(3);
        $this->em->persist($share);

        return $id;
    }

    private function useConnection(Connection $connection): void
    {
        $this->em = new EntityManager($connection, $this->em->getConfiguration(), $this->em->getEventManager());
        (new SchemaTool($this->em))->createSchema($this->em->getMetadataFactory()->getAllMetadata());
        $this->repository = new DoctrineOrmShareRepository($this->em, null, null, null, $this->creators);
    }

    private function data(): ShareCreateData
    {
        $data             = new ShareCreateData();
        $data->ciphertext = 'cipher';
        $data->maxReads   = 3;

        return $data;
    }

    private function enableLazyObjects(Configuration $config): void
    {
        if (PHP_VERSION_ID >= 80400 && method_exists($config, 'enableNativeLazyObjects')) {
            $config->enableNativeLazyObjects(true);
        }
    }
}
