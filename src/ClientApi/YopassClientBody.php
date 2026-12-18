<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\ClientApi;

use JsonException;
use stdClass;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

use function array_key_exists;
use function explode;
use function get_object_vars;
use function in_array;
use function is_numeric;
use function is_resource;
use function is_string;
use function json_decode;
use function preg_match;
use function str_replace;
use function stream_get_contents;
use function strlen;
use function strtolower;
use function trim;

use const JSON_THROW_ON_ERROR;

/**
 * Reads a client API JSON body (2.5.0, FR-YC-042 steps 1–2, FR-YC-044): the media type (`application/json`, charset
 * `utf-8` or none, else `415`), a transport cap on `Content-Length` and on the bytes read (`413`), one JSON object of
 * scalar members at depth ≤ 2 (`400 invalid_json`), then the member names: secret-looking names first, then any name
 * outside the route's allowlist (`422 forbidden_field`, with the name only when it is a plain identifier).
 *
 * No value is ever logged, kept or put in an error: refusals carry the member name at most. Stateless.
 */
final class YopassClientBody
{
    /**
     * Member names refused on every write, compared lower-cased without `_` and `-` (FR-YC-042 step 2): a key, a
     * password, a hint, a secret or its length never reaches the server.
     */
    public const FORBIDDEN_NAMES = [
        'secret', 'plaintext', 'text', 'key', 'decryptkey', 'decryptionkey', 'password', 'passphrase', 'passwordhint',
        'hint', 'keyhash', 'length', 'mode', 'kind', 'data', 'file', 'content',
    ];

    /** A member name echoed back in `field`. */
    private const FIELD_PATTERN = '/^[A-Za-z][A-Za-z0-9_-]{0,31}$/D';

    /**
     * The members of the body.
     *
     * @param int $cap the transport cap in bytes
     * @param bool $required false: an empty body is `{}` (revoke, delete)
     *
     * @throws YopassClientApiException on a refused body
     *
     * @return array<string, mixed>
     */
    public static function read(Request $request, int $cap, bool $required = true): array
    {
        $length = $request->headers->get('Content-Length');
        if ($required) {
            self::assertMediaType($request);
        }
        if (is_numeric($length) && (int) $length > $cap) {
            throw new YopassClientApiException(Response::HTTP_REQUEST_ENTITY_TOO_LARGE, 'payload_too_large');
        }
        $raw = self::contentOf($request, $cap);
        if (!$required) {
            if ($raw === '') {
                return [];
            }
            self::assertMediaType($request);
        }
        if (strlen($raw) > $cap) {
            throw new YopassClientApiException(Response::HTTP_REQUEST_ENTITY_TOO_LARGE, 'payload_too_large');
        }

        try {
            $decoded = json_decode($raw, false, 2, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new YopassClientApiException(Response::HTTP_BAD_REQUEST, 'invalid_json');
        }
        if (!$decoded instanceof stdClass) {
            throw new YopassClientApiException(Response::HTTP_BAD_REQUEST, 'invalid_json');
        }

        return get_object_vars($decoded);
    }

    /**
     * Refuses secret-looking member names first, then any member outside `$allowed` (`422 forbidden_field`).
     *
     * @param array<string, mixed> $members
     * @param list<string> $allowed
     *
     * @throws YopassClientApiException on a refused member
     */
    public static function assertMembers(array $members, array $allowed): void
    {
        foreach ($members as $name => $value) {
            if (in_array(self::normalized((string) $name), self::FORBIDDEN_NAMES, true)) {
                throw self::forbidden((string) $name);
            }
        }
        foreach ($members as $name => $value) {
            if (!in_array((string) $name, $allowed, true)) {
                throw self::forbidden((string) $name);
            }
        }
    }

    /**
     * A member name lower-cased without `_` and `-` (the client's credential scrub rule, FR-YC-030).
     */
    public static function normalized(string $name): string
    {
        return str_replace(['_', '-'], '', strtolower($name));
    }

    /**
     * Whether the body has this member (a JSON `null` counts as present).
     *
     * @param array<string, mixed> $members
     */
    public static function has(array $members, string $name): bool
    {
        return array_key_exists($name, $members);
    }

    private static function forbidden(string $name): YopassClientApiException
    {
        return new YopassClientApiException(
            Response::HTTP_UNPROCESSABLE_ENTITY,
            'forbidden_field',
            [],
            preg_match(self::FIELD_PATTERN, $name) === 1 ? ['field' => $name] : [],
        );
    }

    private static function assertMediaType(Request $request): void
    {
        $type  = (string) $request->headers->get('Content-Type', '');
        $parts = explode(';', $type);
        if (strtolower(trim($parts[0])) !== 'application/json') {
            throw new YopassClientApiException(Response::HTTP_UNSUPPORTED_MEDIA_TYPE, 'unsupported_media_type');
        }
        foreach ($parts as $index => $parameter) {
            if ($index === 0) {
                continue;
            }
            $pair = explode('=', $parameter, 2);
            if (strtolower(trim($pair[0])) === 'charset' && strtolower(trim(trim($pair[1] ?? ''), '"')) !== 'utf-8') {
                throw new YopassClientApiException(Response::HTTP_UNSUPPORTED_MEDIA_TYPE, 'unsupported_media_type');
            }
        }
    }

    /**
     * The body, read up to one byte over the cap (a body over the cap is refused without reading it all).
     */
    private static function contentOf(Request $request, int $cap): string
    {
        $stream = $request->getContent(true);
        if (!is_resource($stream)) {
            return ''; // @codeCoverageIgnore
        }
        $content = stream_get_contents($stream, $cap + 1);

        return is_string($content) ? $content : '';
    }
}
