<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Tests\Integration\ClientApi;

use Nowo\YopassBundle\Tests\Stub\TestUser;
use Nowo\YopassBundle\Tests\Support\Ddd\SecurityUserDto;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\HttpKernel;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;

use function array_column;
use function array_diff;
use function gc_collect_cycles;
use function json_decode;
use function json_encode;
use function memory_get_usage;
use function sprintf;

/**
 * 2.5.0 (FR-YC-070, SC-006): one kept-alive kernel (FrankenPHP worker, kernel reset false: requests go through
 * `http_kernel`, never `Kernel::handle()`, so the services resetter never runs). Two principals in two contexts
 * alternate for 500 rounds; one loses the write grant and the other logs out mid-way. Each answer belongs to the
 * request's own principal and context, and memory stays flat after the warm-up.
 */
final class ClientApiWorkerTest extends ClientApiKernelTestCase
{
    private const ROUNDS = 500;

    private const WARM_UP = 50;

    private const FLIP_AT = 200;

    private const LOGOUT_AT = 300;

    /** Allowed growth after the warm-up (the shares table and the test policy's records grow by one row per create). */
    private const MEMORY_MARGIN = 4 * 1024 * 1024;

    private HttpKernel $http;

    public function testTwoPrincipalsInTwoContextsAlternateInOneKeptAliveKernel(): void
    {
        $this->boot();
        $this->http = $this->service('http_kernel', HttpKernel::class);
        $tokens     = $this->tokens();
        $created    = ['ann|acme' => [], 'ann|beta' => [], 'bob|acme' => []];
        $baseline   = 0;

        for ($round = 0; $round < self::ROUNDS; ++$round) {
            $tokens->requests = [];
            if ($round === self::FLIP_AT) {
                $tokens->tokens['test-token-ann'][2] = false;
            }
            if ($round === self::LOGOUT_AT) {
                self::assertSame(204, $this->send('POST', 'logout', 'test-token-bob', null)->getStatusCode());
            }

            $ann     = $round % 2 === 0;
            $token   = $ann ? 'test-token-ann' : 'test-token-bob';
            $user    = $ann ? 'ann' : 'bob';
            $context = $ann && $round % 4 === 0 ? 'beta' : 'acme';

            if (!$ann && $round >= self::LOGOUT_AT) {
                self::assertSame(401, $this->send('GET', 'options', $token, $context)->getStatusCode(), sprintf('Round %d: a logged-out token never resolves again.', $round));

                continue;
            }

            $options  = $this->decode($this->send('GET', 'options', $token, $context));
            $canWrite = !$ann || $round < self::FLIP_AT;
            self::assertSame($context, $options['context'], sprintf('Round %d', $round));
            self::assertSame($canWrite, $options['scopes']['write'], sprintf('Round %d', $round));

            $create = $this->send('POST', 'shares', $token, $context, ['payload' => self::envelope()], ['HTTP_IDEMPOTENCY_KEY' => self::key()]);
            if ($canWrite) {
                self::assertSame(201, $create->getStatusCode(), (string) $create->getContent());
                $created[$user . '|' . $context][] = $this->decode($create)['id'];
            } else {
                self::assertSame(403, $create->getStatusCode());
                self::assertSame('insufficient_scope', $this->decode($create)['error']);
            }

            $listed = array_column($this->decode($this->send('GET', 'shares?page=1', $token, $context))['items'], 'id');
            self::assertSame([], array_diff($listed, $created[$user . '|' . $context]), sprintf('Round %d: only this principal\'s shares in this context.', $round));

            if ($round + 1 === self::WARM_UP) {
                gc_collect_cycles();
                $baseline = memory_get_usage();
            }
        }

        gc_collect_cycles();
        $growth = memory_get_usage() - $baseline;
        self::assertSame(['id-test-token-bob'], $tokens->revoked);
        self::assertLessThan(self::MEMORY_MARGIN, $growth, sprintf('Memory grew by %d bytes over %d rounds after the warm-up.', $growth, self::ROUNDS - self::WARM_UP));
    }

    /**
     * ZMT-M1: in a kept-alive worker the security token storage keeps whatever the previous request left in it (the
     * API's `security: false` path never overwrites it). The policy features follow the API principal, never that
     * token: a stale token holding the create role does not lend it to carol, and a stale `ROLE_USER` token does not
     * take anything away from the fully granted ann.
     */
    public function testAStaleSecurityTokenNeverDecidesTheApiPrincipalsFeatures(): void
    {
        $this->boot();
        $this->http = $this->service('http_kernel', HttpKernel::class);
        $storage    = $this->service('security.token_storage', TokenStorageInterface::class);

        $roles = ['ROLE_YOPASS', 'ROLE_YOPASS_CREATE', 'ROLE_YOPASS_REVOKE'];
        $storage->setToken(new UsernamePasswordToken(new TestUser('stale', 'stale@example.com', $roles), 'main', $roles));
        $options = $this->decode($this->send('GET', 'options', 'test-token-nocreate', 'acme'));
        self::assertFalse($options['can_create'], 'carol has no create role; the stale token does.');
        $create = $this->send('POST', 'shares', 'test-token-nocreate', 'acme', ['payload' => self::envelope()], ['HTTP_IDEMPOTENCY_KEY' => self::key()]);
        self::assertSame(403, $create->getStatusCode(), (string) $create->getContent());
        self::assertSame('feature_forbidden', $this->decode($create)['error']);

        $storage->setToken(new UsernamePasswordToken(new TestUser('stale', 'stale@example.com', ['ROLE_USER']), 'main', ['ROLE_USER']));
        $options = $this->decode($this->send('GET', 'options', 'test-token-ann', 'acme'));
        self::assertTrue($options['can_create'], 'ann is fully granted; the stale token holds only ROLE_USER.');
        $create = $this->send('POST', 'shares', 'test-token-ann', 'acme', ['payload' => self::envelope()], ['HTTP_IDEMPOTENCY_KEY' => self::key()]);
        self::assertSame(201, $create->getStatusCode(), (string) $create->getContent());
    }

    /**
     * 2.5.1 (ZMT-v-L1): a stale token of another user class whose id equals the API principal's (an admin entity
     * `carol` in another table) never lends its roles: carol stays without the create role.
     */
    public function testAStaleTokenOfAnotherUserClassSharingTheIdNeverDecides(): void
    {
        $this->boot();
        $this->http = $this->service('http_kernel', HttpKernel::class);
        $roles      = ['ROLE_YOPASS', 'ROLE_YOPASS_CREATE', 'ROLE_YOPASS_REVOKE'];
        $this->service('security.token_storage', TokenStorageInterface::class)
            ->setToken(new UsernamePasswordToken(new SecurityUserDto('carol', 'admin-carol', $roles), 'main', $roles));

        self::assertFalse($this->decode($this->send('GET', 'options', 'test-token-nocreate', 'acme'))['can_create']);
        $create = $this->send('POST', 'shares', 'test-token-nocreate', 'acme', ['payload' => self::envelope()], ['HTTP_IDEMPOTENCY_KEY' => self::key()]);
        self::assertSame(403, $create->getStatusCode(), (string) $create->getContent());
    }

    /**
     * @param array<string, mixed>|null $body
     * @param array<string, string> $server
     */
    private function send(string $method, string $path, string $token, ?string $context, ?array $body = null, array $server = []): Response
    {
        $server += ['REMOTE_ADDR' => '192.0.2.10', 'HTTP_HOST' => 'localhost', 'HTTP_AUTHORIZATION' => 'Bearer ' . $token];
        if ($context !== null) {
            $server['HTTP_X_YOPASS_CONTEXT'] = $context;
        }
        if ($body !== null) {
            $server['CONTENT_TYPE'] = 'application/json';
        }
        $request  = Request::create(self::PREFIX . '/' . $path, $method, [], [], [], $server, $body === null ? null : (string) json_encode($body));
        $response = $this->http->handle($request, HttpKernelInterface::MAIN_REQUEST);
        $this->http->terminate($request, $response);

        return $response;
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(Response $response): array
    {
        $data = json_decode((string) $response->getContent(), true);
        self::assertIsArray($data, (string) $response->getContent());

        /* @var array<string, mixed> $data */
        return $data;
    }
}
