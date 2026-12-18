<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\ClientApi\Model;

/**
 * What the principal resolver may know about the request (2.5.0, FR-YC-010): the method, the path, the client IP (as
 * the framework resolves it behind `trusted_proxies`) and the raw context header (at most 128 bytes kept). Never a
 * body, a cookie or another header. Framework-free.
 */
final readonly class YopassClientRequest
{
    public function __construct(
        public string $method,
        public string $path,
        public ?string $clientIp,
        public ?string $contextHeader,
    ) {
    }
}
