<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\ClientApi;

use RuntimeException;

/**
 * A client API refusal (2.5.0, FR-YC-090): the HTTP status, the stable error code, the answer headers and the extra
 * members of the error body (`field`, `reason`, `code`, `message`, `module`). Rendered by
 * {@see YopassClientApiListener} as `{"ok": false, "error": <code>, "request_id": <id>, …extra}`. It never carries a
 * submitted value.
 */
final class YopassClientApiException extends RuntimeException
{
    /**
     * @param array<string, string> $headers
     * @param array<string, scalar> $extra
     */
    public function __construct(
        public readonly int $status,
        public readonly string $error,
        public readonly array $headers = [],
        public readonly array $extra = [],
    ) {
        parent::__construct($error);
    }
}
