<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Tests\Integration\ClientApi;

use Nowo\YopassBundle\Event\YopassEvents;
use Nowo\YopassBundle\Tests\Support\SecretCapturingLogger;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\Response;

use function count;
use function json_decode;
use function print_r;
use function sodium_bin2base64;
use function str_repeat;

use const SODIUM_BASE64_VARIANT_ORIGINAL;

/**
 * 2.5.0 (SC-005, FR-YC-030): no answer, event or log line holds the box, the salt, a key or plaintext — not even
 * the ones of refused requests.
 */
final class ClientApiSecretMaterialTest extends ClientApiKernelTestCase
{
    private const MARKER = 'PLAINTEXT-MARKER-7f3a';

    public function testNoSecretMaterialLeavesTheServer(): void
    {
        $this->boot();
        $events     = [];
        $dispatcher = $this->service('event_dispatcher', EventDispatcherInterface::class);
        // The lifecycle and denied events. The access-check and list hooks hand host listeners the share entity or
        // the query by design (as for the web); they are host code paths, not audit records.
        foreach ([YopassEvents::SHARE_CREATED, YopassEvents::SHARE_EXTENDED, YopassEvents::SHARE_REVOKED, YopassEvents::SHARE_DELETED, YopassEvents::SHARE_CONSUMED, YopassEvents::CLIENT_API_DENIED] as $name) {
            $dispatcher->addListener($name, static function (object $event) use (&$events): void {
                $events[] = print_r($event, true);
            }, -1024);
        }

        $box       = sodium_bin2base64(str_repeat("\x5a", 64), SODIUM_BASE64_VARIANT_ORIGINAL);
        $salt      = sodium_bin2base64(str_repeat("\x07", 16), SODIUM_BASE64_VARIANT_ORIGINAL);
        $answers   = [];
        $answers[] = $this->call('POST', 'shares', body: ['payload' => '{"v":1,"mode":"key","box":"' . $box . '"}'], headers: ['Idempotency-Key' => self::key()]);
        $password  = $this->call('POST', 'shares', body: ['payload' => '{"v":1,"mode":"password","salt":"' . $salt . '","box":"' . $box . '"}', 'audience' => 'team'], headers: ['Idempotency-Key' => self::key()]);
        $answers[] = $password;
        $id        = json_decode((string) $password->getContent(), true)['id'];
        foreach (['secret', 'password', 'key', 'decrypt_key', 'hint'] as $member) {
            $answers[] = $this->call('POST', 'shares', body: ['payload' => '{"v":1,"mode":"key","box":"' . $box . '"}', $member => self::MARKER], headers: ['Idempotency-Key' => self::key()]);
        }
        $answers[] = $this->call('POST', 'shares', body: ['payload' => '{"v":1,"mode":"key","box":"' . self::MARKER . '"}'], headers: ['Idempotency-Key' => self::key()]);
        $answers[] = $this->call('POST', 'shares', body: '{"payload":"' . self::MARKER, headers: ['Idempotency-Key' => self::key(), 'Content-Type' => 'application/json']);
        $answers[] = $this->call('GET', 'shares');
        $answers[] = $this->call('GET', 'shares/' . $id);
        $answers[] = $this->call('POST', 'shares/' . $id . '/extend', body: ['expiry' => '7d', 'key' => self::MARKER]);
        $answers[] = $this->call('POST', 'shares/' . $id . '/revoke', body: '{}', headers: ['Content-Type' => 'application/json']);
        $answers[] = $this->call('GET', 'options', 'test-token-' . self::MARKER);
        $answers[] = $this->call('DELETE', 'shares/' . $id);

        $logger = $this->service('logger', SecretCapturingLogger::class);
        $seen   = [print_r($logger->records, true), ...$events];
        foreach ($answers as $answer) {
            self::assertInstanceOf(Response::class, $answer);
            $seen[] = (string) $answer->getContent();
            $seen[] = (string) $answer->headers;
        }
        self::assertGreaterThanOrEqual(4, count($events), 'created, revoked, deleted and denied events were seen');
        foreach ($seen as $text) {
            self::assertStringNotContainsString($box, $text);
            self::assertStringNotContainsString($salt, $text);
            self::assertStringNotContainsString(self::MARKER, $text);
        }
    }
}
