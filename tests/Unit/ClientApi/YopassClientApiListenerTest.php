<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Tests\Unit\ClientApi;

use Nowo\YopassBundle\ClientApi\YopassClientApiListener;
use Nowo\YopassBundle\ClientApi\YopassClientRequestId;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\HttpKernelInterface;

final class YopassClientApiListenerTest extends TestCase
{
    public function testOnlyRequestsUnderThePrefixAreAnswered(): void
    {
        $listener = new YopassClientApiListener(new YopassClientRequestId(), '/api/yopass/v1');
        $kernel   = $this->createStub(HttpKernelInterface::class);

        $outside = new ExceptionEvent($kernel, Request::create('/elsewhere'), HttpKernelInterface::MAIN_REQUEST, new NotFoundHttpException());
        $listener->onException($outside);
        self::assertNull($outside->getResponse());

        // A 404 thrown by a matched route is not the router's: left to the controller's own handling.
        $routed = Request::create('/api/yopass/v1/options');
        $routed->attributes->set('_route', 'nowo_yopass_api_v1_options');
        $event = new ExceptionEvent($kernel, $routed, HttpKernelInterface::MAIN_REQUEST, new NotFoundHttpException());
        $listener->onException($event);
        self::assertNull($event->getResponse());

        $other = new ExceptionEvent($kernel, Request::create('/api/yopass/v1/options'), HttpKernelInterface::MAIN_REQUEST, new RuntimeException('boom'));
        $listener->onException($other);
        self::assertNull($other->getResponse());

        $method = new ExceptionEvent($kernel, Request::create('/api/yopass/v1/logout'), HttpKernelInterface::MAIN_REQUEST, new MethodNotAllowedHttpException(['POST']));
        $listener->onException($method);
        self::assertSame(405, $method->getResponse()?->getStatusCode());
        self::assertSame('POST', $method->getResponse()?->headers->get('Allow'));

        $sub = new ResponseEvent($kernel, Request::create('/api/yopass/v1/options'), HttpKernelInterface::SUB_REQUEST, new Response());
        $listener->onResponse($sub);
        self::assertNull($sub->getResponse()->headers->get('X-Request-Id'));
    }

    public function testARequestIsTheApisByItsRouteElseByThePathDecodedOnce(): void
    {
        $listener = new YopassClientApiListener(new YopassClientRequestId(), '/api/yopass/v1');

        $routed = Request::create('/mounted/elsewhere/options');
        self::assertFalse($listener->isApi($routed));
        $routed->attributes->set('_route', 'nowo_yopass_api_v1_options');
        self::assertTrue($listener->isApi($routed));

        self::assertTrue($listener->isApi(Request::create('/api/y%6fpass/v1')));
        self::assertTrue($listener->isApi(Request::create('/api/y%6fpass/v1/options')));
        self::assertFalse($listener->isApi(Request::create('/api/y%256fpass/v1/options')));
        self::assertFalse($listener->isApi(Request::create('/api/yopass/v10')));

        // A host's own route under the prefix keeps the API's headers.
        $host = Request::create('/api/yopass/v1/host');
        $host->attributes->set('_route', 'app_host');
        self::assertTrue($listener->isApi($host));
    }
}
