<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Envelope;

use JsonException;
use SodiumException;

use function array_key_exists;
use function count;
use function in_array;
use function is_string;
use function json_decode;
use function json_encode;
use function ltrim;
use function sodium_base642bin;
use function sodium_bin2base64;
use function str_starts_with;
use function strlen;
use function strspn;
use function substr;

use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;
use const SODIUM_BASE64_VARIANT_ORIGINAL;

/**
 * The share envelope v1 (2.5.0, docs/PAYLOAD.md §6): the JSON string the browser (or a native client) stores as a
 * share's ciphertext, `{"v":1,"mode":"key","box":…}` or `{"v":1,"mode":"password","salt":…,"box":…}`.
 *
 * {@see self::parse()} is the strict check of the client API (FR-YC-021 – FR-YC-023) and of the reveal page's
 * damaged-share guard (FR-YC-096): a JSON object with exactly `v` (the integer literal `1`), `mode` (`key` or
 * `password`), `salt` (password mode only, 16 bytes) and `box` (at least {@see self::MIN_BOX_BYTES} bytes), no
 * duplicate member, both base64 fields standard, padded and canonical (`sodium_base642bin`, never `base64_decode`).
 * {@see self::canonical()} is the bundle's re-encoding (FR-YC-024), byte-identical to what the web writes.
 *
 * A value object without any decrypted content: the box stays encrypted, the server never holds a key. Pure functions
 * only (FrankenPHP worker mode: no state).
 */
final readonly class ShareEnvelopeV1
{
    /** The envelope version this class reads and writes. */
    public const VERSION = 1;

    /** The smallest decoded box: nonce (24) + MAC (16) + one plaintext byte (Q-YC-5). */
    public const MIN_BOX_BYTES = 41;

    /** The decoded salt length of password mode (`crypto_pwhash_SALTBYTES`). */
    public const SALT_BYTES = 16;

    public const MODE_KEY = 'key';

    public const MODE_PASSWORD = 'password';

    /** Nesting deeper than this is refused before decoding (the envelope is a flat object). */
    private const MAX_DEPTH = 2;

    /**
     * @param self::MODE_* $mode
     * @param string|null $salt the base64 salt as received (canonical), password mode only
     * @param string $box the base64 box as received (canonical)
     */
    private function __construct(
        public string $mode,
        public ?string $salt,
        public string $box,
    ) {
    }

    /**
     * The envelope of a payload string, or null when it is not a valid v1 envelope (any reason: the caller answers one
     * error, never the reason or the value).
     */
    public static function parse(string $payload): ?self
    {
        $members = self::members($payload);
        if ($members === null) {
            return null;
        }

        $mode = self::stringMember($members, 'mode');
        if (!in_array($mode, [self::MODE_KEY, self::MODE_PASSWORD], true)) {
            return null;
        }
        $expected = $mode === self::MODE_PASSWORD ? 4 : 3;
        // `v` is the integer literal 1: `1.0`, `1e0`, `true` and the string "1" are refused.
        if (count($members) !== $expected || ($members['v'] ?? null) !== ['1', false]) {
            return null;
        }

        $box = self::canonicalBase64(self::stringMember($members, 'box'), self::MIN_BOX_BYTES, null);
        if ($box === null) {
            return null;
        }

        $salt = null;
        if ($mode === self::MODE_PASSWORD) {
            $salt = self::canonicalBase64(self::stringMember($members, 'salt'), self::SALT_BYTES, self::SALT_BYTES);
            if ($salt === null) {
                return null;
            }
        }

        return new self($mode, $salt, $box);
    }

    /**
     * The canonical re-encoding of a valid envelope, or null.
     */
    public static function canonicalize(string $payload): ?string
    {
        return self::parse($payload)?->canonical();
    }

    /**
     * Whether a stored ciphertext can be revealed by the reveal page (FR-YC-096): a valid v1 envelope, or a legacy bare
     * box (standard padded canonical base64 of at least {@see self::MIN_BOX_BYTES} bytes, written before the envelope).
     */
    public static function isRevealable(string $stored): bool
    {
        if (self::parse($stored) instanceof self) {
            return true;
        }

        return !str_starts_with(ltrim($stored), '{') && self::canonicalBase64($stored, self::MIN_BOX_BYTES, null) !== null;
    }

    /**
     * The bundle's canonical encoding: `json_encode` with `JSON_UNESCAPED_SLASHES`, members `v`, `mode`, `salt`?, `box`.
     */
    public function canonical(): string
    {
        $data = ['v' => self::VERSION, 'mode' => $this->mode];
        if ($this->salt !== null) {
            $data['salt'] = $this->salt;
        }
        $data['box'] = $this->box;

        return json_encode($data, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    /**
     * @param array<string, array{string, bool}> $members
     */
    private static function stringMember(array $members, string $name): ?string
    {
        $member = $members[$name] ?? null;

        return $member !== null && $member[1] ? $member[0] : null;
    }

    /**
     * The top-level members of a flat JSON object: name => [decoded string value, true], or [raw literal, false] for a
     * number / `true` / `false` / `null`. Null when the payload is not exactly one JSON object of scalar members without a
     * duplicate name (json_decode silently keeps the last duplicate, so the object is scanned token by token).
     *
     * @return array<string, array{string, bool}>|null
     */
    private static function members(string $payload): ?array
    {
        $length = strlen($payload);
        $offset = self::skipSpace($payload, 0);
        if ($offset >= $length || $payload[$offset] !== '{') {
            return null;
        }
        $offset  = self::skipSpace($payload, $offset + 1);
        $members = [];
        if ($offset < $length && $payload[$offset] === '}') {
            return self::end($payload, $offset + 1) ? $members : null;
        }

        while (true) {
            $name = self::string($payload, $offset);
            if ($name === null || array_key_exists($name[0], $members)) {
                return null;
            }
            $offset = self::skipSpace($payload, $name[1]);
            if ($offset >= $length || $payload[$offset] !== ':') {
                return null;
            }
            $offset = self::skipSpace($payload, $offset + 1);
            if ($offset >= $length) {
                return null;
            }
            $isString = $payload[$offset] === '"';
            $value    = $isString ? self::string($payload, $offset) : self::literal($payload, $offset);
            if ($value === null) {
                return null;
            }
            $members[$name[0]] = [$value[0], $isString];
            $offset            = self::skipSpace($payload, $value[1]);
            if ($offset >= $length) {
                return null;
            }
            if ($payload[$offset] === '}') {
                return self::end($payload, $offset + 1) ? $members : null;
            }
            if ($payload[$offset] !== ',') {
                return null;
            }
            $offset = self::skipSpace($payload, $offset + 1);
        }
    }

    /**
     * A JSON string token at `$offset`: [decoded value, offset after it], or null.
     *
     * @return array{string, int}|null
     */
    private static function string(string $payload, int $offset): ?array
    {
        $length = strlen($payload);
        if ($offset >= $length || $payload[$offset] !== '"') {
            return null;
        }
        $end = $offset + 1;
        while ($end < $length && $payload[$end] !== '"') {
            $end += $payload[$end] === '\\' ? 2 : 1;
        }
        if ($end >= $length) {
            return null;
        }

        try {
            $value = json_decode(substr($payload, $offset, $end - $offset + 1), false, self::MAX_DEPTH, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }

        return is_string($value) ? [$value, $end + 1] : null;
    }

    /**
     * A JSON number or `true` / `false` / `null` literal at `$offset`: [raw literal, offset after it], or null (objects
     * and arrays are refused: the envelope is flat).
     *
     * @return array{string, int}|null
     */
    private static function literal(string $payload, int $offset): ?array
    {
        $span = strspn($payload, '0123456789+-.eEtrufalsn', $offset);
        if ($span === 0) {
            return null;
        }
        $raw = substr($payload, $offset, $span);

        try {
            json_decode($raw, false, self::MAX_DEPTH, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }

        return [$raw, $offset + $span];
    }

    private static function end(string $payload, int $offset): bool
    {
        return self::skipSpace($payload, $offset) === strlen($payload);
    }

    private static function skipSpace(string $payload, int $offset): int
    {
        return $offset + strspn($payload, " \t\n\r", $offset);
    }

    /**
     * The value itself when it is standard padded canonical base64 of an allowed decoded length, else null.
     */
    private static function canonicalBase64(mixed $value, int $min, ?int $max): ?string
    {
        if (!is_string($value) || $value === '') {
            return null;
        }

        try {
            $bytes = sodium_base642bin($value, SODIUM_BASE64_VARIANT_ORIGINAL);
        } catch (SodiumException) {
            return null;
        }
        $size = strlen($bytes);
        if ($size < $min || ($max !== null && $size > $max)) {
            return null;
        }

        return sodium_bin2base64($bytes, SODIUM_BASE64_VARIANT_ORIGINAL) === $value ? $value : null;
    }
}
