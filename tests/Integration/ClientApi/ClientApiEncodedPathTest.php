<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Tests\Integration\ClientApi;

use Nowo\YopassBundle\Tests\Support\SecretCapturingLogger;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

use function array_filter;
use function in_array;

/**
 * 2.5.3: the client API recognises its requests as the router does (the path decoded once), so another spelling of a
 * path gets the API's own answer and headers.
 */
final class ClientApiEncodedPathTest extends ClientApiKernelTestCase
{
    /**
     * @return iterable<string, array{0: string, 1?: array<string, string>}>
     */
    public static function apiPaths(): iterable
    {
        yield 'plain' => ['/api/yopass/v1/options'];
        yield 'encoded letter of the prefix' => ['/api/y%6fpass/v1/options'];
        yield 'upper-case hexadecimal digits' => ['/api/y%6Fpass/v1/options'];
        yield 'encoded letter after the prefix' => ['/api/yopass/v1/%6fptions'];
        yield 'encoded slash' => ['/api%2Fyopass/v1%2foptions'];
        yield 'front controller' => ['/index.php/api/y%6fpass/v1/options', ['SCRIPT_NAME' => '/index.php', 'SCRIPT_FILENAME' => '/app/public/index.php']];
    }

    /**
     * @param array<string, string> $server
     */
    #[DataProvider('apiPaths')]
    public function testEverySpellingTheRouterMatchesGetsTheApiAnswer(string $path, array $server = []): void
    {
        $this->boot();

        self::assertError($this->send('GET', $path, null, $server), 401, 'invalid_token');
        self::assertError($this->send('GET', $path, 'unknown-token', $server), 401, 'invalid_token');
        self::assertCount(1, $this->tokens()->requests, 'one resolver call per token');

        $response = $this->send('GET', $path, 'test-token-ann', $server);
        self::assertSame(200, $response->getStatusCode(), (string) $response->getContent());

        // A method the route does not take.
        self::assertError($this->send('PUT', $path, 'test-token-ann', $server), 405, 'method_not_allowed');
        $this->assertNoErrorLogged();
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function unknownApiPaths(): iterable
    {
        yield 'encoded prefix' => ['/api/y%6fpass/v1/nothing'];
        yield 'the encoded prefix alone' => ['/api/y%6fpass/v1'];
        yield 'other letter case after the prefix' => ['/api/y%6fpass/v1/OPTIONS'];
        yield 'encoded twice after the prefix' => ['/api/yopass/v1/%256fptions'];
    }

    #[DataProvider('unknownApiPaths')]
    public function testAnUnknownPathUnderTheEncodedPrefixIsTheApis404(string $path): void
    {
        $this->boot();

        foreach ([null, 'test-token-ann'] as $token) {
            self::assertError($this->send('GET', $path, $token), 404, 'not_found');
        }
        $this->assertNoErrorLogged();
    }

    public function testATrailingSlashIsRedirectedWithTheApiHeaders(): void
    {
        $this->boot();

        foreach (['/api/yopass/v1/options/', '/api/y%6fpass/v1/options/'] as $path) {
            self::assertSame(301, $this->send('GET', $path, null)->getStatusCode());
            self::assertError($this->send('POST', $path, null), 404, 'not_found');
        }
        $this->assertNoErrorLogged();
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function foreignPaths(): iterable
    {
        yield 'encoded twice' => ['/api/y%256fpass/v1/options'];
        yield 'other letter case' => ['/API/yopass/v1/options'];
        yield 'other letter case, encoded' => ['/api/%59opass/v1/options'];
        yield 'another prefix' => ['/api/y%6fpass/v10/options'];
    }

    #[DataProvider('foreignPaths')]
    public function testAPathTheRouterDoesNotMatchIsNotTheApis(string $path): void
    {
        $this->boot();

        $response = $this->send('GET', $path, 'test-token-ann', apiAnswer: false);

        self::assertSame(404, $response->getStatusCode());
        self::assertStringNotContainsString('"ok":false', (string) $response->getContent());
        self::assertNull($response->headers->get('X-Request-Id'));
        self::assertSame([], $this->tokens()->requests);
    }

    public function testEverySpellingSpendsTheSameAddressBudgetOnce(): void
    {
        $this->boot(['client_api' => ['limits' => ['per_ip_per_minute' => 3]]]);

        self::assertError($this->send('GET', '/api/y%6fpass/v1/options', null), 401, 'invalid_token');
        self::assertError($this->send('GET', '/api/yopass/v1/options', 'unknown-token'), 401, 'invalid_token');
        self::assertSame(200, $this->send('GET', '/api%2Fyopass/v1/options', 'test-token-ann')->getStatusCode(), 'the third request is still within the budget of three');
        foreach (['/api/y%6fpass/v1/options', '/api/yopass/v1/options'] as $path) {
            $response = $this->send('GET', $path, 'test-token-ann');
            self::assertError($response, 429, 'rate_limited');
            self::assertGreaterThanOrEqual(1, (int) $response->headers->get('Retry-After'));
        }
        $this->assertNoErrorLogged();
    }

    /**
     * @param array<string, string> $server
     */
    private function send(string $method, string $path, ?string $token, array $server = [], bool $apiAnswer = true): Response
    {
        self::assertNotNull($this->kernel);
        $server += ['REMOTE_ADDR' => '192.0.2.10', 'HTTP_HOST' => 'localhost', 'HTTP_X_YOPASS_CONTEXT' => 'acme'];
        if ($token !== null) {
            $server['HTTP_AUTHORIZATION'] = 'Bearer ' . $token;
        }
        $request  = Request::create($path, $method, [], [], [], $server);
        $response = $this->kernel->handle($request);
        $this->kernel->terminate($request, $response);
        if ($apiAnswer) {
            self::assertSame('no-store, private', $response->headers->get('Cache-Control'));
            self::assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
            self::assertSame('no-referrer', $response->headers->get('Referrer-Policy'));
            self::assertNotNull($response->headers->get('X-Request-Id'));
        }

        return $response;
    }

    private function assertNoErrorLogged(): void
    {
        $records = $this->service('logger', SecretCapturingLogger::class)->records;
        self::assertSame([], array_filter($records, static fn (array $record): bool => in_array($record['level'], ['error', 'critical', 'alert', 'emergency'], true)));
    }
}
