<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\ClientApi;

use Nowo\CorrelationContract\CorrelationIdProviderInterface;
use Symfony\Component\HttpFoundation\Request;
use Throwable;

use function bin2hex;
use function is_string;
use function preg_match;
use function random_bytes;

/**
 * The request id of a client API request (2.5.0, FR-YC-090): an incoming `X-Request-Id` of 8–128 characters of
 * `[A-Za-z0-9._-]` is kept, otherwise a random id (32 hex characters) is made; a registered
 * `CorrelationIdProviderInterface` (nowo-tech/correlation-contract) wins when it has a current id. Asked once per
 * request and kept in the request attributes only (FrankenPHP worker mode).
 */
final readonly class YopassClientRequestId
{
    public const HEADER = 'X-Request-Id';

    public const ATTRIBUTE = '_nowo_yopass_request_id';

    public const PATTERN = '/^[A-Za-z0-9._-]{8,128}$/D';

    /**
     * @param object|null $correlation the host's `CorrelationIdProviderInterface`, when registered
     */
    public function __construct(private ?object $correlation = null)
    {
    }

    public function idOf(Request $request): string
    {
        $id = $request->attributes->get(self::ATTRIBUTE);
        if (is_string($id)) {
            return $id;
        }

        $id = $this->correlationId();
        if ($id === null) {
            $incoming = $request->headers->get(self::HEADER);
            $id       = is_string($incoming) && preg_match(self::PATTERN, $incoming) === 1 ? $incoming : bin2hex(random_bytes(16));
        }
        $request->attributes->set(self::ATTRIBUTE, $id);

        return $id;
    }

    private function correlationId(): ?string
    {
        if (!$this->correlation instanceof CorrelationIdProviderInterface) {
            return null;
        }

        try {
            $id = $this->correlation->current()?->value;
        } catch (Throwable) {
            // A failing host provider never turns an answer into a failure.
            return null;
        }

        return is_string($id) && $id !== '' ? $id : null;
    }
}
