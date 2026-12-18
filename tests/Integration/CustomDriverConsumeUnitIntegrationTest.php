<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Tests\Integration;

use Closure;
use DateTimeImmutable;
use Doctrine\Common\EventManager;
use Doctrine\DBAL\Driver\AbstractException;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Exception\LockWaitTimeoutException;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Events;
use Doctrine\ORM\ORMSetup;
use Doctrine\ORM\Tools\ResolveTargetEntityListener;
use Doctrine\ORM\Tools\SchemaTool;
use Doctrine\Persistence\ManagerRegistry;
use Nowo\TransactionDoctrine\ConflictCode;
use Nowo\YopassBundle\Controller\PublicShareController;
use Nowo\YopassBundle\Doctrine\ShareWriteUnit;
use Nowo\YopassBundle\Doctrine\YopassEntityManager;
use Nowo\YopassBundle\Entity\SecureShare;
use Nowo\YopassBundle\Entity\ShareAccessLog;
use Nowo\YopassBundle\EventListener\YopassConflictListener;
use Nowo\YopassBundle\Repository\DoctrineOrmShareAccessLogRepository;
use Nowo\YopassBundle\Repository\DoctrineOrmShareRepository;
use Nowo\YopassBundle\Repository\ShareRepositoryInterface;
use Nowo\YopassBundle\Service\CommittedReadFollowUp;
use Nowo\YopassBundle\Service\ShareAccessLogger;
use Nowo\YopassBundle\Service\ShareRetriever;
use Nowo\YopassBundle\Tests\Support\Orm\GuardUser;
use Nowo\YopassBundle\Tests\Support\SecretCapturingLogger;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Throwable;

use function dirname;
use function extension_loaded;
use function json_decode;
use function json_encode;
use function method_exists;
use function substr;
use function sys_get_temp_dir;

use const JSON_THROW_ON_ERROR;
use const PHP_VERSION_ID;

/**
 * 2.4.2 (ZMO-L3): the public consume with an access log that fails after the read.
 *
 * - The custom driver on a relational platform now gets the bundle's write unit (as the Doctrine ORM driver since
 *   1.21.0): the failure rolls the read back, a plain error stays a 500 (not mapped), a lock wait timeout answers
 *   `409` `CONFLICT_001`, and the retry gets the ciphertext.
 * - Without a write unit the read is committed first: the failure is logged (share reference prefix only) and the
 *   ciphertext is still returned, never a 409.
 */
final class CustomDriverConsumeUnitIntegrationTest extends TestCase
{
    /** 2.5.0: a valid v1 envelope (a damaged one is refused before the read, FR-YC-096). */
    private const CIPHERTEXT = '{"v":1,"mode":"key","box":"AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA"}';

    private const SHARE_ID = '00000000-0000-4000-8000-0000000000d1';

    private EntityManager $host;

    private YopassEntityManager $own;

    protected function setUp(): void
    {
        if (!extension_loaded('pdo_sqlite')) {
            self::markTestSkipped('pdo_sqlite is required.');
        }

        $paths  = [__DIR__ . '/../Support/Orm', dirname(__DIR__, 2) . '/src/Entity'];
        $config = PHP_VERSION_ID >= 80400 && method_exists(ORMSetup::class, 'createAttributeMetadataConfig')
            ? ORMSetup::createAttributeMetadataConfig($paths, true)
            : ORMSetup::createAttributeMetadataConfiguration($paths, true, sys_get_temp_dir() . '/yopass-orm-consume-unit-proxies');
        if (PHP_VERSION_ID >= 80400 && method_exists($config, 'enableNativeLazyObjects')) {
            $config->enableNativeLazyObjects(true);
        }

        $resolver = new ResolveTargetEntityListener();
        $resolver->addResolveTargetEntity(UserInterface::class, GuardUser::class, []);
        $events = new EventManager();
        $events->addEventListener(Events::loadClassMetadata, $resolver);

        $this->host = new EntityManager(DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true], $config), $config, $events);
        (new SchemaTool($this->host))->createSchema($this->host->getMetadataFactory()->getAllMetadata());
        $this->host->persist(new GuardUser(7, 'alice'));
        $this->host->flush();
        $this->host->clear();

        $registry = $this->createStub(ManagerRegistry::class);
        $registry->method('getManager')->willReturn($this->host);
        $this->own = new YopassEntityManager($registry, 'default');

        $alice = $this->host->find(GuardUser::class, 7);
        self::assertInstanceOf(GuardUser::class, $alice);
        $share = new SecureShare(self::SHARE_ID, $alice);
        $share->setCiphertext(self::CIPHERTEXT)->setExpiresAt(new DateTimeImmutable('+1 day'))->setMaxReads(1);
        $this->host->persist($share);
        $this->host->flush();
        $this->host->clear();
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function drivers(): iterable
    {
        yield 'custom driver (host repository on the application manager)' => ['custom'];
        yield 'Doctrine ORM driver (the bundle repository on its own manager)' => ['orm'];
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function driversAndFailures(): iterable
    {
        foreach (['custom', 'orm'] as $driver) {
            yield $driver . ', plain DBAL error' => [$driver, 'plain'];
            yield $driver . ', lock wait timeout' => [$driver, 'lock'];
        }
    }

    #[DataProvider('driversAndFailures')]
    public function testWithTheWriteUnitAFailingAccessLogRollsTheReadBack(string $driver, string $failure): void
    {
        $retriever = new ShareRetriever($this->repository($driver), null, null, new ShareWriteUnit($this->own));

        $thrown = null;
        try {
            $retriever->consume(self::SHARE_ID, $this->failingAccessLog($failure));
            self::fail('The failure must reach the caller.');
        } catch (Throwable $caught) {
            $thrown = $caught;
        }

        $answer = $this->answer($thrown);
        if ($failure === 'lock') {
            self::assertInstanceOf(Response::class, $answer);
            self::assertSame(409, $answer->getStatusCode());
            self::assertSame(['status' => 'conflict', 'code' => ConflictCode::RETRY_SAFE], json_decode((string) $answer->getContent(), true, 512, JSON_THROW_ON_ERROR));
        } else {
            self::assertInstanceOf(UniqueConstraintViolationException::class, $thrown);
            self::assertNull($answer, 'a plain failure is not a conflict: the kernel answers 500');
        }

        self::assertSame(1, $this->readsLeft(), 'the read was rolled back');
        self::assertSame(1, $this->accessLogRows(), 'only the earlier row is stored');

        $retry = $retriever->consume(self::SHARE_ID, $this->workingAccessLog());
        self::assertSame('ok', $retry['status']);
        self::assertSame(self::CIPHERTEXT, $retry['ciphertext'] ?? null);
        self::assertSame(0, $this->readsLeft());
        self::assertSame(2, $this->accessLogRows());
    }

    #[DataProvider('driversAndFailures')]
    public function testWithoutAWriteUnitTheCommittedReadIsStillDelivered(string $driver, string $failure): void
    {
        $logger    = new SecretCapturingLogger();
        $retriever = new ShareRetriever($this->repository($driver), null, null, null, new CommittedReadFollowUp($logger));

        $result = $retriever->consume(self::SHARE_ID, $this->failingAccessLog($failure));

        self::assertSame('ok', $result['status'], 'never a 409 or a 500 for a read that is already spent');
        self::assertSame(self::CIPHERTEXT, $result['ciphertext'] ?? null);
        self::assertSame(0, $this->readsLeft());
        self::assertCount(1, $logger->records);
        self::assertSame('warning', $logger->records[0]['level']);
        $context = $logger->records[0]['context'];
        self::assertSame(substr(ShareAccessLog::referenceFor(self::SHARE_ID), 0, 12), $context['share_ref']);
        self::assertStringNotContainsString(self::SHARE_ID, json_encode($logger->records, JSON_THROW_ON_ERROR));

        self::assertSame(['status' => 'consumed'], $retriever->consume(self::SHARE_ID, $this->workingAccessLog()));
    }

    #[DataProvider('drivers')]
    public function testAWorkingAccessLogCommitsWithTheRead(string $driver): void
    {
        $retriever = new ShareRetriever($this->repository($driver), null, null, new ShareWriteUnit($this->own));

        self::assertSame('ok', $retriever->consume(self::SHARE_ID, $this->workingAccessLog())['status']);
        self::assertSame(0, $this->readsLeft());
        self::assertSame(1, $this->accessLogRows());
    }

    private function repository(string $driver): ShareRepositoryInterface
    {
        // custom: the host's repository on the application's manager (same connection as the bundle's manager);
        // orm: the bundle's repository on its own manager.
        return $driver === 'custom'
            ? new DoctrineOrmShareRepository($this->host)
            : new DoctrineOrmShareRepository($this->host, ownManager: $this->own);
    }

    private function logs(): DoctrineOrmShareAccessLogRepository
    {
        return new DoctrineOrmShareAccessLogRepository($this->host, null, null, $this->own);
    }

    /**
     * @return Closure(SecureShare): void
     */
    private function failingAccessLog(string $failure): Closure
    {
        // An earlier row with a fixed id: the plain failure re-inserts it (a real unique violation).
        $share = $this->own->get()->find(SecureShare::class, self::SHARE_ID);
        self::assertInstanceOf(SecureShare::class, $share);
        $logs = $this->logs();
        $logs->persist(new ShareAccessLog('00000000-0000-4000-8000-00000000a0d1', $share, 0));
        $logs->flush();
        $this->own->get()->clear();

        return static function (SecureShare $consumed) use ($failure, $logs): void {
            if ($failure === 'lock') {
                throw new LockWaitTimeoutException(new class('Lock wait timeout exceeded', 'HY000', 1205) extends AbstractException { }, null);
            }

            $logs->persist(new ShareAccessLog('00000000-0000-4000-8000-00000000a0d1', $consumed, 1));
            $logs->flush();
        };
    }

    /**
     * @return Closure(SecureShare): void
     */
    private function workingAccessLog(): Closure
    {
        $logger = new ShareAccessLogger($this->logs(), true);

        return static function (SecureShare $share) use ($logger): void {
            $logger->logSuccessfulConsume($share, Request::create('/', server: ['REMOTE_ADDR' => '203.0.113.9']));
        };
    }

    private function answer(?Throwable $failure): ?Response
    {
        self::assertNotNull($failure);
        $request = Request::create('/share/' . self::SHARE_ID . '/consume', 'POST');
        $request->attributes->set('_controller', PublicShareController::class . '::consume');
        $event = new ExceptionEvent($this->createStub(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST, $failure);
        (new YopassConflictListener())->onException($event);

        return $event->getResponse();
    }

    private function readsLeft(): int
    {
        return (int) $this->host->getConnection()->fetchOne('SELECT reads_left FROM yopass_secure_shares WHERE id = ?', [self::SHARE_ID]);
    }

    private function accessLogRows(): int
    {
        return (int) $this->host->getConnection()->fetchOne('SELECT COUNT(*) FROM yopass_share_access_logs');
    }
}
