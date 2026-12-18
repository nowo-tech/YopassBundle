<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Tests\Unit\ClientApi;

use Nowo\YopassBundle\ClientApi\YopassClientApiController;
use Nowo\YopassBundle\ClientApi\YopassClientApiRouteLoader;
use PHPUnit\Framework\TestCase;

final class YopassClientApiRouteLoaderTest extends TestCase
{
    public function testExactlyTheEightRoutesWhileOn(): void
    {
        $loader = new YopassClientApiRouteLoader(true, '/api/yopass/v1');
        self::assertTrue($loader->supports('.', 'nowo_yopass_client_api'));
        self::assertFalse($loader->supports('.', 'nowo_yopass'));

        $routes = $loader->load('.');
        self::assertCount(8, $routes);
        $create = $routes->get('nowo_yopass_api_v1_shares_create');
        self::assertNotNull($create);
        self::assertSame('/api/yopass/v1/shares', $create->getPath());
        self::assertSame(['POST'], $create->getMethods());
        self::assertSame(YopassClientApiController::class . '::create', $create->getDefault('_controller'));
        self::assertSame('[^/]+', $routes->get('nowo_yopass_api_v1_shares_show')?->getRequirement('id'));
        self::assertNull($routes->get('nowo_yopass_api_v1_options')?->getRequirement('id'));
    }

    public function testNoRouteWhileOff(): void
    {
        self::assertCount(0, (new YopassClientApiRouteLoader(false, '/api/yopass/v1'))->load('.'));
    }
}
