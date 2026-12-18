<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Tests\Unit\Envelope;

use Nowo\YopassBundle\Envelope\ShareEnvelopeV1;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function sodium_bin2base64;
use function str_repeat;
use function substr;

use const SODIUM_BASE64_VARIANT_ORIGINAL;

final class ShareEnvelopeV1Test extends TestCase
{
    public static function box(int $bytes = 48): string
    {
        return sodium_bin2base64(str_repeat("\x01", $bytes), SODIUM_BASE64_VARIANT_ORIGINAL);
    }

    public static function salt(): string
    {
        return sodium_bin2base64(str_repeat("\x02", 16), SODIUM_BASE64_VARIANT_ORIGINAL);
    }

    public function testAKeyModeEnvelopeIsParsedAndReEncodedCanonically(): void
    {
        $envelope = ShareEnvelopeV1::parse(" {\n\"box\" : \"" . self::box() . "\",\t\"mode\":\"key\", \"v\":1 } ");

        self::assertInstanceOf(ShareEnvelopeV1::class, $envelope);
        self::assertSame(ShareEnvelopeV1::MODE_KEY, $envelope->mode);
        self::assertNull($envelope->salt);
        self::assertSame(self::box(), $envelope->box);
        self::assertSame('{"v":1,"mode":"key","box":"' . self::box() . '"}', $envelope->canonical());
    }

    public function testAPasswordModeEnvelopeKeepsItsSalt(): void
    {
        $payload  = '{"v":1,"mode":"password","salt":"' . self::salt() . '","box":"' . self::box() . '"}';
        $envelope = ShareEnvelopeV1::parse($payload);

        self::assertInstanceOf(ShareEnvelopeV1::class, $envelope);
        self::assertSame(self::salt(), $envelope->salt);
        self::assertSame($payload, ShareEnvelopeV1::canonicalize($payload));
    }

    public function testTheSmallestBoxIsAccepted(): void
    {
        self::assertInstanceOf(ShareEnvelopeV1::class, ShareEnvelopeV1::parse('{"v":1,"mode":"key","box":"' . self::box(41) . '"}'));
        self::assertNull(ShareEnvelopeV1::parse('{"v":1,"mode":"key","box":"' . self::box(40) . '"}'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function refused(): iterable
    {
        $box  = self::box();
        $salt = self::salt();

        yield 'empty' => [''];
        yield 'not an object' => ['[1]'];
        yield 'empty object' => ['{}'];
        yield 'empty object then junk' => ['{} x'];
        yield 'unterminated object' => ['{'];
        yield 'name not a string' => ['{v:1}'];
        yield 'missing colon' => ['{"v" 1}'];
        yield 'missing value' => ['{"v":'];
        yield 'nested object' => ['{"v":{"a":1},"mode":"key","box":"' . $box . '"}'];
        yield 'nested array' => ['{"v":[1],"mode":"key","box":"' . $box . '"}'];
        yield 'bad literal' => ['{"v":1x,"mode":"key","box":"' . $box . '"}'];
        yield 'malformed number' => ['{"v":1e,"mode":"key","box":"' . $box . '"}'];
        yield 'malformed word' => ['{"v":tru,"mode":"key","box":"' . $box . '"}'];
        yield 'unterminated after' => ['{"v":1'];
        yield 'missing comma' => ['{"v":1 "mode":"key"}'];
        yield 'trailing junk' => ['{"v":1,"mode":"key","box":"' . $box . '"} x'];
        yield 'unterminated string' => ['{"v":1,"mode":"key","box":"abc'];
        yield 'bad escape' => ['{"v":1,"mode":"key","box":"\\x"}'];
        yield 'duplicate member' => ['{"v":1,"mode":"key","mode":"key","box":"' . $box . '"}'];
        yield 'unknown mode' => ['{"v":1,"mode":"other","box":"' . $box . '"}'];
        yield 'mode not a string' => ['{"v":1,"mode":1,"box":"' . $box . '"}'];
        yield 'v as string' => ['{"v":"1","mode":"key","box":"' . $box . '"}'];
        yield 'v as float' => ['{"v":1.0,"mode":"key","box":"' . $box . '"}'];
        yield 'v as two' => ['{"v":2,"mode":"key","box":"' . $box . '"}'];
        yield 'extra member' => ['{"v":1,"mode":"key","box":"' . $box . '","x":1}'];
        yield 'salt in key mode' => ['{"v":1,"mode":"key","salt":"' . $salt . '","box":"' . $box . '"}'];
        yield 'no salt in password' => ['{"v":1,"mode":"password","box":"' . $box . '","x":"y"}'];
        yield 'short salt' => ['{"v":1,"mode":"password","salt":"' . sodium_bin2base64('abc', SODIUM_BASE64_VARIANT_ORIGINAL) . '","box":"' . $box . '"}'];
        yield 'box not a string' => ['{"v":1,"mode":"key","box":true}'];
        yield 'empty box' => ['{"v":1,"mode":"key","box":""}'];
        yield 'box not base64' => ['{"v":1,"mode":"key","box":"!!!!"}'];
        yield 'box url-safe' => ['{"v":1,"mode":"key","box":"' . substr($box, 0, -4) . '-_-_"}'];
        yield 'box without padding' => ['{"v":1,"mode":"key","box":"' . substr(self::box(41), 0, -1) . '"}'];
        yield 'box non canonical bits' => ['{"v":1,"mode":"key","box":"' . substr(self::box(41), 0, -2) . 'B="}'];
    }

    #[DataProvider('refused')]
    public function testInvalidPayloadsAreRefused(string $payload): void
    {
        self::assertNull(ShareEnvelopeV1::parse($payload));
        self::assertNull(ShareEnvelopeV1::canonicalize($payload));
    }

    public function testRevealableIsAValidEnvelopeOrALegacyBox(): void
    {
        self::assertTrue(ShareEnvelopeV1::isRevealable('{"v":1,"mode":"key","box":"' . self::box() . '"}'));
        self::assertTrue(ShareEnvelopeV1::isRevealable(self::box()));
        self::assertFalse(ShareEnvelopeV1::isRevealable(self::box(40)));
        self::assertFalse(ShareEnvelopeV1::isRevealable('{"v":1,"mode":"key","box":"abc"}'));
        self::assertFalse(ShareEnvelopeV1::isRevealable(''));
        self::assertFalse(ShareEnvelopeV1::isRevealable('cipher'));
    }
}
