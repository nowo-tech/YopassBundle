<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Tests\Integration\ClientApi;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Nowo\YopassBundle\Tests\Support\ClientApi\TestContextAudiencePolicy;
use Nowo\YopassBundle\Tests\Support\ClientApi\TestPrincipalResolver;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\HttpKernelInterface;

use function array_is_list;
use function array_keys;
use function bin2hex;
use function count;
use function extension_loaded;
use function in_array;
use function is_array;
use function is_string;
use function json_decode;
use function json_encode;
use function parse_url;
use function preg_match;
use function random_bytes;
use function sodium_bin2base64;
use function str_ends_with;
use function str_repeat;
use function str_replace;
use function str_starts_with;
use function strtolower;
use function strtoupper;

use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;
use const SODIUM_BASE64_VARIANT_ORIGINAL;

/**
 * Base of the 2.5.0 client API kernel tests: boots {@see ClientApiTestKernel} on SQLite (or YOPASS_TEST_DATABASE_URL in
 * the database group), sends API requests and checks the invariants every answer must keep (FR-YC-030 member names,
 * the ShareRow invariants, the hardening headers).
 */
abstract class ClientApiKernelTestCase extends TestCase
{
    protected const PREFIX = '/api/yopass/v1';

    /** @var list<ClientApiTestKernel> */
    private array $kernels = [];

    protected ?ClientApiTestKernel $kernel = null;

    protected ContainerInterface $container;

    private bool $apiOn = true;

    protected function setUp(): void
    {
        if (!extension_loaded('pdo_sqlite')) {
            self::markTestSkipped('pdo_sqlite is required.'); // @codeCoverageIgnore
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->kernels as $kernel) {
            $kernel->shutdown();
        }
        $this->kernels = [];
        $this->kernel  = null;
        (new Filesystem())->remove(ClientApiTestKernel::baseDir());
    }

    /**
     * @param array<string, mixed> $yopass
     */
    protected function boot(array $yopass = [], bool $ports = true, ?string $databaseUrl = null, bool $apiOn = true): void
    {
        $kernel = new ClientApiTestKernel($yopass, $ports, $databaseUrl, $apiOn);
        $kernel->boot();
        $this->kernels[] = $kernel;
        $this->apiOn     = $apiOn;
        $this->kernel    = $kernel;
        $container       = $kernel->getContainer()->get('test.service_container');
        self::assertInstanceOf(ContainerInterface::class, $container);
        $this->container = $container;

        $em       = $this->service('doctrine.orm.entity_manager', EntityManagerInterface::class);
        $tool     = new SchemaTool($em);
        $metadata = $em->getMetadataFactory()->getAllMetadata();
        $tool->dropSchema($metadata);
        $tool->createSchema($metadata);
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    protected function service(string $id, string $class): object
    {
        $service = $this->container->get($id);
        self::assertInstanceOf($class, $service);

        return $service;
    }

    protected function tokens(): TestPrincipalResolver
    {
        return $this->service(TestPrincipalResolver::class, TestPrincipalResolver::class);
    }

    protected function policy(): TestContextAudiencePolicy
    {
        return $this->service(TestContextAudiencePolicy::class, TestContextAudiencePolicy::class);
    }

    /**
     * Sends a request through the kernel (and terminates it).
     *
     * @param array<string, string> $headers
     * @param array<string, mixed>|string|null $body an array is JSON-encoded with `Content-Type: application/json`
     */
    protected function call(string $method, string $path, ?string $token = 'test-token-ann', array|string|null $body = null, array $headers = [], ?string $context = 'acme', string $ip = '192.0.2.10'): Response
    {
        self::assertNotNull($this->kernel);
        $server = ['REMOTE_ADDR' => $ip, 'HTTP_HOST' => 'localhost'];
        if ($token !== null) {
            $server['HTTP_AUTHORIZATION'] = 'Bearer ' . $token;
        }
        if ($context !== null) {
            $server['HTTP_X_YOPASS_CONTEXT'] = $context;
        }
        $content = $body;
        if (is_array($body)) {
            $content                = json_encode($body, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            $server['CONTENT_TYPE'] = 'application/json';
        }
        foreach ($headers as $name => $value) {
            $server[strtolower($name) === 'content-type' ? 'CONTENT_TYPE' : 'HTTP_' . str_replace('-', '_', strtoupper($name))] = $value;
        }
        $request  = Request::create((str_starts_with($path, '/') ? '' : self::PREFIX . '/') . $path, $method, [], [], [], $server, $content);
        $response = $this->kernel->handle($request, HttpKernelInterface::MAIN_REQUEST, true);
        $this->kernel->terminate($request, $response);
        if ($this->apiOn && str_starts_with($request->getPathInfo(), self::PREFIX)) {
            $this->assertApiAnswer($response);
        }

        return $response;
    }

    /**
     * @return array<string, mixed>
     */
    protected static function json(Response $response): array
    {
        $data = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($data);

        /* @var array<string, mixed> $data */
        return $data;
    }

    /**
     * Asserts an error envelope.
     *
     * @return array<string, mixed>
     */
    protected static function assertError(Response $response, int $status, string $error): array
    {
        self::assertSame($status, $response->getStatusCode(), (string) $response->getContent());
        $data = self::json($response);
        self::assertFalse($data['ok']);
        self::assertSame($error, $data['error']);
        self::assertIsString($data['request_id']);
        self::assertSame($data['request_id'], $response->headers->get('X-Request-Id'));

        return $data;
    }

    /**
     * Creates a share through the API and returns its row.
     *
     * @param array<string, mixed> $extra
     *
     * @return array<string, mixed>
     */
    protected function create(string $token = 'test-token-ann', array $extra = [], ?string $context = 'acme', ?string $payload = null): array
    {
        $response = $this->call('POST', 'shares', $token, ['payload' => $payload ?? self::envelope()] + $extra, ['Idempotency-Key' => self::key()], $context);
        self::assertSame(201, $response->getStatusCode(), (string) $response->getContent());

        return self::json($response);
    }

    protected static function envelope(int $boxBytes = 64): string
    {
        return '{"v":1,"mode":"key","box":"' . sodium_bin2base64(random_bytes($boxBytes), SODIUM_BASE64_VARIANT_ORIGINAL) . '"}';
    }

    protected static function passwordEnvelope(): string
    {
        return '{"v":1,"mode":"password","salt":"' . sodium_bin2base64(str_repeat("\x07", 16), SODIUM_BASE64_VARIANT_ORIGINAL) . '","box":"' . sodium_bin2base64(random_bytes(64), SODIUM_BASE64_VARIANT_ORIGINAL) . '"}';
    }

    protected static function key(): string
    {
        return 'key-' . bin2hex(random_bytes(12));
    }

    /**
     * Every answer under the prefix: hardening headers, a request id, and (JSON bodies) no FR-YC-030 member name and the
     * ShareRow invariants on every row.
     */
    private function assertApiAnswer(Response $response): void
    {
        self::assertSame('no-store, private', $response->headers->get('Cache-Control'));
        self::assertSame('no-cache', $response->headers->get('Pragma'));
        self::assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        self::assertSame('no-referrer', $response->headers->get('Referrer-Policy'));
        self::assertMatchesRegularExpression('/^[A-Za-z0-9._-]{8,128}$/', (string) $response->headers->get('X-Request-Id'));
        $location = $response->headers->get('Location');
        if (is_string($location)) {
            self::assertMatchesRegularExpression('#^' . self::PREFIX . '/shares/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$#', $location);
        }
        $content = (string) $response->getContent();
        if ($content === '') {
            return;
        }
        self::assertStringStartsWith('application/json', (string) $response->headers->get('Content-Type'));
        $data = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($data);
        self::walkMembers($data);
        foreach (isset($data['items']) && is_array($data['items']) ? $data['items'] : (isset($data['public_path']) ? [$data] : []) as $row) {
            self::assertIsArray($row);
            self::assertRow($row);
        }
    }

    /**
     * FR-YC-030: no member with a credential-like name and a string value, at any depth.
     *
     * @param array<mixed> $data
     */
    protected static function walkMembers(array $data): void
    {
        foreach ($data as $name => $value) {
            if (is_string($name) && is_string($value)) {
                self::assertNotContains(str_replace(['_', '-'], '', strtolower($name)), ['token', 'accesstoken', 'refreshtoken', 'sessiontoken', 'idtoken', 'bearer', 'secret', 'clientsecret', 'apikey', 'jwt', 'password', 'ticket'], 'FR-YC-030 member ' . $name);
            }
            if (is_string($name)) {
                self::assertNotContains($name, ['box', 'salt', 'ciphertext', 'plaintext'], 'SC-005 member ' . $name);
            }
            if (is_array($value)) {
                self::walkMembers($value);
            }
        }
    }

    /**
     * The ShareRow invariants (FR-YC-040 rows).
     *
     * @param array<mixed> $row
     */
    protected static function assertRow(array $row): void
    {
        self::assertFalse(array_is_list($row));
        $id = $row['id'];
        self::assertIsString($id);
        self::assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/D', $id);
        $path = $row['public_path'];
        $url  = $row['url'];
        self::assertIsString($path);
        self::assertIsString($url);
        self::assertTrue(str_ends_with($path, '/' . $id));
        $parts = parse_url($url);
        self::assertIsArray($parts);
        self::assertSame($path, $parts['path'] ?? null);
        self::assertSame($url, $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '') . $path);
        foreach ([$path, $url] as $value) {
            self::assertStringNotContainsString('?', $value);
            self::assertStringNotContainsString('#', $value);
            self::assertStringNotContainsString('%', $value);
            self::assertStringNotContainsString('@', $value);
            self::assertSame(0, preg_match('#/\.\.?(/|$)#', $value));
        }
        self::assertContains($row['state'], ['active', 'expired', 'consumed', 'revoked']);
        self::assertIsArray($row['creator']);
        self::assertIsBool($row['creator']['is_me']);
        self::assertIsArray($row['actions']);
        self::assertSame(['extend', 'revoke', 'delete'], array_keys($row['actions']));
        self::assertSame(12, count($row));
        self::assertTrue(in_array($row['actions']['extend'], [false], true) || is_array($row['actions']['extend']));
        foreach (['created_at', 'expires_at'] as $date) {
            self::assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/', (string) $row[$date]);
        }
    }
}
