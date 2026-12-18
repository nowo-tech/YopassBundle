<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Tests\Integration\ClientApi;

use Nowo\YopassBundle\Event\YopassClientApiDeniedEvent;
use Nowo\YopassBundle\Event\YopassEvents;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

use function file_get_contents;
use function json_decode;
use function str_repeat;

use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;

/**
 * SC-001: one refusal test per row, on a real kernel (FR-YC-002, FR-YC-012, FR-YC-013, FR-YC-042, FR-YC-049,
 * FR-YC-050, FR-YC-090, FR-YC-092, FR-YC-093). Nothing is stored by a refused create.
 */
final class ClientApiRefusalTest extends ClientApiKernelTestCase
{
    public function testTheApiOffHasNoRoute(): void
    {
        $this->boot(apiOn: false);

        $response = $this->call('GET', '/api/yopass/v1/options');
        self::assertSame(404, $response->getStatusCode());
        self::assertStringNotContainsString('"ok":false', (string) $response->getContent(), 'the host\'s own 404, not the API envelope');
    }

    public function testBearerProblemsAre401(): void
    {
        $this->boot();
        $events = &$this->deniedEvents();

        foreach ([null, '', str_repeat('t', 4097), 'unknown-token'] as $token) {
            $response = $this->call('GET', 'options', $token);
            self::assertError($response, 401, 'invalid_token');
            self::assertStringStartsWith('Bearer', (string) $response->headers->get('WWW-Authenticate'));
        }
        self::assertError($this->call('GET', 'options', null, headers: ['Authorization' => 'Basic dXNlcjpwYXNz']), 401, 'invalid_token');
        self::assertCount(1, $events, 'only the resolver refusal is audited (no token, no event)');
        self::assertSame('invalid_token', $events[0]->getReason());
        self::assertSame('192.0.2.0/24', $events[0]->getIpPrefix());
        self::assertSame('nowo_yopass_api_v1_options', $events[0]->getRoute());
        self::assertNull($events[0]->getTokenId());
    }

    public function testModuleForbiddenNamesTheModule(): void
    {
        $this->boot();
        $events = &$this->deniedEvents();

        foreach (['test-token-closed', 'test-token-closed-anon', 'test-token-noaccess'] as $token) {
            $data = self::assertError($response = $this->call('GET', 'shares', $token), 403, 'module_forbidden');
            self::assertSame('yopass', $data['module']);
            self::assertSame('Secret sharing is not available for this account.', $data['message']);
            self::assertNull($response->headers->get('WWW-Authenticate'));
        }
        self::assertSame(['id-test-token-closed', null, 'id-test-token-noaccess'], [$events[0]->getTokenId(), $events[1]->getTokenId(), $events[2]->getTokenId()]);
    }

    public function testAReadOnlyPrincipalCannotWriteAndAWriteOnlyOneCannotRead(): void
    {
        $this->boot();
        $row = $this->create();

        foreach ([['POST', 'shares'], ['POST', 'shares/' . $row['id'] . '/extend'], ['POST', 'shares/' . $row['id'] . '/revoke'], ['DELETE', 'shares/' . $row['id']]] as [$method, $path]) {
            // Before any body parsing: a broken body still answers insufficient_scope.
            $response = $this->call($method, $path, 'test-token-ann-ro', 'not json', ['Content-Type' => 'text/plain']);
            self::assertError($response, 403, 'insufficient_scope');
            self::assertSame('Bearer error="insufficient_scope"', $response->headers->get('WWW-Authenticate'));
        }
        foreach (['options', 'shares', 'shares/' . $row['id']] as $path) {
            self::assertError($this->call('GET', $path, 'test-token-ann-wo'), 403, 'insufficient_scope');
        }
    }

    public function testThePolicyDeniesCreate(): void
    {
        $this->boot();

        self::assertError($this->call('POST', 'shares', 'test-token-nocreate', ['payload' => self::envelope()], ['Idempotency-Key' => self::key()]), 403, 'feature_forbidden');
        self::assertFalse(self::json($this->call('GET', 'options', 'test-token-nocreate'))['can_create']);
    }

    public function testContextRefusals(): void
    {
        $this->boot();

        self::assertError($this->call('GET', 'options', context: null), 400, 'context_required');
        self::assertError($this->call('GET', 'options', context: 'a b'), 400, 'invalid_context');
        self::assertError($this->call('GET', 'options', context: 'gamma'), 403, 'context_forbidden');
        self::assertError($this->call('GET', 'options', 'test-token-bob', context: 'beta'), 403, 'context_forbidden');
        self::assertError($this->call('GET', 'options', 'test-token-bound', context: 'beta'), 403, 'context_forbidden');
        self::assertSame('acme', self::json($this->call('GET', 'options', 'test-token-bound'))['context']);
    }

    public function testABoundTokenOrAHeaderWithoutAContextPolicyFailsClosed(): void
    {
        $this->boot(ports: false);
        $events = &$this->deniedEvents();

        self::assertError($this->call('GET', 'options', 'test-token-bound', context: null), 403, 'context_forbidden');
        self::assertError($this->call('GET', 'options', context: 'acme'), 403, 'context_forbidden');
        self::assertSame('context_unverifiable', $events[0]->getReason());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function forbiddenNames(): iterable
    {
        foreach (['secret', 'Plain_Text', 'text', 'KEY', 'decrypt_key', 'decryption-key', 'password', 'passPhrase', 'password_hint', 'hint', 'key_hash', 'length', 'mode', 'kind', 'data', 'file', 'content'] as $name) {
            yield $name => [$name];
        }
    }

    #[DataProvider('forbiddenNames')]
    public function testForbiddenMembersAreRefusedAndNothingIsStored(string $name): void
    {
        $this->boot();

        $data = self::assertError($this->call('POST', 'shares', body: ['payload' => self::envelope(), $name => 'a value'], headers: ['Idempotency-Key' => self::key()]), 422, 'forbidden_field');
        self::assertSame($name, $data['field']);
        self::assertStringNotContainsString('a value', (string) json_encode($data));
        self::assertSame(0, self::json($this->call('GET', 'shares'))['total']);
    }

    public function testUnknownMembersBodiesAndMediaTypes(): void
    {
        $this->boot();
        $key = ['Idempotency-Key' => self::key()];

        self::assertSame('ttl', self::assertError($this->call('POST', 'shares', body: ['payload' => self::envelope(), 'ttl' => 1], headers: $key), 422, 'forbidden_field')['field']);
        self::assertArrayNotHasKey('field', self::assertError($this->call('POST', 'shares', body: ['payload' => self::envelope(), 'x y' => 1], headers: $key), 422, 'forbidden_field'));
        self::assertError($this->call('POST', 'shares', body: '{"payload":', headers: $key + ['Content-Type' => 'application/json']), 400, 'invalid_json');
        self::assertError($this->call('POST', 'shares', body: '["payload"]', headers: $key + ['Content-Type' => 'application/json']), 400, 'invalid_json');
        self::assertError($this->call('POST', 'shares', body: '{"payload":{"v":1}}', headers: $key + ['Content-Type' => 'application/json']), 400, 'invalid_json');
        self::assertError($this->call('POST', 'shares', body: '{}', headers: $key + ['Content-Type' => 'text/plain']), 415, 'unsupported_media_type');
        self::assertError($this->call('POST', 'shares', body: '{}', headers: $key + ['Content-Type' => 'application/json; charset=latin1']), 415, 'unsupported_media_type');
        self::assertError($this->call('POST', 'shares', body: '{}', headers: $key), 415, 'unsupported_media_type');
        self::assertSame(201, $this->call('POST', 'shares', body: '{"payload":' . json_encode(self::envelope()) . '}', headers: ['Idempotency-Key' => self::key(), 'Content-Type' => 'application/json; charset="UTF-8"; foo=bar'])->getStatusCode());
        self::assertError($this->call('POST', 'shares', body: '{"payload":"' . str_repeat('a', 1_404_100) . '"}', headers: $key + ['Content-Type' => 'application/json']), 413, 'payload_too_large');
        self::assertError($this->call('POST', 'shares', body: '{}', headers: $key + ['Content-Type' => 'application/json', 'Content-Length' => '9999999']), 413, 'payload_too_large');
        self::assertError($this->call('POST', 'shares/' . $this->create()['id'] . '/revoke', body: 'x', headers: ['Content-Type' => 'text/plain']), 415, 'unsupported_media_type');
    }

    public function testOptionRefusals(): void
    {
        $this->boot();

        foreach ([['expiry' => '2h'], ['expiry' => 1], ['max_reads' => 2], ['max_reads' => '1'], ['audience' => 'nobody'], ['audience' => 1]] as $members) {
            $data = self::assertError($this->call('POST', 'shares', body: ['payload' => self::envelope()] + $members, headers: ['Idempotency-Key' => self::key()]), 422, 'invalid_field');
            self::assertSame(array_key_first($members), $data['field']);
        }
        // A JSON number with a fraction is never coerced to an integer.
        $body = '{"payload":' . json_encode(self::envelope(), JSON_UNESCAPED_SLASHES) . ',"max_reads":1.0}';
        self::assertSame('max_reads', self::assertError($this->call('POST', 'shares', body: $body, headers: ['Idempotency-Key' => self::key(), 'Content-Type' => 'application/json']), 422, 'invalid_field')['field']);
    }

    public function testIdempotencyKeyRefusals(): void
    {
        $this->boot();

        self::assertError($this->call('POST', 'shares', body: ['payload' => self::envelope()]), 400, 'idempotency_key_required');
        self::assertError($this->call('POST', 'shares', body: ['payload' => self::envelope()], headers: ['Idempotency-Key' => 'short']), 400, 'idempotency_key_invalid');
    }

    public function testEveryInvalidVectorIsRefusedAndVersionVariantsToo(): void
    {
        $this->boot();
        /** @var array{invalid: list<array{id: string, payload: string}>} $file */
        $file = json_decode((string) file_get_contents(__DIR__ . '/../../vectors/yopass-v1.json'), true, 512, JSON_THROW_ON_ERROR);

        foreach ($file['invalid'] as $case) {
            self::assertError($this->call('POST', 'shares', body: ['payload' => $case['payload']], headers: ['Idempotency-Key' => self::key()]), 422, 'invalid_payload');
        }
        self::assertError($this->call('POST', 'shares', body: ['payload' => 7], headers: ['Idempotency-Key' => self::key()]), 422, 'invalid_payload');
        self::assertError($this->call('POST', 'shares', body: '{}', headers: ['Idempotency-Key' => self::key(), 'Content-Type' => 'application/json']), 422, 'invalid_payload');
        self::assertSame(0, self::json($this->call('GET', 'shares'))['total']);
    }

    public function testBudgetsAnswer429WithRetryAfter(): void
    {
        $this->boot(['client_api' => ['limits' => ['per_ip_per_minute' => 3, 'per_token_per_minute' => 2, 'writes_per_token_per_minute' => 1, 'creates_per_person_per_minute' => 1, 'logout_per_token_per_minute' => 1]]]);
        $this->tokens()->revokeRemoves = false;

        // Per IP, before the token.
        for ($i = 0; $i < 3; ++$i) {
            $this->call('GET', 'options', null, ip: '198.51.100.7');
        }
        $response = $this->call('GET', 'options', 'test-token-ann', ip: '198.51.100.7');
        self::assertError($response, 429, 'rate_limited');
        self::assertGreaterThanOrEqual(1, (int) $response->headers->get('Retry-After'));

        // IPv6 shares one budget per /64.
        for ($i = 1; $i <= 3; ++$i) {
            $this->call('GET', 'options', null, ip: '2001:db8::' . $i);
        }
        self::assertError($this->call('GET', 'options', null, ip: '2001:db8::4'), 429, 'rate_limited');
        self::assertSame(401, $this->call('GET', 'options', null, ip: '2001:db8:0:1::1')->getStatusCode(), 'another /64');

        // Writes per token: the create spends the only write.
        self::assertSame(201, $this->call('POST', 'shares', 'test-token-bob', ['payload' => self::envelope()], ['Idempotency-Key' => self::key()], ip: '203.0.113.1')->getStatusCode());
        self::assertError($this->call('POST', 'shares', 'test-token-bob', ['payload' => self::envelope()], ['Idempotency-Key' => self::key()], ip: '203.0.113.2'), 429, 'rate_limited');
        // Per token: two creates spent the token's two requests.
        self::assertError($this->call('GET', 'options', 'test-token-bob', ip: '203.0.113.3'), 429, 'rate_limited');

        // Creates per person: Ann's two tokens share her create budget.
        self::assertSame(201, $this->call('POST', 'shares', 'test-token-ann', ['payload' => self::envelope()], ['Idempotency-Key' => self::key()], ip: '203.0.113.4')->getStatusCode());
        self::assertError($this->call('POST', 'shares', 'test-token-bound', ['payload' => self::envelope()], ['Idempotency-Key' => self::key()], ip: '203.0.113.5'), 429, 'rate_limited');

        // Logout per token; a module-forbidden token spends its token budget before the 403.
        self::assertSame(204, $this->call('POST', 'logout', 'test-token-nocreate', context: null, ip: '203.0.113.6')->getStatusCode());
        self::assertError($this->call('POST', 'logout', 'test-token-nocreate', context: null, ip: '203.0.113.7'), 429, 'rate_limited');
        for ($i = 0; $i < 2; ++$i) {
            self::assertError($this->call('GET', 'options', 'test-token-closed', ip: '203.0.113.' . (10 + $i)), 403, 'module_forbidden');
        }
        self::assertError($this->call('GET', 'options', 'test-token-closed', ip: '203.0.113.20'), 429, 'rate_limited');
    }

    public function testNotRoutedAndUnmatchedPathsUnderThePrefix(): void
    {
        $this->boot();
        $id = $this->create()['id'];

        foreach (['shares/' . $id . '/preview', 'shares/delete-all', 'shares/' . $id . '/created', 'shares/' . $id . '/access-log', 'nothing'] as $path) {
            self::assertError($this->call('GET', $path), 404, 'not_found');
        }
        $response = self::assertError($this->call('PUT', 'shares/' . $id), 405, 'method_not_allowed');
        self::assertNotEmpty($this->call('PUT', 'shares/' . $id)->headers->get('Allow'));
        unset($response);
        self::assertError($this->call('GET', 'logout'), 405, 'method_not_allowed');
    }

    /**
     * @return list<YopassClientApiDeniedEvent>
     */
    private function &deniedEvents(): array
    {
        $events = [];
        $this->service('event_dispatcher', EventDispatcherInterface::class)->addListener(YopassEvents::CLIENT_API_DENIED, static function (YopassClientApiDeniedEvent $event) use (&$events): void {
            $events[] = $event;
        });

        return $events;
    }
}
