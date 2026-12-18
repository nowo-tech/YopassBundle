<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Command;

use Nowo\YopassBundle\ClientApi\Idempotency\YopassClientIdempotency;
use Nowo\YopassBundle\Service\ShareRetentionPurger;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

use function sprintf;

/**
 * Console command that deletes shares older than the configured retention age.
 */
#[AsCommand(
    name: 'nowo:yopass:purge-old-shares',
    description: 'Delete Yopass shares older than the configured retention age',
)]
final class PurgeOldSharesCommand extends Command
{
    /**
     * Creates the command with the retention purger.
     */
    public function __construct(
        private readonly ShareRetentionPurger $retentionPurger,
        private readonly ?YopassClientIdempotency $idempotency = null,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        // 2.5.0 (Q-YC-14): shares that can no longer be read lose their ciphertext, whatever the retention setting.
        $blanked = $this->retentionPurger->blankUnreadable();
        if ($blanked > 0) {
            $io->note(sprintf('Blanked the ciphertext of %d share(s) that can no longer be read.', $blanked));
        }
        // 2.5.0 (FR-YC-065): client API idempotency rows older than client_api.idempotency_ttl.
        $expired = $this->idempotency?->purgeExpired() ?? 0;
        if ($expired > 0) {
            $io->note(sprintf('Removed %d expired client API idempotency record(s).', $expired));
        }

        if (!$this->retentionPurger->isEnabled()) {
            $io->warning('Share retention is disabled in nowo_yopass.shares.retention.enabled.');

            return Command::SUCCESS;
        }

        $removed = $this->retentionPurger->purgeAll();

        if ($removed === 0 && $this->retentionPurger->isCutoffRefused()) {
            $io->error('Nothing was purged: nowo_yopass.shares.retention.max_age is malformed or its cutoff is out of range.');

            return Command::FAILURE;
        }

        if ($removed === 0) {
            $io->success('No shares matched the retention policy.');

            return Command::SUCCESS;
        }

        $io->success(sprintf('Removed %d share(s) older than the configured retention age.', $removed));

        return Command::SUCCESS;
    }
}
