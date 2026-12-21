<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Service;

use DateTimeImmutable;
use Nowo\YopassBundle\Doctrine\HostCreatorReference;
use Nowo\YopassBundle\Doctrine\ShareWriteUnit;
use Nowo\YopassBundle\Entity\SecureShare;
use Nowo\YopassBundle\Event\ShareClientOrigin;
use Nowo\YopassBundle\Event\ShareExtendedEvent;
use Nowo\YopassBundle\Event\YopassEvents;
use Nowo\YopassBundle\Exception\ShareExtendException;
use Nowo\YopassBundle\Repository\ExpirationExtendingShareRepositoryInterface;
use Nowo\YopassBundle\Repository\LimitsExtendingShareRepositoryInterface;
use Nowo\YopassBundle\Repository\MaxReadsRaisingShareRepositoryInterface;
use Nowo\YopassBundle\Repository\ShareRepositoryInterface;
use Nowo\YopassBundle\Share\ShareCommandsInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\Clock;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

use function in_array;
use function ltrim;

/**
 * Extends expiration and max-read limits for existing shares (creator-only).
 *
 * Application code: since 2.1.0 call {@see ShareCommandsInterface::extend()} (by share id).
 */
final readonly class ShareExtender
{
    private ClockInterface $clock;

    /**
     * Creates the extender with the repository, share options, an optional clock and an optional event dispatcher
     * ({@see YopassEvents::SHARE_EXTENDED} after a successful extension).
     *
     * @param array{
     *     expiration_options: list<array{id: string, interval: string}>,
     *     max_reads_options: list<int>
     * } $shareOptions
     */
    public function __construct(
        private ShareRepositoryInterface $shareRepository,
        private array $shareOptions,
        ?ClockInterface $clock = null,
        private ?EventDispatcherInterface $eventDispatcher = null,
        private ?HostCreatorReference $hostCreators = null,
        private ?ShareWriteUnit $writeUnit = null,
    ) {
        $this->clock = $clock ?? new Clock();
    }

    /**
     * Extends the expiration and/or max reads of a share; throws ShareExtendException when nothing valid changes.
     * Dispatches {@see YopassEvents::SHARE_EXTENDED} after the flush.
     *
     * 1.21.0 (REQ-RUNTIME-003): with the bundle's write unit (Doctrine ORM driver) the max reads raise and the new
     * expiration commit together, or not at all: a refused or failed expiration rolls the raise back. With a repository
     * that implements {@see ExpirationExtendingShareRepositoryInterface} the expiration only moves forward (two
     * concurrent extensions keep the later one; a share revoked meanwhile is refused with "revoked", one deleted
     * meanwhile with "not_found" and no event, 2.1.1). 2.5.0 (ZMT-M2): a share whose ciphertext was blanked (its last
     * read, or the purge after expiry) is refused with "unreadable", also when the blanking happens meanwhile. 2.5.2
     * (ZMU-L2): with a repository that implements {@see LimitsExtendingShareRepositoryInterface} (MongoDB, no write
     * unit) both limits are one conditional write, so a refused extension leaves no raise behind.
     *
     * @param string|null $extendedById 2.1.0: the acting user's id when no security user is known (id-based commands)
     * @param ShareClientOrigin|null $origin 2.5.0: the client API origin, handed to the event
     * @param bool $fromNow 2.5.0: the new expiration is the option's interval from now (the client API, FR-YC-044)
     *                      instead of from the later of now and the current expiration (the manage UI)
     */
    public function extend(SecureShare $share, ?string $expiresIn, ?int $maxReads, ?UserInterface $extendedBy = null, ?string $extendedById = null, ?ShareClientOrigin $origin = null, bool $fromNow = false): void
    {
        $oldExpiresAt = $share->getExpiresAt();
        $oldMaxReads  = $share->getMaxReads();

        if ($share->getRevokedAt() instanceof DateTimeImmutable) {
            throw new ShareExtendException('revoked');
        }
        // 2.5.0 (ZMT-M2): a blanked share (consumed or purged after expiry) could only come back as a dead link.
        if ($share->isCiphertextBlanked()) {
            throw new ShareExtendException('unreadable');
        }

        $changed = false;

        $newExpiresAt = null;
        if ($expiresIn !== null && $expiresIn !== '') {
            $newExpiresAt = $this->newExpiration($share, $expiresIn, $fromNow);
            $changed      = true;
        }

        $atomicRaise = null;
        $raiser      = $this->shareRepository instanceof MaxReadsRaisingShareRepositoryInterface ? $this->shareRepository : null;
        if ($maxReads !== null && $maxReads > 0) {
            $this->assertMaxReadsRaise($share, $maxReads);
            if ($raiser !== null) {
                $atomicRaise = $maxReads;
            } else {
                $share->extendMaxReads($maxReads);
            }
            $changed = true;
        }

        if (!$changed) {
            throw new ShareExtendException('nothing_to_extend');
        }

        $write = function () use ($share, $raiser, $atomicRaise, $newExpiresAt, $oldMaxReads): void {
            if ($atomicRaise !== null && $newExpiresAt instanceof DateTimeImmutable && $this->shareRepository instanceof LimitsExtendingShareRepositoryInterface) {
                $this->applyBoth($this->shareRepository, $share, $atomicRaise, $newExpiresAt, $oldMaxReads);

                return;
            }

            // JS-L1: the raise is one conditional UPDATE (reads_left + delta), so concurrent consumes are never given
            // back; it runs first, so a share revoked meanwhile is not extended at all.
            if ($raiser !== null && $atomicRaise !== null && !$raiser->raiseMaxReads($share, $atomicRaise)) {
                throw $this->refused($share, 'max_reads_not_increased');
            }

            if ($newExpiresAt instanceof DateTimeImmutable) {
                $this->applyExpiration($share, $newExpiresAt);
            }

            $this->shareRepository->persist($share);
            $this->shareRepository->flush();
        };
        if ($this->writeUnit instanceof ShareWriteUnit) {
            $this->writeUnit->run($write);
        } else {
            $write();
        }

        // Zero-knowledge: old / new limits only, never the ciphertext.
        $this->eventDispatcher?->dispatch(
            ShareExtendedEvent::fromShare($share, $oldExpiresAt, $oldMaxReads, $extendedBy, $this->hostCreators?->forHost($share->getCreator()), $extendedById, $this->now(), $origin),
            YopassEvents::SHARE_EXTENDED,
        );
    }

    /**
     * 2.5.2 (ZMU-L2): both limits in one conditional write, then the usual save. When it matched nothing, the reason is
     * the max reads if they changed meanwhile, else the expiration.
     */
    private function applyBoth(LimitsExtendingShareRepositoryInterface $repository, SecureShare $share, int $maxReads, DateTimeImmutable $expiresAt, int $oldMaxReads): void
    {
        if (!$repository->extendLimits($share, $maxReads, $expiresAt)) {
            throw $this->refused($share, 'expiration_not_extended', $oldMaxReads);
        }

        $this->shareRepository->persist($share);
        $this->shareRepository->flush();
    }

    /**
     * The new expiration: one conditional write with a repository that supports it (1.21.0), else on the entity.
     */
    private function applyExpiration(SecureShare $share, DateTimeImmutable $expiresAt): void
    {
        if (!$this->shareRepository instanceof ExpirationExtendingShareRepositoryInterface) {
            $share->extendExpiration($expiresAt);

            return;
        }

        if (!$this->shareRepository->extendExpiration($share, $expiresAt)) {
            throw $this->refused($share, 'expiration_not_extended');
        }
    }

    /**
     * Why a conditional write matched nothing (2.1.1, audit YD1-L1): `not_found` when the share was deleted meanwhile
     * (so no view and no event for a gone share), `revoked` when it was revoked, else `$otherwise`. The share is read
     * again first, which also refreshes a managed instance.
     *
     * @param int|null $expectedMaxReads 2.5.2: the max reads the write required; other stored max reads are the reason
     */
    private function refused(SecureShare $share, string $otherwise, ?int $expectedMaxReads = null): ShareExtendException
    {
        $stored = $this->shareRepository->find($share->getId());
        if (!$stored instanceof SecureShare) {
            return new ShareExtendException('not_found');
        }

        return new ShareExtendException(match (true) {
            $stored->getRevokedAt() instanceof DateTimeImmutable                       => 'revoked',
            $stored->isCiphertextBlanked()                                             => 'unreadable',
            $expectedMaxReads !== null && $stored->getMaxReads() !== $expectedMaxReads => 'max_reads_not_increased',
            default                                                                    => $otherwise,
        });
    }

    private function newExpiration(SecureShare $share, string $expiresIn, bool $fromNow): DateTimeImmutable
    {
        $interval = $this->findExpirationInterval($expiresIn);

        if ($interval === null) {
            throw new ShareExtendException('invalid_expiration');
        }

        $now  = $this->now();
        $base = !$fromNow && $share->getExpiresAt() > $now ? $share->getExpiresAt() : $now;
        $new  = $base->modify('+' . ltrim($interval, '+ '));

        if ($new <= $share->getExpiresAt()) {
            throw new ShareExtendException('expiration_not_extended');
        }

        return $new;
    }

    private function findExpirationInterval(string $expiresIn): ?string
    {
        foreach ($this->shareOptions['expiration_options'] as $option) {
            if ($option['id'] === $expiresIn) {
                return $option['interval'];
            }
        }

        return null;
    }

    private function assertMaxReadsRaise(SecureShare $share, int $maxReads): void
    {
        if (!in_array($maxReads, $this->shareOptions['max_reads_options'], true)) {
            throw new ShareExtendException('invalid_max_reads');
        }

        if ($maxReads <= $share->getMaxReads()) {
            throw new ShareExtendException('max_reads_not_increased');
        }
    }

    private function now(): DateTimeImmutable
    {
        return $this->clock->now();
    }
}
