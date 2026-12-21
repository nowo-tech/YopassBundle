<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Tests\Integration\Mongo;

use Closure;
use DateTimeImmutable;
use Doctrine\Common\EventManager;
use Doctrine\ODM\MongoDB\Configuration;
use Doctrine\ODM\MongoDB\DocumentManager;
use Doctrine\ODM\MongoDB\Events;
use Doctrine\ODM\MongoDB\Mapping\Driver\AttributeDriver;
use Doctrine\Persistence\ManagerRegistry;
use MongoDB\BSON\UTCDateTime;
use MongoDB\Client;
use MongoDB\Driver\Monitoring\CommandFailedEvent;
use MongoDB\Driver\Monitoring\CommandStartedEvent;
use MongoDB\Driver\Monitoring\CommandSubscriber;
use MongoDB\Driver\Monitoring\CommandSucceededEvent;
use Nowo\YopassBundle\Creator\CreatorClassPolicy;
use Nowo\YopassBundle\Creator\DoctrineCreatorReferenceResolver;
use Nowo\YopassBundle\Doctrine\SecureShareDocumentMetadataListener;
use Nowo\YopassBundle\Dto\ShareCreateData;
use Nowo\YopassBundle\Entity\SecureShare;
use Nowo\YopassBundle\Event\YopassEvents;
use Nowo\YopassBundle\Exception\ShareExtendException;
use Nowo\YopassBundle\Repository\DoctrineMongoShareRepository;
use Nowo\YopassBundle\Service\ShareCreator;
use Nowo\YopassBundle\Service\ShareExtender;
use Nowo\YopassBundle\Service\ShareRevoker;
use Nowo\YopassBundle\Tests\Support\Ddd\SecurityUserDto;
use Nowo\YopassBundle\Tests\Support\DefaultShareOptions;
use Nowo\YopassBundle\Tests\Support\Odm\MongoUser;
use PHPUnit\Framework\TestCase;
use Symfony\Component\EventDispatcher\EventDispatcher;

use function bin2hex;
use function dirname;
use function extension_loaded;
use function getenv;
use function is_dir;
use function is_string;
use function mkdir;
use function random_bytes;
use function sys_get_temp_dir;

/**
 * Round-trips every SecureShare field through a real MongoDB server (set YOPASS_TEST_MONGODB_URL to run).
 *
 * Regression for the DDD audit 2026-11-09: loading rebuilt the share through its constructor, so createdAt / revokedAt
 * came back as the load time, and saving an existing share reset its remaining reads to max reads.
 */
final class DoctrineMongoShareRepositoryIntegrationTest extends TestCase
{
    private const ID = '00000000-0000-4000-8000-0000000000d1';

    private Client $client;

    private string $database;

    private DocumentManager $dm;

    private DoctrineMongoShareRepository $repository;

    private MongoUser $creator;

    protected function setUp(): void
    {
        $url = getenv('YOPASS_TEST_MONGODB_URL');
        if (!is_string($url) || $url === '') {
            self::markTestSkipped('Set YOPASS_TEST_MONGODB_URL to run the MongoDB round-trip test.');
        }

        if (!extension_loaded('mongodb')) {
            self::markTestSkipped('ext-mongodb is required.');
        }

        $this->client   = new Client($url);
        $this->database = 'yopass_test_' . bin2hex(random_bytes(4));
        $this->dm       = $this->createDocumentManager();

        $this->creator = new MongoUser('user-mongo-1');
        $this->dm->persist($this->creator);
        $this->dm->flush();

        $this->repository = new DoctrineMongoShareRepository($this->dm);
    }

    protected function tearDown(): void
    {
        if (isset($this->client, $this->database)) {
            $this->client->dropDatabase($this->database);
        }
    }

    public function testEveryFieldRoundTrips(): void
    {
        $stored = SecureShare::reconstitute(
            self::ID,
            $this->creator,
            'cipher-envelope',
            new DateTimeImmutable('2026-01-02 03:04:05.123'),
            new DateTimeImmutable('+3 days'),
            5,
            5,
            null,
            'file',
        );
        $this->save($stored);

        self::assertNotNull($this->repository->consumeReadIfAvailable(self::ID));
        $this->dm->clear();

        $loaded = $this->repository->find(self::ID);

        self::assertInstanceOf(SecureShare::class, $loaded);
        self::assertSame(self::ID, $loaded->getId());
        self::assertInstanceOf(MongoUser::class, $loaded->getCreator());
        self::assertSame('user-mongo-1', $loaded->getCreator()->getId());
        self::assertSame('cipher-envelope', $loaded->getCiphertext());
        self::assertSame('2026-01-02 03:04:05.123', $loaded->getCreatedAt()->format('Y-m-d H:i:s.v'));
        self::assertSame($stored->getExpiresAt()->format('U.v'), $loaded->getExpiresAt()->format('U.v'));
        self::assertSame(5, $loaded->getMaxReads());
        self::assertSame(4, $loaded->getReadsLeft());
        self::assertNull($loaded->getRevokedAt());
        self::assertSame('file', $loaded->getPayloadKind());
        self::assertTrue($loaded->isAvailable());

        // A later load (new request) returns the same dates, not the time of that load.
        $this->dm->clear();
        $again = $this->repository->find(self::ID);
        self::assertSame('2026-01-02 03:04:05.123', $again?->getCreatedAt()->format('Y-m-d H:i:s.v'));
    }

    public function testRevokedShareStaysRevokedWithItsOriginalDate(): void
    {
        $this->save($this->newShare(new DateTimeImmutable('+1 day'), 3));

        $share = $this->repository->find(self::ID);
        self::assertInstanceOf(SecureShare::class, $share);
        (new ShareRevoker($this->repository))->revoke($share);
        $revokedAt = $share->getRevokedAt()?->format('U.v');
        self::assertNotNull($revokedAt);

        $this->dm->clear();
        $loaded = $this->repository->find(self::ID);

        self::assertSame($revokedAt, $loaded?->getRevokedAt()?->format('U.v'));
        self::assertSame(0, $loaded?->getReadsLeft());
        self::assertFalse($loaded?->isAvailable());
        self::assertNull($this->repository->consumeReadIfAvailable(self::ID));

        // Saving the loaded share again keeps the first revocation date.
        self::assertInstanceOf(SecureShare::class, $loaded);
        $this->repository->persist($loaded);
        $this->repository->flush();
        $this->dm->clear();

        self::assertSame($revokedAt, $this->repository->find(self::ID)?->getRevokedAt()?->format('U.v'));
    }

    /**
     * 2.1.1 (YD1-L1, MongoDB fallback): a share revoked in memory is not revoked again (no second write, no event).
     */
    public function testTheFallbackRevokeNeverRevokesTwice(): void
    {
        $this->save($this->newShare(new DateTimeImmutable('+1 day'), 3));
        $events     = [];
        $dispatcher = new EventDispatcher();
        $dispatcher->addListener(YopassEvents::SHARE_REVOKED, static function () use (&$events): void {
            $events[] = YopassEvents::SHARE_REVOKED;
        });
        $revoker = new ShareRevoker($this->repository, $dispatcher);

        $share = $this->repository->find(self::ID);
        self::assertInstanceOf(SecureShare::class, $share);
        self::assertTrue($revoker->revoke($share));
        $revokedAt = $share->getRevokedAt()?->format('U.v');
        self::assertFalse($revoker->revoke($share));
        self::assertSame([YopassEvents::SHARE_REVOKED], $events);
        $this->dm->clear();
        self::assertSame($revokedAt, $this->repository->find(self::ID)?->getRevokedAt()?->format('U.v'));
    }

    /**
     * 2.1.1 (YD1-L1, MongoDB fallback): a revoke of a share deleted after it was loaded matches nothing by id, so the
     * document is never re-inserted (the event is still dispatched: documented residual risk).
     */
    public function testAFallbackRevokeOfAShareDeletedMeanwhileNeverBringsItBack(): void
    {
        $this->save($this->newShare(new DateTimeImmutable('+1 day'), 3));
        $revoker    = new ShareRevoker($this->repository);
        $collection = $this->client->selectCollection($this->database, 'yopass_secure_shares');

        // Another worker deletes the share after this one loaded it (still in this manager's identity map).
        $loaded = $this->repository->find(self::ID);
        self::assertInstanceOf(SecureShare::class, $loaded);
        self::assertSame(1, $collection->deleteOne(['_id' => self::ID])->getDeletedCount());
        $revoker->revoke($loaded);
        self::assertSame(0, $collection->countDocuments(['_id' => self::ID]), 'never re-inserted');
    }

    public function testStaleShareCannotUndoARevocation(): void
    {
        $this->save($this->newShare(new DateTimeImmutable('+1 day'), 3));
        $this->dm->clear();

        $stale = $this->repository->find(self::ID);
        self::assertInstanceOf(SecureShare::class, $stale);

        // Another worker revokes the share.
        $other           = $this->createDocumentManager();
        $otherRepository = new DoctrineMongoShareRepository($other);
        $fresh           = $otherRepository->find(self::ID);
        self::assertInstanceOf(SecureShare::class, $fresh);
        (new ShareRevoker($otherRepository))->revoke($fresh);

        // This worker saves its stale copy (loaded before the revocation) from a cleared manager.
        $this->dm->clear();
        $stale->extendExpiration(new DateTimeImmutable('+2 days'));
        $this->repository->persist($stale);
        $this->repository->flush();
        $this->dm->clear();

        $loaded = $this->repository->find(self::ID);
        self::assertSame($fresh->getRevokedAt()?->format('U.v'), $loaded?->getRevokedAt()?->format('U.v'));
        self::assertSame(0, $loaded?->getReadsLeft());
        self::assertNull($this->repository->consumeReadIfAvailable(self::ID));
    }

    public function testExpiredShareStaysExpired(): void
    {
        $expiresAt = new DateTimeImmutable('-1 hour');
        $this->save($this->newShare($expiresAt, 2));

        $loaded = $this->repository->find(self::ID);

        self::assertSame($expiresAt->format('U.v'), $loaded?->getExpiresAt()->format('U.v'));
        self::assertSame(2, $loaded?->getReadsLeft());
        self::assertFalse($loaded?->isAvailable());
        self::assertNull($this->repository->consumeReadIfAvailable(self::ID));
    }

    /**
     * 2.5.0 (ZMT-M2): the last read blanks the ciphertext, so a consumed share is never extended (it would only come
     * back as a dead link) and keeps no reads.
     */
    public function testAConsumedShareIsNeverExtended(): void
    {
        $this->save($this->newShare(new DateTimeImmutable('+1 hour'), 1));
        self::assertNotNull($this->repository->consumeReadIfAvailable(self::ID));
        $this->dm->clear();

        foreach ([['24h', null], [null, 3]] as [$expiry, $maxReads]) {
            $share = $this->repository->find(self::ID);
            self::assertInstanceOf(SecureShare::class, $share);
            try {
                (new ShareExtender($this->repository, DefaultShareOptions::get()))->extend($share, $expiry, $maxReads);
                self::fail('A consumed share was extended.');
            } catch (ShareExtendException $refused) {
                self::assertSame('unreadable', $refused->errorCode);
            }
            $this->dm->clear();
        }

        $loaded = $this->repository->find(self::ID);
        self::assertSame(0, $loaded?->getReadsLeft());
        self::assertSame(1, $loaded?->getMaxReads());
        self::assertNull($this->repository->consumeReadIfAvailable(self::ID));
    }

    public function testRaisingMaxReadsKeepsConcurrentConsumes(): void
    {
        $this->save($this->newShare(new DateTimeImmutable('+1 hour'), 3));
        $loaded = $this->repository->find(self::ID);
        self::assertInstanceOf(SecureShare::class, $loaded);

        // Another worker consumes two reads after this request loaded the share (JS-L1).
        $otherRepository = new DoctrineMongoShareRepository($this->createDocumentManager());
        self::assertNotNull($otherRepository->consumeReadIfAvailable(self::ID));
        self::assertNotNull($otherRepository->consumeReadIfAvailable(self::ID));

        (new ShareExtender($this->repository, DefaultShareOptions::get()))->extend($loaded, null, 10);
        $this->dm->clear();

        $stored = $this->repository->find(self::ID);
        self::assertSame(10, $stored?->getMaxReads());
        self::assertSame(8, $stored?->getReadsLeft(), '1 left + 7 added: written as $inc, the consumed reads stay consumed');
    }

    /**
     * 2.5.1 (ZMT-v-L2): this request loads the share, another worker takes its last read (which blanks the ciphertext),
     * then this request extends: the conditional write matches nothing and the share is refused as unreadable, never
     * brought back as an active share without a ciphertext.
     */
    public function testALastReadBetweenTheLoadAndTheExtendIsNeverRevived(): void
    {
        $this->save($this->newShare(new DateTimeImmutable('+1 hour'), 1));
        foreach ([[null, 3], ['24h', null]] as [$expiry, $maxReads]) {
            // A fresh readable share with one read left for each round.
            $this->client->selectCollection($this->database, 'yopass_secure_shares')->updateOne(['_id' => self::ID], ['$set' => ['ciphertext' => 'cipher', 'readsLeft' => 1]]);
            $this->dm->clear();
            $loaded = $this->repository->find(self::ID);
            self::assertInstanceOf(SecureShare::class, $loaded);
            $expiresAt = $loaded->getExpiresAt()->format('U.v');

            self::assertNotNull((new DoctrineMongoShareRepository($this->createDocumentManager()))->consumeReadIfAvailable(self::ID));

            try {
                (new ShareExtender($this->repository, DefaultShareOptions::get()))->extend($loaded, $expiry, $maxReads);
                self::fail('A share blanked meanwhile was extended.');
            } catch (ShareExtendException $refused) {
                self::assertSame('unreadable', $refused->errorCode);
            }
            $this->dm->clear();

            $raw = $this->client->selectCollection($this->database, 'yopass_secure_shares')->findOne(['_id' => self::ID]);
            self::assertNotNull($raw);
            self::assertSame(['', 0, 1], [$raw['ciphertext'], $raw['readsLeft'], $raw['maxReads']]);
            self::assertSame($expiresAt, $this->repository->find(self::ID)?->getExpiresAt()->format('U.v'));
        }
    }

    /**
     * 2.5.1 (ZMT-v-L2): the conditional extension of a readable share moves the expiration once, and the save after it
     * writes nothing stale.
     */
    public function testTheExpirationIsExtendedWithOneConditionalWrite(): void
    {
        $this->save($this->newShare(new DateTimeImmutable('+1 hour'), 3));
        $loaded = $this->repository->find(self::ID);
        self::assertInstanceOf(SecureShare::class, $loaded);
        self::assertNotNull((new DoctrineMongoShareRepository($this->createDocumentManager()))->consumeReadIfAvailable(self::ID));

        (new ShareExtender($this->repository, DefaultShareOptions::get()))->extend($loaded, '24h', 10);
        $this->dm->clear();

        $stored = $this->repository->find(self::ID);
        self::assertGreaterThan(new DateTimeImmutable('+23 hours'), $stored?->getExpiresAt());
        self::assertSame([10, 9], [$stored?->getMaxReads(), $stored?->getReadsLeft()], 'The concurrent read stays consumed.');
        self::assertFalse($this->repository->raiseMaxReads($loaded, 10), 'Not a raise.');
        self::assertFalse($this->repository->extendExpiration($loaded, new DateTimeImmutable('+1 minute')), 'Never moved back.');

        // Deleted by another worker after this request loaded it: refused as not found.
        $this->client->selectCollection($this->database, 'yopass_secure_shares')->deleteOne(['_id' => self::ID]);
        try {
            (new ShareExtender($this->repository, DefaultShareOptions::get()))->extend($loaded, '7d', null);
            self::fail('A deleted share was extended.');
        } catch (ShareExtendException $refused) {
            self::assertSame('not_found', $refused->errorCode);
        }
        self::assertNull($this->repository->find(self::ID));
    }

    /**
     * 2.5.2 (ZMU-L2): both limits are requested and another worker changes one of them between the load and the write:
     * the extension is refused and neither limit is stored (before, the raise was committed on its own, with no event).
     */
    public function testARefusedExtensionLeavesNoRaiseBehind(): void
    {
        $collection = $this->client->selectCollection($this->database, 'yopass_secure_shares');
        $this->save($this->newShare(new DateTimeImmutable('+1 hour'), 3));

        foreach (['expiration_not_extended' => ['30 days', 3], 'max_reads_not_increased' => ['1 hour', 5]] as $reason => [$otherExpiry, $otherMaxReads]) {
            $collection->updateOne(['_id' => self::ID], ['$set' => ['expiresAt' => new UTCDateTime(new DateTimeImmutable('+1 hour')), 'maxReads' => 3, 'readsLeft' => 3]]);
            $this->dm->clear();
            $loaded = $this->repository->find(self::ID);
            self::assertInstanceOf(SecureShare::class, $loaded);

            $expiresAt = new UTCDateTime(new DateTimeImmutable('+' . $otherExpiry));
            $collection->updateOne(['_id' => self::ID], ['$set' => ['expiresAt' => $expiresAt, 'maxReads' => $otherMaxReads, 'readsLeft' => $otherMaxReads]]);

            $events     = 0;
            $dispatcher = new EventDispatcher();
            $dispatcher->addListener(YopassEvents::SHARE_EXTENDED, static function () use (&$events): void {
                ++$events;
            });
            try {
                (new ShareExtender($this->repository, DefaultShareOptions::get(), null, $dispatcher))->extend($loaded, '24h', 10);
                self::fail('A share changed meanwhile was extended.');
            } catch (ShareExtendException $refused) {
                self::assertSame($reason, $refused->errorCode);
            }

            $raw = $collection->findOne(['_id' => self::ID]);
            self::assertNotNull($raw);
            self::assertSame([$otherMaxReads, $otherMaxReads, (string) $expiresAt], [$raw['maxReads'], $raw['readsLeft'], (string) $raw['expiresAt']], $reason);
            self::assertSame(0, $events);
        }

        $current = $this->repository->find(self::ID);
        self::assertInstanceOf(SecureShare::class, $current);
        self::assertFalse($this->repository->extendLimits($current, 5, new DateTimeImmutable('+2 days')), 'Not a raise.');
    }

    /**
     * 2.5.2 (ZNX-I1): another worker deletes the share right after the conditional update, before it is read again:
     * refused as not found (before, the refresh threw).
     */
    public function testAShareDeletedRightAfterTheWriteIsNotFound(): void
    {
        $this->save($this->newShare(new DateTimeImmutable('+1 hour'), 3));
        $loaded = $this->repository->find(self::ID);
        self::assertInstanceOf(SecureShare::class, $loaded);

        $delete = function (): void {
            $this->client->selectCollection($this->database, 'yopass_secure_shares')->deleteOne(['_id' => self::ID]);
        };
        $subscriber = new class($delete) implements CommandSubscriber {
            public function __construct(private readonly Closure $afterUpdate)
            {
            }

            public function commandStarted(CommandStartedEvent $event): void
            {
            }

            public function commandSucceeded(CommandSucceededEvent $event): void
            {
                if ($event->getCommandName() === 'update') {
                    ($this->afterUpdate)();
                }
            }

            public function commandFailed(CommandFailedEvent $event): void
            {
            }
        };
        $manager = $this->dm->getClient()->getManager();
        $manager->addSubscriber($subscriber);
        try {
            (new ShareExtender($this->repository, DefaultShareOptions::get()))->extend($loaded, '24h', 10);
            self::fail('A deleted share was extended.');
        } catch (ShareExtendException $refused) {
            self::assertSame('not_found', $refused->errorCode);
        } finally {
            $manager->removeSubscriber($subscriber);
        }
        self::assertNull($this->repository->find(self::ID));
    }

    public function testNegativeStoredReadsAreClampedOnLoad(): void
    {
        $this->save($this->newShare(new DateTimeImmutable('+1 hour'), 3));
        $this->client->selectCollection($this->database, 'yopass_secure_shares')->updateOne(['_id' => self::ID], ['$set' => ['readsLeft' => -2]]);

        self::assertSame(0, $this->repository->find(self::ID)?->getReadsLeft());
    }

    public function testANonEntitySecurityUserCreatesAndListsShares(): void
    {
        $registry = $this->createStub(ManagerRegistry::class);
        $registry->method('getManager')->willReturn($this->dm);
        $creators         = new DoctrineCreatorReferenceResolver(MongoUser::class, $registry, null, new CreatorClassPolicy(MongoUser::class, [SecurityUserDto::class]));
        $repository       = new DoctrineMongoShareRepository($this->dm, null, null, null, $creators);
        $viewer           = new SecurityUserDto('user-mongo-1');
        $data             = new ShareCreateData();
        $data->ciphertext = 'cipher';

        $share = (new ShareCreator($repository, DefaultShareOptions::get()['expiration_options'], null, null, $creators))->create($viewer, $data);
        self::assertSame('user-mongo-1', $share->getCreatorId());
        $this->dm->clear();

        self::assertSame(1, $repository->countByCreator($viewer));
        self::assertSame($share->getId(), $repository->findByCreator($viewer)[0]->getId());
        self::assertCount(1, $repository->findByCreatorPaginated($viewer, 10, 0));
        self::assertSame(1, $repository->removeAllByCreator($viewer));
        $repository->flush();
        self::assertSame(0, $repository->countByCreator($viewer));
    }

    private function newShare(DateTimeImmutable $expiresAt, int $maxReads): SecureShare
    {
        $share = new SecureShare(self::ID, $this->creator);
        $share->setCiphertext('cipher')->setExpiresAt($expiresAt)->setMaxReads($maxReads);

        return $share;
    }

    private function save(SecureShare $share): void
    {
        $this->repository->persist($share);
        $this->repository->flush();
        $this->dm->clear();
    }

    private function createDocumentManager(): DocumentManager
    {
        $proxyDir    = sys_get_temp_dir() . '/yopass-odm-proxies';
        $hydratorDir = sys_get_temp_dir() . '/yopass-odm-hydrators';
        foreach ([$proxyDir, $hydratorDir] as $dir) {
            if (!is_dir($dir)) {
                mkdir($dir, 0o700, true);
            }
        }

        $config = new Configuration();
        $config->setProxyDir($proxyDir);
        $config->setProxyNamespace('YopassOdmProxies');
        $config->setHydratorDir($hydratorDir);
        $config->setHydratorNamespace('YopassOdmHydrators');
        $config->setAutoGenerateProxyClasses(Configuration::AUTOGENERATE_EVAL);
        $config->setAutoGenerateHydratorClasses(Configuration::AUTOGENERATE_EVAL);
        $config->setDefaultDB($this->database);
        $config->setMetadataDriverImpl(AttributeDriver::create([
            dirname(__DIR__, 3) . '/src/Document',
            dirname(__DIR__, 2) . '/Support/Odm',
        ]));

        $events = new EventManager();
        $events->addEventListener(
            Events::loadClassMetadata,
            new SecureShareDocumentMetadataListener('yopass_secure_shares', MongoUser::class),
        );

        return DocumentManager::create($this->client, $config, $events);
    }
}
