<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Tests\Unit\Vectors;

use JsonException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SodiumException;

use function array_is_list;
use function array_keys;
use function array_unique;
use function bin2hex;
use function count;
use function file_get_contents;
use function in_array;
use function is_array;
use function is_int;
use function is_string;
use function json_decode;
use function json_encode;
use function preg_match;
use function preg_match_all;
use function sodium_base642bin;
use function sodium_bin2base64;
use function sodium_crypto_pwhash;
use function sodium_crypto_secretbox_open;
use function sort;
use function strlen;
use function substr;

use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;
use const JSON_UNESCAPED_UNICODE;
use const SODIUM_BASE64_VARIANT_ORIGINAL;
use const SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING;
use const SODIUM_CRYPTO_PWHASH_ALG_ARGON2ID13;
use const SODIUM_CRYPTO_PWHASH_MEMLIMIT_INTERACTIVE;
use const SODIUM_CRYPTO_PWHASH_OPSLIMIT_INTERACTIVE;

/**
 * Release gate (2.4.1): the shared share-format vectors `tests/vectors/yopass-v1.json`, checked with ext-sodium. The
 * same file gates the bundle's JavaScript (Vitest, `yopass-vectors.test.ts`) and native clients.
 *
 * The good vectors are rebuilt part by part (key or Argon2id key, box decoding, secretbox open, inner JSON). The
 * envelope rules of the payload contract (§5, §6) are checked by a reference validator kept in this test: it accepts
 * every good vector and the accepted edge case and refuses every invalid payload. The 2.5.0 client API ships the
 * production validator; this reference then gives way to it.
 */
final class SharedVectorsTest extends TestCase
{
    private const FILE = __DIR__ . '/../../vectors/yopass-v1.json';

    /**
     * @return array<string, mixed>
     */
    private static function file(): array
    {
        $data = json_decode((string) file_get_contents(self::FILE), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($data);

        /* @var array<string, mixed> $data */
        return $data;
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function goodVectors(): iterable
    {
        /** @var list<array<string, mixed>> $vectors */
        $vectors = self::file()['vectors'];
        foreach ($vectors as $vector) {
            yield (string) $vector['id'] => [$vector];
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidPayloads(): iterable
    {
        /** @var list<array{id: string, payload: string}> $invalid */
        $invalid = self::file()['invalid'];
        foreach ($invalid as $case) {
            yield $case['id'] => [$case['payload']];
        }
    }

    public function testTheFileHoldsTheFiveGoodVectorsOfEnvelopeV1(): void
    {
        $file = self::file();

        self::assertSame('yopass share envelope v1', $file['format']);
        self::assertIsArray($file['vectors']);
        self::assertCount(5, $file['vectors']);
        self::assertIsArray($file['invalid']);
        self::assertNotEmpty($file['invalid']);
    }

    /**
     * @param array<string, mixed> $vector
     */
    #[DataProvider('goodVectors')]
    public function testEachGoodVectorDecryptsWithExtSodium(array $vector): void
    {
        $envelope = $this->validEnvelope((string) $vector['envelope']);
        self::assertIsArray($envelope, 'the reference validator accepts the vector');
        self::assertSame($vector['mode'], $envelope['mode']);

        $box = sodium_base642bin((string) $envelope['box'], SODIUM_BASE64_VARIANT_ORIGINAL);
        self::assertSame($vector['boxHex'], bin2hex($box));

        if ($vector['mode'] === 'password') {
            $salt = sodium_base642bin((string) $envelope['salt'], SODIUM_BASE64_VARIANT_ORIGINAL);
            self::assertSame($vector['saltHex'], bin2hex($salt));
            $key = sodium_crypto_pwhash(
                32,
                (string) $vector['password'],
                $salt,
                SODIUM_CRYPTO_PWHASH_OPSLIMIT_INTERACTIVE,
                SODIUM_CRYPTO_PWHASH_MEMLIMIT_INTERACTIVE,
                SODIUM_CRYPTO_PWHASH_ALG_ARGON2ID13,
            );
        } else {
            $key = sodium_base642bin((string) $vector['keyFragment'], SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING);
        }
        self::assertSame($vector['keyHex'], bin2hex($key));

        $plaintext = sodium_crypto_secretbox_open(substr($box, 24), substr($box, 0, 24), $key);
        self::assertIsString($plaintext);
        self::assertSame($vector['plaintextHex'], bin2hex($plaintext));
        self::assertSame(['kind' => 'text', 'text' => $vector['text']], json_decode($plaintext, true, 512, JSON_THROW_ON_ERROR));
        // The plaintext bytes are exactly what JSON.stringify writes (no escaped slashes or Unicode).
        self::assertSame($plaintext, json_encode(['kind' => 'text', 'text' => $vector['text']], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    #[DataProvider('invalidPayloads')]
    public function testEachInvalidPayloadIsRefused(string $payload): void
    {
        self::assertNull($this->validEnvelope($payload));
    }

    public function testTheAcceptedEdgeCaseIsAccepted(): void
    {
        /** @var list<array{payload: string, boxHex: string}> $edges */
        $edges = self::file()['acceptedEdge'];
        self::assertNotEmpty($edges);

        foreach ($edges as $edge) {
            $envelope = $this->validEnvelope($edge['payload']);
            self::assertIsArray($envelope);
            self::assertSame($edge['boxHex'], bin2hex(sodium_base642bin((string) $envelope['box'], SODIUM_BASE64_VARIANT_ORIGINAL)));
        }
    }

    /**
     * Reference envelope check of the payload contract: a JSON object with exactly `v` (the integer literal 1),
     * `mode` (`key` | `password`), `salt` (password mode only, 16 bytes) and `box` (at least 41 bytes), no duplicate
     * member, both base64 fields standard, padded and canonical.
     *
     * @return array<string, mixed>|null
     */
    private function validEnvelope(string $payload): ?array
    {
        // Duplicate members: json_decode keeps the last one silently, so count the top-level member names first.
        if (preg_match_all('/"(v|mode|salt|box)"\s*:/', $payload, $names) !== false
            && count($names[1]) !== count(array_unique($names[1]))) {
            return null;
        }

        try {
            $data = json_decode($payload, true, 3, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }

        if (!is_array($data) || array_is_list($data)) {
            return null;
        }

        $mode     = $data['mode'] ?? null;
        $expected = $mode === 'password' ? ['v', 'mode', 'salt', 'box'] : ['v', 'mode', 'box'];
        $keys     = array_keys($data);
        sort($keys);
        sort($expected);

        if ($keys !== $expected || !in_array($mode, ['key', 'password'], true)) {
            return null;
        }

        // `v` is the integer literal 1: 1.0, 1e0, true and "1" are refused.
        if (!is_int($data['v']) || $data['v'] !== 1 || preg_match('/"v"\s*:\s*1\s*[,}]/', $payload) !== 1) {
            return null;
        }

        $box = $this->canonicalBase64($data['box']);
        if ($box === null || strlen($box) < 41) {
            return null;
        }

        if ($mode === 'password') {
            $salt = $this->canonicalBase64($data['salt']);
            if ($salt === null || strlen($salt) !== 16) {
                return null;
            }
        }

        return $data;
    }

    private function canonicalBase64(mixed $value): ?string
    {
        if (!is_string($value) || $value === '') {
            return null;
        }

        try {
            $bytes = sodium_base642bin($value, SODIUM_BASE64_VARIANT_ORIGINAL);
        } catch (SodiumException) {
            return null;
        }

        return sodium_bin2base64($bytes, SODIUM_BASE64_VARIANT_ORIGINAL) === $value ? $bytes : null;
    }
}
