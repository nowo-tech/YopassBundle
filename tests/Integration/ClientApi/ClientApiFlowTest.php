<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Tests\Integration\ClientApi;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Nowo\YopassBundle\ClientApi\YopassClientApiListener;
use Nowo\YopassBundle\Creator\CreatorId;
use Nowo\YopassBundle\Entity\SecureShare;
use Nowo\YopassBundle\Event\ShareAccessAction;
use Nowo\YopassBundle\Event\ShareAccessCheckEvent;
use Nowo\YopassBundle\Event\ShareCreatedEvent;
use Nowo\YopassBundle\Event\ShareDeletedEvent;
use Nowo\YopassBundle\Event\ShareExtendedEvent;
use Nowo\YopassBundle\Event\ShareRevokedEvent;
use Nowo\YopassBundle\Event\YopassEvents;
use Nowo\YopassBundle\Repository\ShareRepositoryInterface;
use Nowo\YopassBundle\Service\ShareRetentionPurger;
use Nowo\YopassBundle\Tests\Support\ClientApi\QueryCounter;
use Nowo\YopassBundle\Tests\Support\SecretCapturingLogger;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

use function array_column;
use function count;
use function sprintf;
use function str_repeat;

use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;
use const SODIUM_BASE64_VARIANT_ORIGINAL;

/**
 * 2.5.0 client API on a real kernel and SQLite: every route end to end with the test token resolver, context and
 * audience policies (FR-YC-040 – FR-YC-047, FR-YC-065 / 066, Q-YC-14), the ShareRow invariants on every answer.
 */
final class ClientApiFlowTest extends ClientApiKernelTestCase
{
    use ClockSensitiveTrait;

    public function testOptionsDescribeWhatThePrincipalMayDoInThisContext(): void
    {
        $this->boot();

        $response = $this->call('GET', 'options', headers: ['Accept-Language' => 'es-ES,es;q=0.9', 'X-Request-Id' => 'client-request-0001']);
        self::assertSame(200, $response->getStatusCode(), (string) $response->getContent());
        self::assertSame('client-request-0001', $response->headers->get('X-Request-Id'));
        $options = self::json($response);

        self::assertSame(1, $options['api_version']);
        self::assertSame('acme', $options['context']);
        self::assertSame([['key' => 'acme', 'label' => 'Acme'], ['key' => 'beta', 'label' => 'Beta']], $options['contexts']);
        self::assertSame(['read' => true, 'write' => true], $options['scopes']);
        self::assertTrue($options['can_list']);
        self::assertTrue($options['can_create']);
        self::assertTrue($options['can_extend']);
        self::assertTrue($options['can_revoke']);
        self::assertTrue($options['can_delete']);
        self::assertSame(['key', 'password'], $options['modes']);
        self::assertSame('key', $options['default_mode']);
        self::assertTrue($options['allow_custom_password']);
        self::assertSame(8, $options['min_password_length']);
        self::assertSame(['id' => '1h', 'seconds' => 3600, 'label' => '1 hora'], $options['expiry_options'][0]);
        self::assertSame('1h', $options['default_expiry']);
        self::assertSame([1, 3, 10], $options['max_reads_options']);
        self::assertSame(1, $options['default_max_reads']);
        self::assertSame([['value' => 'only-me', 'label' => 'Only me', 'kind' => 'person'], ['value' => 'team', 'label' => 'Team', 'kind' => 'group', 'members' => 3]], $options['audience_choices']);
        self::assertSame('only-me', $options['default_audience']);
        self::assertSame(700000, $options['max_payload_bytes']);
        self::assertSame(524288, $options['max_secret_chars']);
        self::assertSame(41, $options['min_box_bytes']);
        self::assertSame(1, $options['envelope_version']);
        self::assertSame('decrypt_key', $options['key_fragment_param']);
        self::assertSame(20, $options['page_size']);
        self::assertTrue($options['server_logout']);
        self::assertSame(['create' => 'required', 'other_writes' => 'optional', 'ttl_seconds' => 86400], $options['idempotency']);
        self::assertSame(['per_ip_per_minute' => 10000, 'per_token_per_minute' => 10000, 'writes_per_token_per_minute' => 10000, 'creates_per_person_per_minute' => 10000, 'logout_per_token_per_minute' => 0], $options['limits']);

        $readOnly = self::json($this->call('GET', 'options', 'test-token-ann-ro'));
        self::assertSame(['read' => true, 'write' => false], $readOnly['scopes']);
        self::assertFalse($readOnly['can_create']);
        self::assertFalse($readOnly['can_extend']);
        self::assertFalse($readOnly['can_revoke']);
        self::assertFalse($readOnly['can_delete']);
        self::assertTrue($readOnly['can_list']);
    }

    public function testOptionsWithoutPortsAndWithPasswordModeOff(): void
    {
        $this->boot(['sharing' => ['allow_custom_password' => false, 'default_encryption' => 'password', 'min_password_length' => 12]], false);

        $options = self::json($this->call('GET', 'options', context: null));
        self::assertNull($options['context']);
        self::assertSame([], $options['contexts']);
        self::assertSame(['key'], $options['modes']);
        self::assertSame('key', $options['default_mode']);
        self::assertSame(12, $options['min_password_length']);
        self::assertSame([], $options['audience_choices']);
        self::assertNull($options['default_audience']);
        self::assertFalse($options['server_logout']);
        self::assertSame('1 hour', $options['expiry_options'][0]['label']);

        // Password mode while disabled (FR-YC-025), an audience without the port (FR-YC-016).
        $refused = self::assertError($this->call('POST', 'shares', body: ['payload' => self::passwordEnvelope()], headers: ['Idempotency-Key' => self::key()], context: null), 422, 'invalid_field');
        self::assertSame(['field' => 'payload', 'reason' => 'password_mode_disabled'], ['field' => $refused['field'], 'reason' => $refused['reason']]);
        self::assertSame('audience', self::assertError($this->call('POST', 'shares', body: ['payload' => self::envelope(), 'audience' => 'team'], headers: ['Idempotency-Key' => self::key()], context: null), 422, 'invalid_field')['field']);
        self::assertSame('audience', self::assertError($this->call('GET', 'shares?audience=team', context: null), 400, 'invalid_field')['field']);

        $row = $this->create(context: null);
        self::assertNull($row['shared_with']);
        self::assertSame(['id' => null, 'name' => null, 'is_me' => true], $row['creator']);
        self::assertSame(1, self::json($this->call('GET', 'shares', context: null))['total']);
        self::assertSame(204, $this->call('POST', 'logout', context: null)->getStatusCode());
        self::assertSame(200, $this->call('GET', 'options', context: null)->getStatusCode(), 'without a revoker the token stays valid');
    }

    public function testCreateStoresTheCanonicalEnvelopeAndAnswersTheRow(): void
    {
        // One instant for the stored expiration and the row: on a second boundary the row also offered `24h`.
        self::mockTime();
        $this->boot();
        $events = &$this->recordEvents();

        $envelope = self::passwordEnvelope();
        $response = $this->call('POST', 'shares', body: ['payload' => " \n" . str_replace(',', ', ', $envelope), 'expiry' => '24h', 'max_reads' => 3, 'audience' => 'team'], headers: ['Idempotency-Key' => self::key()]);
        self::assertSame(201, $response->getStatusCode(), (string) $response->getContent());
        $row = self::json($response);

        self::assertSame(self::PREFIX . '/shares/' . $row['id'], $response->headers->get('Location'));
        self::assertSame('active', $row['state']);
        self::assertSame(3, $row['max_reads']);
        self::assertSame(3, $row['reads_left']);
        self::assertNull($row['revoked_at']);
        self::assertSame(['value' => 'team', 'label' => 'Team', 'kind' => 'group', 'members' => 3], $row['shared_with']);
        self::assertSame(['id' => 'ann', 'name' => 'Ann', 'is_me' => true], $row['creator']);
        self::assertSame('/share/' . $row['id'], $row['public_path']);
        self::assertSame('http://localhost/share/' . $row['id'], $row['url']);
        self::assertSame(['extend' => ['expiry_options' => ['7d'], 'max_reads_options' => [10]], 'revoke' => true, 'delete' => true], $row['actions']);

        $share = $this->shares()->find((string) $row['id']);
        self::assertInstanceOf(SecureShare::class, $share);
        self::assertSame($envelope, $share->getCiphertext(), 'the canonical re-encoding is stored');
        self::assertSame('text', $share->getPayloadKind());

        $created = $events[YopassEvents::SHARE_CREATED][0] ?? null;
        self::assertInstanceOf(ShareCreatedEvent::class, $created);
        self::assertSame('desktop', $created->getChannel());
        self::assertSame('id-test-token-ann', $created->getClientOrigin()?->tokenId);
        self::assertSame('acme', $created->getClientOrigin()?->contextKey);
        self::assertSame('team', $created->getClientOrigin()?->audience);
    }

    public function testACreateReplayAnswersTheCurrentRowAndAReusedKeyIsRefused(): void
    {
        $this->boot();
        $key     = self::key();
        $payload = self::envelope();

        $first = $this->call('POST', 'shares', body: ['payload' => $payload, 'max_reads' => 1], headers: ['Idempotency-Key' => $key]);
        self::assertSame(201, $first->getStatusCode());
        $id = self::json($first)['id'];

        // Same members in another order, defaults spelled out: a replay (FR-YC-066 c).
        $replay = $this->call('POST', 'shares', body: ['expiry' => '1h', 'payload' => $payload, 'audience' => 'only-me'], headers: ['Idempotency-Key' => $key]);
        self::assertSame(201, $replay->getStatusCode());
        self::assertSame('true', $replay->headers->get('Idempotent-Replayed'));
        self::assertSame($id, self::json($replay)['id']);
        self::assertCount(1, $this->shares()->findByCreator(new CreatorId('ann')));

        self::assertError($this->call('POST', 'shares', body: ['payload' => $payload, 'max_reads' => 3], headers: ['Idempotency-Key' => $key]), 422, 'idempotency_key_reused');
        self::assertError($this->call('POST', 'shares/' . $id . '/revoke', headers: ['Idempotency-Key' => $key]), 422, 'idempotency_key_reused');

        // A replay after revoke answers the current row (FR-YC-066 d); after delete, 404.
        self::assertSame(200, $this->call('POST', 'shares/' . $id . '/revoke')->getStatusCode());
        $afterRevoke = $this->call('POST', 'shares', body: ['payload' => $payload], headers: ['Idempotency-Key' => $key]);
        self::assertSame(201, $afterRevoke->getStatusCode());
        self::assertSame('revoked', self::json($afterRevoke)['state']);
        self::assertSame(204, $this->call('DELETE', 'shares/' . $id)->getStatusCode());
        self::assertError($this->call('POST', 'shares', body: ['payload' => $payload], headers: ['Idempotency-Key' => $key]), 404, 'not_found');

        // Another token may use the same key.
        self::assertSame(201, $this->call('POST', 'shares', 'test-token-bob', ['payload' => $payload], ['Idempotency-Key' => $key])->getStatusCode());
    }

    public function testAnExpiredKeyIsProcessedAsNew(): void
    {
        $this->boot(['client_api' => ['idempotency_ttl' => '1 hour']]);
        $key = self::key();
        self::assertSame(201, $this->call('POST', 'shares', body: ['payload' => self::envelope()], headers: ['Idempotency-Key' => $key])->getStatusCode());

        $this->connection()->executeStatement('UPDATE yopass_client_idempotency SET created_at = ?', ['2000-01-01 00:00:00']);
        self::assertSame(201, $this->call('POST', 'shares', body: ['payload' => self::envelope()], headers: ['Idempotency-Key' => $key])->getStatusCode());
        self::assertSame(1, (int) $this->connection()->fetchOne('SELECT COUNT(*) FROM yopass_client_idempotency'));
    }

    public function testListShowsThePersonsSharesInTheContextNewestFirst(): void
    {
        $this->boot(['shares' => ['list_page_size' => 2]]);
        $first  = $this->create();
        $second = $this->create(extra: ['audience' => 'team']);
        $third  = $this->create();
        $beta   = $this->create(context: 'beta');
        $this->create('test-token-bob');
        self::assertSame(200, $this->call('POST', 'shares/' . $first['id'] . '/revoke')->getStatusCode());

        $this->policy()->describeCalls = 0;
        $page                          = self::json($this->call('GET', 'shares'));
        self::assertSame(1, $page['page']);
        self::assertSame(2, $page['page_size']);
        self::assertSame(4, $page['total'], 'the count is taken before includes() (an upper bound)');
        self::assertSame(2, $page['last_page']);
        self::assertSame(1, $this->policy()->describeCalls, 'one describe() per page');

        $ids = [];
        foreach ([1, 2] as $number) {
            $ids = [...$ids, ...array_column(self::json($this->call('GET', 'shares?page=' . $number))['items'], 'id')];
        }
        self::assertCount(3, $ids);
        self::assertNotContains($beta['id'], $ids, 'a share of another context is left out');
        self::assertSame([], self::json($this->call('GET', 'shares?page=99'))['items']);
        self::assertSame(1, self::json($this->call('GET', 'shares?page=abc'))['page']);

        $active = self::json($this->call('GET', 'shares?state=active'));
        self::assertSame(3, $active['total']);
        self::assertNotContains($first['id'], array_column($active['items'], 'id'));
        $inactive = self::json($this->call('GET', 'shares?state=inactive'));
        self::assertSame([$first['id']], array_column($inactive['items'], 'id'));

        $team = self::json($this->call('GET', 'shares?audience=team'));
        self::assertSame(200, $this->call('GET', 'shares?audience=team')->getStatusCode());
        self::assertGreaterThanOrEqual(1, count($team['items']));
        self::assertSame('invalid_field', self::assertError($this->call('GET', 'shares?state=all'), 400, 'invalid_field')['error']);
        self::assertSame('state', self::assertError($this->call('GET', 'shares?state[]=x'), 400, 'invalid_field')['field']);
        self::assertSame('audience', self::assertError($this->call('GET', 'shares?audience=nobody'), 400, 'invalid_field')['field']);

        $inBeta = [];
        foreach ([1, 2] as $number) {
            $inBeta = [...$inBeta, ...array_column(self::json($this->call('GET', 'shares?page=' . $number, context: 'beta'))['items'], 'id')];
        }
        self::assertSame([$beta['id']], $inBeta);
        self::assertSame(['extend' => false, 'revoke' => false, 'delete' => false], self::json($this->call('GET', 'shares', 'test-token-ann-ro'))['items'][0]['actions']);
        self::assertSame($second['id'], self::json($this->call('GET', 'shares/' . $second['id']))['id']);
        unset($third);
    }

    public function testExtendRevokeAndDelete(): void
    {
        // One instant for the stored expiration and the row: on a second boundary the row still offered `7d`.
        self::mockTime();
        $this->boot();
        $events = &$this->recordEvents();
        $row    = $this->create(extra: ['max_reads' => 1]);
        $id     = $row['id'];

        $extended = $this->call('POST', 'shares/' . $id . '/extend', body: ['expiry' => '7d', 'max_reads' => 3]);
        self::assertSame(200, $extended->getStatusCode(), (string) $extended->getContent());
        $data = self::json($extended);
        self::assertSame(3, $data['max_reads']);
        self::assertSame(['extend' => ['expiry_options' => [], 'max_reads_options' => [10]], 'revoke' => true, 'delete' => true], $data['actions']);
        self::assertGreaterThan(new DateTimeImmutable('+6 days'), new DateTimeImmutable((string) $data['expires_at']));
        $extendEvent = $events[YopassEvents::SHARE_EXTENDED][0] ?? null;
        self::assertInstanceOf(ShareExtendedEvent::class, $extendEvent);
        self::assertSame('desktop', $extendEvent->getChannel());

        self::assertSame('expiry', self::assertError($this->call('POST', 'shares/' . $id . '/extend', body: ['expiry' => '1h']), 409, 'not_extended')['field']);
        self::assertSame('max_reads', self::assertError($this->call('POST', 'shares/' . $id . '/extend', body: ['max_reads' => 1]), 409, 'not_extended')['field']);
        self::assertSame('expiry', self::assertError($this->call('POST', 'shares/' . $id . '/extend', body: ['expiry' => 'forever']), 422, 'invalid_field')['field']);
        self::assertSame('max_reads', self::assertError($this->call('POST', 'shares/' . $id . '/extend', body: ['max_reads' => 7]), 422, 'invalid_field')['field']);
        self::assertSame('expiry', self::assertError($this->call('POST', 'shares/' . $id . '/extend', body: ['expiry' => 7]), 422, 'invalid_field')['field']);
        self::assertSame('max_reads', self::assertError($this->call('POST', 'shares/' . $id . '/extend', body: ['max_reads' => '3']), 422, 'invalid_field')['field']);
        self::assertSame('nothing_to_extend', self::assertError($this->call('POST', 'shares/' . $id . '/extend', body: '{}', headers: ['Content-Type' => 'application/json']), 422, 'invalid_field')['reason']);
        self::assertError($this->call('POST', 'shares/' . $id . '/extend', body: ['ttl' => 3]), 422, 'forbidden_field');

        // Optional key: a replay answers the current row, flagged.
        $key = self::key();
        self::assertSame(200, $this->call('POST', 'shares/' . $id . '/extend', body: ['max_reads' => 10], headers: ['Idempotency-Key' => $key])->getStatusCode());
        $replay = $this->call('POST', 'shares/' . $id . '/extend', body: ['max_reads' => 10], headers: ['Idempotency-Key' => $key]);
        self::assertSame(200, $replay->getStatusCode());
        self::assertSame('true', $replay->headers->get('Idempotent-Replayed'));
        self::assertError($this->call('POST', 'shares/' . $id . '/extend', body: ['max_reads' => 10], headers: ['Idempotency-Key' => 'bad key']), 400, 'idempotency_key_invalid');

        $revokeKey = self::key();
        $revoked   = $this->call('POST', 'shares/' . $id . '/revoke', body: '{}', headers: ['Content-Type' => 'application/json', 'Idempotency-Key' => $revokeKey]);
        self::assertSame(200, $revoked->getStatusCode(), (string) $revoked->getContent());
        self::assertSame('revoked', self::json($revoked)['state']);
        self::assertSame(['extend' => false, 'revoke' => true, 'delete' => true], self::json($revoked)['actions']);
        self::assertSame('', $this->shares()->find($id)?->getCiphertext(), 'Q-YC-14: the ciphertext is blanked on revoke');
        $revokeEvent = $events[YopassEvents::SHARE_REVOKED][0] ?? null;
        self::assertInstanceOf(ShareRevokedEvent::class, $revokeEvent);
        self::assertSame('acme', $revokeEvent->getClientOrigin()?->contextKey);
        self::assertSame('true', $this->call('POST', 'shares/' . $id . '/revoke', headers: ['Idempotency-Key' => $revokeKey])->headers->get('Idempotent-Replayed'));
        self::assertSame(200, $this->call('POST', 'shares/' . $id . '/revoke')->getStatusCode(), 'a second revoke answers the same row');
        self::assertCount(1, $events[YopassEvents::SHARE_REVOKED], 'and dispatches no event');
        self::assertError($this->call('POST', 'shares/' . $id . '/extend', body: ['max_reads' => 10]), 409, 'share_revoked');
        self::assertError($this->call('POST', 'shares/' . $id . '/revoke', body: '{"x":1}', headers: ['Content-Type' => 'application/json']), 422, 'forbidden_field');

        $deleteKey = self::key();
        self::assertSame(204, $this->call('DELETE', 'shares/' . $id, headers: ['Idempotency-Key' => $deleteKey])->getStatusCode());
        $deleteEvent = $events[YopassEvents::SHARE_DELETED][0] ?? null;
        self::assertInstanceOf(ShareDeletedEvent::class, $deleteEvent);
        self::assertSame('id-test-token-ann', $deleteEvent->getClientOrigin()?->tokenId);
        $again = $this->call('DELETE', 'shares/' . $id, headers: ['Idempotency-Key' => $deleteKey]);
        self::assertSame(204, $again->getStatusCode());
        self::assertSame('true', $again->headers->get('Idempotent-Replayed'));
        self::assertError($this->call('DELETE', 'shares/' . $id), 404, 'not_found');
        self::assertError($this->call('POST', 'shares/' . $id . '/revoke'), 404, 'not_found');
        self::assertError($this->call('POST', 'shares/' . $id . '/extend', body: ['max_reads' => 10]), 404, 'not_found');
    }

    public function testForeignOutOfContextAndUnusableIdsAreNotFoundOnEveryShareRoute(): void
    {
        $this->boot();
        $bobs = $this->create('test-token-bob');
        $beta = $this->create(context: 'beta');
        $mine = $this->create();

        foreach (['00000000-0000-4000-8000-00000000dead', $bobs['id'], $beta['id'], 'not-a-uuid', strtoupper((string) $mine['id'])] as $id) {
            self::assertError($this->call('GET', 'shares/' . $id), 404, 'not_found');
            self::assertError($this->call('POST', 'shares/' . $id . '/extend', body: ['max_reads' => 3]), 404, 'not_found');
            self::assertError($this->call('POST', 'shares/' . $id . '/revoke'), 404, 'not_found');
            self::assertError($this->call('DELETE', 'shares/' . $id), 404, 'not_found');
        }
        self::assertSame(200, $this->call('GET', 'shares/' . $beta['id'], context: 'beta')->getStatusCode());
    }

    /**
     * ZMT-M2 (owner decision 2026-12-18): a share whose ciphertext was blanked can never be read again, so it is never
     * extended: consumed by its last read, or expired and swept by the purge. Its row offers no extend; an expired share
     * the purge has not swept yet still can be extended.
     */
    public function testABlankedShareIsNeverExtended(): void
    {
        $this->boot();
        $consumed = $this->create(extra: ['max_reads' => 1]);
        self::assertSame(200, $this->call('POST', '/share/' . $consumed['id'] . '/consume', null, context: null)->getStatusCode());
        self::assertFalse(self::json($this->call('GET', 'shares/' . $consumed['id']))['actions']['extend']);
        self::assertError($this->call('POST', 'shares/' . $consumed['id'] . '/extend', body: ['max_reads' => 3]), 409, 'share_unreadable');
        self::assertError($this->call('POST', 'shares/' . $consumed['id'] . '/extend', body: ['expiry' => '7d']), 409, 'share_unreadable');
        self::assertSame(410, $this->call('POST', '/share/' . $consumed['id'] . '/consume', null, context: null)->getStatusCode(), 'Still gone.');

        $expired = $this->create();
        $this->connection()->executeStatement('UPDATE yopass_secure_shares SET expires_at = ? WHERE id = ?', ['2000-01-01 00:00:00', $expired['id']]);
        self::assertNotFalse(self::json($this->call('GET', 'shares/' . $expired['id']))['actions']['extend'], 'Not swept yet: still readable once extended.');
        $this->service(ShareRetentionPurger::class, ShareRetentionPurger::class)->blankUnreadable();
        $row = self::json($this->call('GET', 'shares/' . $expired['id']));
        self::assertSame('expired', $row['state']);
        self::assertFalse($row['actions']['extend']);
        self::assertError($this->call('POST', 'shares/' . $expired['id'] . '/extend', body: ['expiry' => '7d']), 409, 'share_unreadable');

        $listed = self::json($this->call('GET', 'shares?state=inactive'))['items'];
        self::assertSame([false, false], array_column(array_column($listed, 'actions'), 'extend'));
    }

    public function testEveryVectorRoundTripsThroughTheApiAndThePublicConsume(): void
    {
        $this->boot();
        /** @var array{vectors: list<array<string, mixed>>, acceptedEdge: list<array<string, mixed>>, sizeVectors: list<array<string, mixed>>} $file */
        $file = json_decode((string) file_get_contents(__DIR__ . '/../../vectors/yopass-v1.json'), true, 512, JSON_THROW_ON_ERROR);

        foreach ([...$file['vectors'], ...$file['acceptedEdge']] as $vector) {
            $payload = (string) ($vector['envelope'] ?? $vector['payload']);
            $row     = $this->create(extra: ['max_reads' => 1], payload: $payload);

            $consume = $this->call('POST', '/share/' . $row['id'] . '/consume', null, context: null);
            self::assertSame(200, $consume->getStatusCode(), (string) $consume->getContent());
            $ciphertext = self::json($consume)['ciphertext'];
            self::assertSame($payload, $ciphertext, 'byte-equal to the vector envelope');
            if (isset($vector['text'], $vector['keyHex'])) {
                $box       = sodium_base642bin((string) json_decode($payload, true)['box'], SODIUM_BASE64_VARIANT_ORIGINAL);
                $plaintext = sodium_crypto_secretbox_open(substr($box, 24), substr($box, 0, 24), (string) hex2bin((string) $vector['keyHex']));
                self::assertSame(['kind' => 'text', 'text' => $vector['text']], json_decode((string) $plaintext, true));
            }

            self::assertSame('consumed', self::json($this->call('GET', 'shares/' . $row['id']))['state']);
            self::assertSame('', $this->shares()->find((string) $row['id'])?->getCiphertext(), 'Q-YC-14: blanked on the last read');
            self::assertSame(410, $this->call('POST', '/share/' . $row['id'] . '/consume', null, context: null)->getStatusCode());
        }

        foreach ($file['sizeVectors'] as $size) {
            $text      = str_repeat('a', (int) $size['textLength']);
            $plaintext = json_encode(['kind' => 'text', 'text' => $text], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            $nonce     = (string) hex2bin('404142434445464748494a4b4c4d4e4f5051525354555657');
            $key       = (string) hex2bin('000102030405060708090a0b0c0d0e0f101112131415161718191a1b1c1d1e1f');
            $envelope  = '{"v":1,"mode":"key","box":"' . sodium_bin2base64($nonce . sodium_crypto_secretbox($plaintext, $nonce, $key), SODIUM_BASE64_VARIANT_ORIGINAL) . '"}';
            self::assertSame($size['envelopeSha256'], hash('sha256', $envelope));

            $response = $this->call('POST', 'shares', body: ['payload' => $envelope], headers: ['Idempotency-Key' => self::key()]);
            if ($size['expected'] === 'accepted') {
                // max_secret_chars is published for clients, not enforced: more code points than it, within max_payload_bytes.
                self::assertGreaterThan(524288, (int) $size['textLength']);
                self::assertSame(201, $response->getStatusCode(), (string) $response->getContent());
            } else {
                self::assertError($response, 413, 'payload_too_large');
            }
        }
    }

    public function testTheListQueryCountIsConstantInThePageSize(): void
    {
        $this->boot(['shares' => ['list_page_size' => 50]]);
        $this->create();
        $one = $this->countQueries(fn (): Response => $this->call('GET', 'shares'));
        for ($i = 0; $i < 49; ++$i) {
            $this->insertShare('ann');
        }
        $fifty = $this->countQueries(fn (): Response => $this->call('GET', 'shares'));

        self::assertSame(50, self::json($this->call('GET', 'shares'))['total']);
        self::assertSame($one, $fifty, 'SC-004: same number of queries for 1 and 50 rows');
    }

    public function testLogoutRevokesTheTokenAndAnswers204ForAnyToken(): void
    {
        $this->boot();

        self::assertSame(204, $this->call('POST', 'logout', 'unknown-token', context: null)->getStatusCode());
        self::assertSame(204, $this->call('POST', 'logout', 'test-token-closed-anon', context: null)->getStatusCode());
        self::assertSame(204, $this->call('POST', 'logout', 'test-token-closed', context: null)->getStatusCode());
        self::assertSame(204, $this->call('POST', 'logout', 'test-token-ann-ro', context: 'nowhere')->getStatusCode(), 'no scope or context check');
        self::assertSame(['id-test-token-closed', 'id-test-token-ann-ro'], $this->tokens()->revoked);
        self::assertError($this->call('GET', 'options', 'test-token-ann-ro'), 401, 'invalid_token');
        self::assertError($this->call('POST', 'logout', null, context: null), 401, 'invalid_token');
    }

    /**
     * FR-YC-046a: the 201 row's `actions.delete` says whether an immediate DELETE succeeds.
     */
    public function testTheCreatedRowSaysWhetherTheCreatorMayDeleteItAtOnce(): void
    {
        $this->boot();

        $row = $this->create();
        self::assertTrue($row['actions']['delete']);
        self::assertSame(204, $this->call('DELETE', 'shares/' . $row['id'])->getStatusCode());

        // A principal without the policy's canRevoke: no delete action, and the DELETE is refused.
        $norevoke = $this->create('test-token-norevoke');
        self::assertSame(['extend' => false, 'revoke' => false, 'delete' => false], $norevoke['actions']);
        self::assertError($this->call('DELETE', 'shares/' . $norevoke['id'], 'test-token-norevoke'), 403, 'feature_forbidden');

        // A host rule that refuses deletes: the row says so, and the DELETE is the one 404.
        $this->service('event_dispatcher', EventDispatcherInterface::class)->addListener(YopassEvents::SHARE_ACCESS_CHECK, static function (ShareAccessCheckEvent $event): void {
            if ($event->getAction() === ShareAccessAction::Delete) {
                $event->deny();
            }
        });
        $kept = $this->create();
        self::assertFalse($kept['actions']['delete']);
        self::assertTrue($kept['actions']['revoke']);
        self::assertError($this->call('DELETE', 'shares/' . $kept['id']), 404, 'not_found');
        self::assertSame('revoked', self::json($this->call('POST', 'shares/' . $kept['id'] . '/revoke'))['state']);
    }

    /**
     * ZMT-L2 (FR-YC-046a): when the context policy does not include a share just created (the host's listener has not
     * recorded its context), the 201 row offers no action, because the next call on it would be the one 404.
     */
    public function testACreatedShareTheContextPolicyDoesNotIncludeOffersNoAction(): void
    {
        $this->boot();
        $policy             = $this->policy();
        $policy->onIncludes = static function (string $id) use ($policy): void {
            $policy->contexts[$id] = 'elsewhere';
        };

        $row = $this->create();

        self::assertSame(['extend' => false, 'revoke' => false, 'delete' => false], $row['actions']);
        self::assertError($this->call('DELETE', 'shares/' . $row['id']), 404, 'not_found');
        $shares = array_column(array_column($this->service('logger', SecretCapturingLogger::class)->records, 'context'), 'share');
        self::assertContains($row['id'], $shares, 'The disagreement is logged.');
    }

    /**
     * `public_path` is `<host prefix>/<id>`: the prefix differs per host, the last segment is the lower-case id.
     */
    public function testThePublicPathFollowsTheHostPrefix(): void
    {
        $this->boot(['web_ui' => ['path_prefix' => '/{_locale}'], 'routes' => ['public_show' => ['path' => '/s/{id}']]]);

        $row = $this->create();
        self::assertSame('/en/s/' . $row['id'], $row['public_path']);
        self::assertSame('http://localhost/en/s/' . $row['id'], $row['url']);
    }

    public function testTheErrorListenerLeavesOtherPathsAlone(): void
    {
        $this->boot();
        $listener = $this->service(YopassClientApiListener::class, YopassClientApiListener::class);
        self::assertTrue($listener->isApi(Request::create(self::PREFIX)));
        self::assertFalse($listener->isApi(Request::create(self::PREFIX . 'x')));

        self::assertSame(404, $this->call('GET', '/nowhere', context: null)->getStatusCode());
        self::assertNull($this->call('GET', '/nowhere', context: null)->headers->get('X-Request-Id'));
    }

    /**
     * @return array<string, list<object>>
     */
    private function &recordEvents(): array
    {
        $events     = [];
        $dispatcher = $this->service('event_dispatcher', EventDispatcherInterface::class);
        foreach ([YopassEvents::SHARE_CREATED, YopassEvents::SHARE_EXTENDED, YopassEvents::SHARE_REVOKED, YopassEvents::SHARE_DELETED] as $name) {
            $dispatcher->addListener($name, static function (object $event) use ($name, &$events): void {
                $events[$name][] = $event;
            });
        }

        return $events;
    }

    private function shares(): ShareRepositoryInterface
    {
        return $this->service(ShareRepositoryInterface::class, ShareRepositoryInterface::class);
    }

    private function connection(): Connection
    {
        return $this->service('doctrine.dbal.default_connection', Connection::class);
    }

    private function insertShare(string $creator): void
    {
        $this->connection()->insert('yopass_secure_shares', [
            'id'           => sprintf('00000000-0000-4000-8000-%012d', random_int(1, 999_999_999_999)),
            'ciphertext'   => self::envelope(),
            'expires_at'   => (new DateTimeImmutable('+1 day'))->format('Y-m-d H:i:s'),
            'max_reads'    => 1,
            'reads_left'   => 1,
            'created_at'   => (new DateTimeImmutable())->format('Y-m-d H:i:s'),
            'revoked_at'   => null,
            'payload_kind' => 'text',
            'creator_id'   => $creator,
        ]);
    }

    private function countQueries(callable $call): int
    {
        $logger        = $this->service(QueryCounter::class, QueryCounter::class);
        $logger->count = 0;
        $call();

        return $logger->count;
    }
}
