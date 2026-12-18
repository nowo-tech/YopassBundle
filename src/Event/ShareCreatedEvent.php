<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Event;

use DateTimeImmutable;
use Nowo\YopassBundle\Creator\CreatorId;
use Nowo\YopassBundle\Entity\SecureShare;
use Nowo\YopassBundle\Support\UserIdResolver;
use Symfony\Contracts\EventDispatcher\Event;

/**
 * Dispatched after a share has been persisted ({@see YopassEvents::SHARE_CREATED}).
 *
 * Zero-knowledge: the payload is metadata only (id, creator, dates, read limit, payload kind). It never carries the
 * ciphertext, the decryption key, a password or any decrypted content, and it does not expose the {@see SecureShare}
 * entity (which holds the ciphertext), so listeners cannot log or forward secret material by accident.
 */
final class ShareCreatedEvent extends Event
{
    private readonly DateTimeImmutable $occurredAt;

    /**
     * Creates the event from share metadata (never the ciphertext).
     */
    public function __construct(
        private readonly string $shareId,
        private readonly object $creator,
        private readonly DateTimeImmutable $createdAt,
        private readonly DateTimeImmutable $expiresAt,
        private readonly int $maxReads,
        private readonly string $payloadKind,
        ?DateTimeImmutable $occurredAt = null,
        private readonly ?ShareClientOrigin $clientOrigin = null,
    ) {
        $this->occurredAt = $occurredAt ?? $createdAt;
    }

    /**
     * Copies the metadata of a share; the ciphertext is deliberately left out.
     */
    public static function fromShare(SecureShare $share, ?object $creator = null, ?DateTimeImmutable $occurredAt = null, ?ShareClientOrigin $clientOrigin = null): self
    {
        return new self(
            $share->getId(),
            $creator ?? $share->getCreator(),
            $share->getCreatedAt(),
            $share->getExpiresAt(),
            $share->getMaxReads(),
            $share->getPayloadKind(),
            $occurredAt,
            $clientOrigin,
        );
    }

    /**
     * Returns the share id.
     */
    public function getShareId(): string
    {
        return $this->shareId;
    }

    /**
     * Returns the creator: with the relation mapping, the application user entity **in the application's entity
     * manager** (since 1.19.0 a lazy reference built from the creator id when the bundle uses its own entity manager);
     * with `user_mapping: id`, a {@see CreatorId}. Prefer {@see self::getCreatorId()}.
     *
     * @deprecated since 2.1.0, use {@see self::getCreatorId()}; removed in 3.0
     */
    public function getCreator(): object
    {
        return $this->creator;
    }

    /**
     * Returns the creation date.
     */
    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    /**
     * Returns the expiration date.
     */
    public function getExpiresAt(): DateTimeImmutable
    {
        return $this->expiresAt;
    }

    /**
     * Returns the maximum number of reads.
     */
    public function getMaxReads(): int
    {
        return $this->maxReads;
    }

    /**
     * Returns the payload kind ("text" or "file").
     */
    public function getPayloadKind(): string
    {
        return $this->payloadKind;
    }

    /**
     * Returns the creator id (`getId()` as a string; null when it exposes none). Since 1.16.
     */
    public function getCreatorId(): ?string
    {
        return UserIdResolver::getId($this->creator);
    }

    /**
     * When the share was stored (the creation date unless the dispatcher gave another instant). Since 2.1.0.
     */
    public function getOccurredAt(): DateTimeImmutable
    {
        return $this->occurredAt;
    }

    /**
     * 2.5.0 (FR-YC-060): the client API origin of the write (channel, token id, context, audience), null for the web
     * and the console.
     */
    public function getClientOrigin(): ?ShareClientOrigin
    {
        return $this->clientOrigin;
    }

    /**
     * 2.5.0: the client channel of the write (e.g. `desktop`), null for the web and the console.
     */
    public function getChannel(): ?string
    {
        return $this->clientOrigin?->channel;
    }
}
