<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Tests\Unit\ClientApi;

use Nowo\YopassBundle\ClientApi\Model\YopassClientCall;
use Nowo\YopassBundle\ClientApi\YopassClientApiException;
use Nowo\YopassBundle\ClientApi\YopassClientApiGuard;
use Nowo\YopassBundle\ClientApi\YopassClientRateLimits;
use Nowo\YopassBundle\Security\YopassAccessPolicyInterface;
use Nowo\YopassBundle\Tests\Support\ClientApi\TestPrincipalResolver;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

/**
 * Edges of the guard not reached through a kernel: no dispatcher, no budget, odd IPs and headers.
 */
final class YopassClientApiGuardTest extends TestCase
{
    public function testIpPrefixes(): void
    {
        self::assertSame('192.0.2.0/24', YopassClientApiGuard::ipPrefix('192.0.2.77'));
        self::assertSame('2001:db8:1:2::/64', YopassClientApiGuard::ipPrefix('2001:db8:1:2:3:4:5:6'));
        self::assertNull(YopassClientApiGuard::ipPrefix(null));
        self::assertNull(YopassClientApiGuard::ipPrefix('not an ip'));
    }

    public function testTheBearerHeader(): void
    {
        self::assertSame('abc', YopassClientApiGuard::bearer(Request::create('/', 'GET', [], [], [], ['HTTP_AUTHORIZATION' => 'bearer  abc '])));
        self::assertNull(YopassClientApiGuard::bearer(Request::create('/', 'GET', [], [], [], ['HTTP_AUTHORIZATION' => 'Bearer '])));
        self::assertNull(YopassClientApiGuard::bearer(Request::create('/')));
    }

    public function testWithoutBudgetsOrDispatcherTheChainStillDecides(): void
    {
        $policy = $this->createStub(YopassAccessPolicyInterface::class);
        $policy->method('canAccess')->willReturn(true);
        $policy->method('canList')->willReturn(true);
        $guard = new YopassClientApiGuard(new TestPrincipalResolver(), $policy, new YopassClientRateLimits(['per_ip_per_minute' => 0, 'per_token_per_minute' => 0, 'writes_per_token_per_minute' => 0, 'creates_per_person_per_minute' => 0, 'logout_per_token_per_minute' => 0]));

        $request = Request::create('/api/yopass/v1/shares', 'GET', [], [], [], ['HTTP_AUTHORIZATION' => 'Bearer test-token-ann', 'REMOTE_ADDR' => 'unknown']);
        $call    = $guard->check($request, YopassClientApiGuard::ROUTE_LIST);
        self::assertSame($call, $request->attributes->get(YopassClientCall::ATTRIBUTE));
        self::assertNull($call->contextKey);
        self::assertFalse($guard->revokes());
        self::assertNull($guard->contexts());

        $guard->logout($request);

        $this->expectExceptionObject(new YopassClientApiException(403, 'feature_forbidden'));
        $guard->check(Request::create('/api/yopass/v1/shares', 'POST', [], [], [], ['HTTP_AUTHORIZATION' => 'Bearer test-token-ann']), YopassClientApiGuard::ROUTE_REVOKE);
    }
}
