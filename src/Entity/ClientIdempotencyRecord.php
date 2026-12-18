<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Entity;

use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * One client API idempotency record (2.5.0, FR-YC-065, Q-YC-10): the answer of a write made with an `Idempotency-Key`,
 * kept for `client_api.idempotency_ttl` (default 24 hours) so a retry with the same key and body replays it.
 *
 * It holds no secret and no body: the token id (non-secret), the key, the person (for erasure), the SHA-256 of the
 * canonical parsed body, the route, the share id and the answer's status. The table name follows `table_prefix`
 * (`<prefix>_client_idempotency`, set by SecureShareMetadataListener). Written and read by the bundle's idempotency
 * store only (plain statements, so the claim can be the first statement of the create's unit of work).
 */
#[ORM\Entity]
#[ORM\Table(name: 'yopass_client_idempotency')]
#[ORM\Index(name: 'yopass_client_idempotency_created_at_idx', columns: ['created_at'])]
#[ORM\Index(name: 'yopass_client_idempotency_user_idx', columns: ['user_id'])]
class ClientIdempotencyRecord
{
    public function __construct(
        #[ORM\Id]
        #[ORM\Column(name: 'token_id', type: Types::STRING, length: 128)]
        private string $tokenId,
        #[ORM\Id]
        #[ORM\Column(name: 'idempotency_key', type: Types::STRING, length: 128)]
        private string $idempotencyKey,
        #[ORM\Column(name: 'user_id', type: Types::STRING, length: 128)]
        private string $userId,
        #[ORM\Column(name: 'body_hash', type: Types::STRING, length: 64, options: ['fixed' => true])]
        private string $bodyHash,
        #[ORM\Column(name: 'route', type: Types::STRING, length: 16)]
        private string $route,
        #[ORM\Column(name: 'share_id', type: Types::STRING, length: 36, nullable: true)]
        private ?string $shareId,
        #[ORM\Column(name: 'status', type: Types::SMALLINT)]
        private int $status,
        #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
        private DateTimeImmutable $createdAt,
    ) {
    }

    public function getTokenId(): string
    {
        return $this->tokenId;
    }

    public function getIdempotencyKey(): string
    {
        return $this->idempotencyKey;
    }

    public function getUserId(): string
    {
        return $this->userId;
    }

    public function getBodyHash(): string
    {
        return $this->bodyHash;
    }

    public function getRoute(): string
    {
        return $this->route;
    }

    public function getShareId(): ?string
    {
        return $this->shareId;
    }

    public function getStatus(): int
    {
        return $this->status;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }
}
