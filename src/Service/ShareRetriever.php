<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Service;

use Closure;
use DateTimeImmutable;
use JsonException;
use Nowo\YopassBundle\Doctrine\ShareWriteUnit;
use Nowo\YopassBundle\Entity\SecureShare;
use Nowo\YopassBundle\Envelope\ShareEnvelopeV1;
use Nowo\YopassBundle\Event\YopassEvents;
use Nowo\YopassBundle\Repository\ShareRepositoryInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\Clock;

use const JSON_THROW_ON_ERROR;

/**
 * Returns encrypted payload and consumes a read — decryption happens in the browser.
 */
final readonly class ShareRetriever
{
    /** 2.5.0: the consume answer for a share whose stored ciphertext cannot be revealed (FR-YC-096). */
    public const STATUS_DAMAGED = 'damaged';

    private ClockInterface $clock;

    private CommittedReadFollowUp $followUp;

    /**
     * Creates the retriever with the repository, an optional clock and (1.17) the notifier that dispatches
     * {@see YopassEvents::SHARE_CONSUMED} (no event without one). With the Doctrine ORM driver (1.21.0) the bundle passes
     * its {@see ShareWriteUnit}: the read and the work given to {@see consume()} commit together. 2.4.2: the custom driver on
     * a relational platform gets the write unit too; `$followUp` runs that work when no unit wraps the read.
     */
    public function __construct(
        private ShareRepositoryInterface $shareRepository,
        ?ClockInterface $clock = null,
        private ?ShareConsumedNotifier $consumedNotifier = null,
        private ?ShareWriteUnit $writeUnit = null,
        ?CommittedReadFollowUp $followUp = null,
    ) {
        $this->clock    = $clock ?? new Clock();
        $this->followUp = $followUp ?? new CommittedReadFollowUp();
    }

    /**
     * Consumes one read of a share and returns the ciphertext payload or the reason it is unavailable.
     * After a stored read, dispatches {@see YopassEvents::SHARE_CONSUMED}. The read is already spent at that point, so a
     * throwing listener is logged and ignored: the reader still receives the ciphertext.
     *
     * The read is one conditional UPDATE (`reads_left > 0`, not revoked, not expired), so two concurrent reveals never
     * both get the ciphertext of a one-time share: the second waits for the first's row lock and then matches no row.
     * `$inUnit` (1.21.0; the public controller writes the access log row there) runs with the consumed share right after
     * the read, in the same transaction when the bundle's write unit is wired (Doctrine ORM driver): if it fails, or a
     * lock conflict happens, the read is rolled back and nobody received the ciphertext. The event is dispatched and the
     * ciphertext returned only after the commit. The write unit is wired with the Doctrine ORM driver and (2.4.2) with
     * the custom driver on a relational platform; it covers the host repository's read when that read goes through
     * the connection of `database.entity_manager`.
     *
     * Without a write unit (MongoDB, custom driver on a non-relational platform) the read is stored on its own and
     * `$inUnit` runs after it. The read is then already spent, so a failure of `$inUnit` is logged as a warning (share
     * reference prefix only, never the id) and the ciphertext is still returned (2.4.2): answering an error would spend
     * the read without delivering it.
     *
     * @param (Closure(SecureShare): void)|null $inUnit
     *
     * @return array{status: string, ciphertext?: string, mode?: string}
     */
    public function consume(string $shareId, ?Closure $inUnit = null): array
    {
        // 2.5.0 (FR-YC-096, Q-YC-17): a readable share whose stored ciphertext is neither a valid v1 envelope nor a
        // legacy box can never be revealed: refuse it without spending a read.
        $stored = $this->shareRepository->find($shareId);
        if ($stored instanceof SecureShare && $this->isDamaged($stored)) {
            return ['status' => self::STATUS_DAMAGED];
        }

        if ($this->writeUnit instanceof ShareWriteUnit) {
            $share = $this->writeUnit->run(function () use ($shareId, $inUnit): ?SecureShare {
                $share = $this->shareRepository->consumeReadIfAvailable($shareId);
                if ($share instanceof SecureShare && $inUnit instanceof Closure) {
                    $inUnit($share);
                }

                return $share;
            });
        } else {
            $share = $this->shareRepository->consumeReadIfAvailable($shareId);
            if ($share instanceof SecureShare && $inUnit instanceof Closure) {
                $this->followUp->run($share, $inUnit);
            }
        }

        if ($share instanceof SecureShare) {
            $this->consumedNotifier?->notify($share, $this->now());

            $ciphertext = $share->getCiphertext();

            return [
                'status'     => 'ok',
                'ciphertext' => $ciphertext,
                'mode'       => $this->resolveMode($ciphertext),
            ];
        }

        $share = $this->shareRepository->find($shareId);

        if (!$share instanceof SecureShare) {
            return ['status' => 'not_found'];
        }

        if ($share->getRevokedAt() instanceof DateTimeImmutable) {
            return ['status' => 'revoked'];
        }

        if ($share->getExpiresAt() <= $this->now()) {
            return ['status' => 'expired'];
        }

        return ['status' => 'consumed'];
    }

    /**
     * Returns ciphertext for the share creator without consuming a read.
     *
     * @return array{
     *     status: string,
     *     availability?: string,
     *     ciphertext?: string,
     *     mode?: string,
     *     payloadKind?: string
     * }
     */
    public function preview(string $shareId): array
    {
        $share = $this->shareRepository->find($shareId);

        if (!$share instanceof SecureShare) {
            return ['status' => 'not_found'];
        }

        $ciphertext = $share->getCiphertext();

        return [
            'status'       => 'ok',
            'availability' => $this->resolveAvailability($share),
            'ciphertext'   => $ciphertext,
            'mode'         => $this->resolveMode($ciphertext),
            'payloadKind'  => $share->getPayloadKind(),
            'maxReads'     => $share->getMaxReads(),
            'readsLeft'    => $share->getReadsLeft(),
            'expiresAt'    => $share->getExpiresAt()->format(DateTimeImmutable::ATOM),
            // ZMT-M2: a blanked share can never be read again, so it is not offered for extension either.
            'extendable' => !$share->getRevokedAt() instanceof DateTimeImmutable && $ciphertext !== '',
        ];
    }

    /**
     * 2.5.0 (FR-YC-096): whether a share that can still be read holds a stored ciphertext the reveal page cannot open
     * (neither a valid v1 envelope nor a legacy bare box). An unreadable share (revoked, expired, consumed, its
     * ciphertext blanked) is never reported damaged: it answers its own state.
     */
    public function isDamaged(SecureShare $share): bool
    {
        return $this->resolveAvailability($share) === 'active' && !ShareEnvelopeV1::isRevealable($share->getCiphertext());
    }

    /**
     * Returns the availability state of a share ("active", "revoked", "expired" or "consumed").
     */
    public function availability(SecureShare $share): string
    {
        return $this->resolveAvailability($share);
    }

    private function resolveAvailability(SecureShare $share): string
    {
        if ($share->getRevokedAt() instanceof DateTimeImmutable) {
            return 'revoked';
        }

        if ($share->getExpiresAt() <= $this->now()) {
            return 'expired';
        }

        if ($share->getReadsLeft() <= 0) {
            return 'consumed';
        }

        return 'active';
    }

    private function resolveMode(string $ciphertext): string
    {
        try {
            /** @var array{v?: int, mode?: string} $parsed */
            $parsed = json_decode($ciphertext, true, 512, JSON_THROW_ON_ERROR);

            if (($parsed['v'] ?? null) === 1 && isset($parsed['mode'])) {
                return $parsed['mode'];
            }
        } catch (JsonException) {
            // Legacy raw box format.
        }

        return 'key';
    }

    private function now(): DateTimeImmutable
    {
        return $this->clock->now();
    }
}
