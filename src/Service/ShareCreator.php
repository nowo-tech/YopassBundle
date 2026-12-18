<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Service;

use Closure;
use Nowo\YopassBundle\Creator\CreatorReferenceResolverInterface;
use Nowo\YopassBundle\Doctrine\HostCreatorReference;
use Nowo\YopassBundle\Doctrine\ShareWriteUnit;
use Nowo\YopassBundle\Dto\ShareCreateData;
use Nowo\YopassBundle\Entity\SecureShare;
use Nowo\YopassBundle\Event\ShareClientOrigin;
use Nowo\YopassBundle\Event\ShareCreatedEvent;
use Nowo\YopassBundle\Event\YopassEvents;
use Nowo\YopassBundle\Repository\ShareRepositoryInterface;
use Nowo\YopassBundle\Share\ShareCommandsInterface;
use Nowo\YopassBundle\ValueObject\Uuid;
use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\Clock;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Persists client-encrypted shares (E2E — server stores ciphertext only).
 *
 * Application code: since 2.1.0 call {@see ShareCommandsInterface::create()} (creator by
 * id, returns a view); this class is the bundle's own implementation and its object-typed signature is removed from
 * the public API in 3.0.
 */
final readonly class ShareCreator
{
    private ClockInterface $clock;

    /**
     * Creates the share creator.
     *
     * @param ShareRepositoryInterface $shareRepository Share persistence
     * @param list<array{id: string, interval: string}> $expirationOptions Allowed expiration options
     * @param ClockInterface|null $clock Clock used to compute expiration dates (REQ-DI-001)
     * @param EventDispatcherInterface|null $eventDispatcher Dispatches {@see YopassEvents::SHARE_CREATED} (metadata only)
     * @param CreatorReferenceResolverInterface|null $creators Turns a non-entity user into the stored creator reference
     * @param HostCreatorReference|null $hostCreators The creator as the application's entity manager sees it, for the event (1.19.0)
     * @param ShareWriteUnit|null $writeUnit 2.5.0: the bundle's write unit (Doctrine ORM driver), so a claim given to
     *                                       {@see self::create()} and the insert commit together
     */
    public function __construct(
        private ShareRepositoryInterface $shareRepository,
        private array $expirationOptions,
        ?ClockInterface $clock = null,
        private ?EventDispatcherInterface $eventDispatcher = null,
        private ?CreatorReferenceResolverInterface $creators = null,
        private ?HostCreatorReference $hostCreators = null,
        private ?ShareWriteUnit $writeUnit = null,
    ) {
        $this->clock = $clock ?? new Clock();
    }

    /**
     * Creates and persists a share holding the client-encrypted ciphertext.
     *
     * 2.5.0: `$origin` (the client API's channel, token id, context and audience) is handed to the event; `$claim`
     * (the client API's idempotency claim) runs with the new share id as the first statement of the insert's unit of
     * work, so the claim and the share commit together, or not at all (Doctrine ORM driver; without a write unit it
     * runs right before the insert). The event is dispatched after the commit.
     *
     * @param object $creator Authenticated user creating the share
     * @param ShareCreateData $data Submitted share metadata and ciphertext
     * @param (Closure(string): void)|null $claim
     *
     * @return SecureShare The persisted share
     */
    public function create(object $creator, ShareCreateData $data, ?ShareClientOrigin $origin = null, ?Closure $claim = null): SecureShare
    {
        $share = new SecureShare((string) Uuid::generate(), $this->creators?->reference($creator) ?? $creator);
        $share
            ->setCiphertext($data->ciphertext)
            ->setExpiresAt($data->resolveExpiresAt($this->expirationOptions, $this->clock->now()))
            ->setMaxReads($data->maxReads)
            ->setPayloadKind($data->payloadKind);

        $insert = function () use ($share, $claim): void {
            if ($claim instanceof Closure) {
                $claim($share->getId());
            }
            $this->shareRepository->persist($share);
            $this->shareRepository->flush();
        };
        if ($claim instanceof Closure && $this->writeUnit instanceof ShareWriteUnit) {
            $this->writeUnit->run($insert);
        } else {
            $insert();
        }

        // Zero-knowledge: the event carries metadata only (never the ciphertext).
        $this->eventDispatcher?->dispatch(ShareCreatedEvent::fromShare($share, $this->hostCreators?->forHost($share->getCreator()), $this->clock->now(), $origin), YopassEvents::SHARE_CREATED);

        return $share;
    }
}
