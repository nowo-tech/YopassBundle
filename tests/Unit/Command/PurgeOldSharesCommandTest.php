<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Tests\Unit\Command;

use DateTimeImmutable;
use Nowo\YopassBundle\ClientApi\Idempotency\YopassClientIdempotency;
use Nowo\YopassBundle\ClientApi\Model\YopassClientPrincipal;
use Nowo\YopassBundle\Command\PurgeOldSharesCommand;
use Nowo\YopassBundle\Repository\CiphertextBlankingShareRepositoryInterface;
use Nowo\YopassBundle\Repository\ShareRepositoryInterface;
use Nowo\YopassBundle\Service\ShareRetentionPurger;
use Nowo\YopassBundle\Tests\Support\InMemoryIdempotencyStore;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class PurgeOldSharesCommandTest extends TestCase
{
    public function testExecuteReportsDisabledRetention(): void
    {
        $repository = $this->createMock(ShareRepositoryInterface::class);
        $repository->expects(self::never())->method('removeOlderThan');

        $tester = new CommandTester(new PurgeOldSharesCommand(new ShareRetentionPurger($repository, ['retention' => ['enabled' => false, 'max_age' => '1 month']])));

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertStringContainsString('disabled', $tester->getDisplay());
    }

    public function testExecuteReportsRemovedShares(): void
    {
        $repository = $this->createMock(ShareRepositoryInterface::class);
        $repository->method('removeOlderThan')->willReturn(5);
        $repository->expects(self::once())->method('flush');

        $tester = new CommandTester(new PurgeOldSharesCommand(new ShareRetentionPurger($repository, ['retention' => ['enabled' => true, 'max_age' => '1 month']])));

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertStringContainsString('Removed 5 share(s)', $tester->getDisplay());
    }

    public function testExecuteReportsWhenNoSharesMatchRetention(): void
    {
        $repository = $this->createMock(ShareRepositoryInterface::class);
        $repository->method('removeOlderThan')->willReturn(0);
        $repository->expects(self::never())->method('flush');

        $tester = new CommandTester(new PurgeOldSharesCommand(new ShareRetentionPurger($repository, ['retention' => ['enabled' => true, 'max_age' => '1 month']])));

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertStringContainsString('No shares matched the retention policy.', $tester->getDisplay());
    }

    public function testExecuteFailsWhenTheCutoffIsRefused(): void
    {
        $repository = $this->createMock(ShareRepositoryInterface::class);
        $repository->expects(self::never())->method('removeOlderThan');

        $tester = new CommandTester(new PurgeOldSharesCommand(new ShareRetentionPurger($repository, ['retention' => ['enabled' => true, 'max_age' => '-14 days']])));

        self::assertSame(Command::FAILURE, $tester->execute([]));
        self::assertStringContainsString('Nothing was purged', $tester->getDisplay());
        self::assertStringNotContainsString('No shares matched', $tester->getDisplay());
    }

    public function testExecuteBlanksUnreadableSharesAndPurgesExpiredIdempotencyRecords(): void
    {
        $repository = $this->createMockForIntersectionOfInterfaces([ShareRepositoryInterface::class, CiphertextBlankingShareRepositoryInterface::class]);
        $repository->expects(self::once())->method('blankUnreadable')->willReturn(2);
        $repository->method('removeOlderThan')->willReturn(0);

        $store       = new InMemoryIdempotencyStore();
        $clock       = new MockClock(new DateTimeImmutable('2026-12-01 10:00:00'));
        $idempotency = new YopassClientIdempotency($store, '24 hours', $clock);
        $idempotency->remember(new YopassClientPrincipal('u', 'tok', true, true, 'desktop'), 'key-0123456789abcdef', 'hash', 'revoke', 'share-1', 200);
        $clock->modify('+2 days');

        $tester = new CommandTester(new PurgeOldSharesCommand(new ShareRetentionPurger($repository, ['retention' => ['enabled' => true, 'max_age' => '1 month']]), $idempotency));

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertStringContainsString('Blanked the ciphertext of 2 share(s)', $tester->getDisplay());
        self::assertStringContainsString('Removed 1 expired client API idempotency record(s).', $tester->getDisplay());
        self::assertSame([], $store->records);
    }
}
