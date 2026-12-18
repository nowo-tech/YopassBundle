<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Tests\Unit\ClientApi;

use Nowo\CorrelationContract\CorrelationId;
use Nowo\CorrelationContract\CorrelationIdProviderInterface;
use Nowo\YopassBundle\ClientApi\YopassClientRequestId;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\HttpFoundation\Request;

final class YopassClientRequestIdTest extends TestCase
{
    public function testAnIncomingIdIsKeptAndAMalformedOneReplaced(): void
    {
        $ids = new YopassClientRequestId();

        $request = Request::create('/', 'GET', [], [], [], ['HTTP_X_REQUEST_ID' => 'abc.DEF-123_x']);
        self::assertSame('abc.DEF-123_x', $ids->idOf($request));

        $request = Request::create('/', 'GET', [], [], [], ['HTTP_X_REQUEST_ID' => 'bad id']);
        $id      = $ids->idOf($request);
        self::assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $id);
        self::assertSame($id, $ids->idOf($request), 'asked once per request');
    }

    public function testTheCorrelationIdWins(): void
    {
        $provider = $this->createStub(CorrelationIdProviderInterface::class);
        $provider->method('current')->willReturn(new CorrelationId('corr-0123456789'));
        self::assertSame('corr-0123456789', (new YopassClientRequestId($provider))->idOf(Request::create('/')));

        $none = $this->createStub(CorrelationIdProviderInterface::class);
        $none->method('current')->willReturn(null);
        self::assertMatchesRegularExpression('/^[0-9a-f]{32}$/', (new YopassClientRequestId($none))->idOf(Request::create('/')));

        $failing = $this->createStub(CorrelationIdProviderInterface::class);
        $failing->method('current')->willThrowException(new RuntimeException('down'));
        self::assertMatchesRegularExpression('/^[0-9a-f]{32}$/', (new YopassClientRequestId($failing))->idOf(Request::create('/')));
    }
}
