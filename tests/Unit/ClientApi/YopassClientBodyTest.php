<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Tests\Unit\ClientApi;

use Nowo\YopassBundle\ClientApi\YopassClientApiException;
use Nowo\YopassBundle\ClientApi\YopassClientBody;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

final class YopassClientBodyTest extends TestCase
{
    public function testAnOptionalEmptyBodyIsNoMember(): void
    {
        self::assertSame([], YopassClientBody::read(Request::create('/', 'POST'), 100, false));
        self::assertSame(['a' => 1], YopassClientBody::read($this->request('{"a":1}'), 100, false));
    }

    public function testMembersAreReadWithinTheCap(): void
    {
        self::assertSame(['payload' => 'x', 'n' => null], YopassClientBody::read($this->request('{"payload":"x","n":null}'), 100));
        self::assertTrue(YopassClientBody::has(['n' => null], 'n'));
        self::assertFalse(YopassClientBody::has([], 'n'));

        $this->expectExceptionObject(new YopassClientApiException(413, 'payload_too_large'));
        YopassClientBody::read($this->request('{"payload":"' . str_repeat('x', 200) . '"}'), 100);
    }

    public function testTheNameRulesFollowTheClientScrub(): void
    {
        self::assertSame('decryptkey', YopassClientBody::normalized('Decrypt_Key'));
        self::assertSame('passwordhint', YopassClientBody::normalized('password-HINT'));

        try {
            YopassClientBody::assertMembers(['payload' => 'x', 'Mode' => 'key'], ['payload']);
            self::fail('a forbidden name is refused');
        } catch (YopassClientApiException $refused) {
            self::assertSame(['field' => 'Mode'], $refused->extra);
        }

        try {
            YopassClientBody::assertMembers(['payload' => 'x', '1st' => 1], ['payload']);
            self::fail('an unknown name is refused');
        } catch (YopassClientApiException $refused) {
            self::assertSame([], $refused->extra, 'a name that is not a plain identifier is not echoed');
        }

        YopassClientBody::assertMembers(['payload' => 'x'], ['payload']);
        $this->addToAssertionCount(1);
    }

    private function request(string $content): Request
    {
        return Request::create('/', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json'], $content);
    }
}
