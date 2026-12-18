<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Event;

use Symfony\Contracts\EventDispatcher\Event;

/**
 * A client API request was refused (2.5.0, FR-YC-061, {@see YopassEvents::CLIENT_API_DENIED}): every refusal from the
 * resolver step on, `404`s included, for the host's audit. It carries the reason (the error code, or a finer reason such
 * as `context_unverifiable`), the token id and person when known, the client's IP prefix (IPv4 /24, IPv6 /64) and the
 * route name. Never the token, a raw header, a body value or a full IP.
 */
final class YopassClientApiDeniedEvent extends Event
{
    public function __construct(
        private readonly string $reason,
        private readonly ?string $tokenId,
        private readonly ?string $userId,
        private readonly ?string $ipPrefix,
        private readonly string $route,
    ) {
    }

    public function getReason(): string
    {
        return $this->reason;
    }

    public function getTokenId(): ?string
    {
        return $this->tokenId;
    }

    public function getUserId(): ?string
    {
        return $this->userId;
    }

    public function getIpPrefix(): ?string
    {
        return $this->ipPrefix;
    }

    public function getRoute(): string
    {
        return $this->route;
    }
}
