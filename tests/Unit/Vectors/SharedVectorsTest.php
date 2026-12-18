<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Tests\Unit\Vectors;

use Nowo\YopassBundle\Envelope\ShareEnvelopeV1;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function hash_file;
use function dirname;
use function bin2hex;
use function file_get_contents;
use function json_decode;
use function json_encode;
use function sodium_base642bin;
use function sodium_crypto_pwhash;
use function sodium_crypto_secretbox_open;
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
 * envelope rules of the payload contract (§5, §6) are checked by the production validator of the 2.5.0 client API
 * ({@see ShareEnvelopeV1}, which replaced the 2.4.1 reference validator): it accepts every good vector and the accepted
 * edge case and refuses every invalid payload.
 */
final class SharedVectorsTest extends TestCase
{
    private const FROZEN_SHA256 = 'd2825fd062dc14e52b886b43b1217c78143990682645064376bdee1b90ea2de9';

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
     * 2.5.0: the file is frozen; docs/PAYLOAD.md publishes its SHA-256 for clients to pin.
     */
    public function testTheFileIsFrozenAndItsHashIsPublished(): void
    {
        $root = dirname(__DIR__, 3);
        self::assertSame(self::FROZEN_SHA256, hash_file('sha256', $root . '/tests/vectors/yopass-v1.json'));
        self::assertStringContainsString(self::FROZEN_SHA256, (string) file_get_contents($root . '/docs/PAYLOAD.md'));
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
     * The production validator ({@see ShareEnvelopeV1}, 2.5.0) as an array: the members of an accepted envelope, or
     * null.
     *
     * @return array<string, mixed>|null
     */
    private function validEnvelope(string $payload): ?array
    {
        $envelope = ShareEnvelopeV1::parse($payload);
        if (!$envelope instanceof ShareEnvelopeV1) {
            return null;
        }
        // The canonical form is a valid envelope too, with the same members.
        self::assertInstanceOf(ShareEnvelopeV1::class, ShareEnvelopeV1::parse($envelope->canonical()));

        return ['v' => ShareEnvelopeV1::VERSION, 'mode' => $envelope->mode, 'salt' => $envelope->salt, 'box' => $envelope->box];
    }
}
