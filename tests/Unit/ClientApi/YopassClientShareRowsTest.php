<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Tests\Unit\ClientApi;

use DateTimeImmutable;
use LogicException;
use Nowo\YopassBundle\ClientApi\Model\YopassClientAudience;
use Nowo\YopassBundle\ClientApi\Model\YopassClientCall;
use Nowo\YopassBundle\ClientApi\Model\YopassClientPrincipal;
use Nowo\YopassBundle\ClientApi\YopassClientShareRows;
use Nowo\YopassBundle\Entity\SecureShare;
use Nowo\YopassBundle\Event\ShareAccessAction;
use Nowo\YopassBundle\Security\UserRef;
use Nowo\YopassBundle\Share\ShareAccessGuardInterface;
use Nowo\YopassBundle\Tests\Stub\TestUser;
use Nowo\YopassBundle\Tests\Support\DefaultShareOptions;
use Nowo\YopassBundle\Tests\Support\SecretCapturingLogger;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class YopassClientShareRowsTest extends TestCase
{
    public function testExtraKeysFollowTheRules(): void
    {
        $logger = new SecretCapturingLogger();
        $rows   = $this->rows($this->guard(true), $logger);

        self::assertTrue($rows->isValidExtraKey('project_uuid'));
        self::assertFalse($rows->isValidExtraKey('Project'));
        self::assertFalse($rows->isValidExtraKey('api_key'));
        self::assertFalse($rows->isValidExtraKey('state'));
        self::assertFalse($rows->isValidExtraKey('kind'));

        self::assertSame(['value' => 'p', 'label' => 'P', 'kind' => 'project', 'project_uuid' => 'u-1'], $rows->audience(new YopassClientAudience('p', 'P', 'project', ['project_uuid' => 'u-1', 'access_token' => 'leak', 'url' => 'x'])));
        self::assertCount(2, $logger->records);
        self::assertStringNotContainsString('leak', (string) json_encode($logger->records));

        $this->expectException(LogicException::class);
        $this->rows($this->guard(true), null, true)->audience(new YopassClientAudience('p', 'P', 'project', ['ticket' => 'x']));
    }

    public function testAHostGuardIsAskedByIdAndNothingIsGrantedWithoutIt(): void
    {
        $share = (new SecureShare('6f1c2b9e-3d4a-4f5b-8c6d-7e8f9a0b1c2d', new TestUser('ann')))->setCiphertext('x')->setExpiresAt(new DateTimeImmutable('+1 hour'))->setMaxReads(1);
        $call  = new YopassClientCall(new YopassClientPrincipal('ann', 'tok', true, true, 'desktop'), null);

        $row = $this->rows($this->guard(false))->one($call, $share, true, new DateTimeImmutable());
        self::assertSame(['extend' => false, 'revoke' => false, 'delete' => false], $row['actions']);
        self::assertNull($row['shared_with']);
        self::assertSame('/share/' . $share->getId(), $row['public_path']);

        $granted = $this->rows($this->guard(true))->one($call, $share, true, new DateTimeImmutable());
        self::assertSame(['extend' => ['expiry_options' => ['24h', '7d'], 'max_reads_options' => [3, 10]], 'revoke' => true, 'delete' => true], $granted['actions']);
        self::assertNull(YopassClientShareRows::date(null));
        self::assertSame([], $this->rows($this->guard(true))->rows($call, [], true, new DateTimeImmutable()));
    }

    public function testThePublicLinkRules(): void
    {
        $id = '6f1c2b9e-3d4a-4f5b-8c6d-7e8f9a0b1c2d';
        YopassClientShareRows::assertLink('/share/' . $id, 'https://yopass.example/share/' . $id, $id);
        YopassClientShareRows::assertLink('/en/s/' . $id, 'http://[::1]:8080/en/s/' . $id, $id);
        $this->addToAssertionCount(2);

        foreach ([
            ['/share/' . $id . '?x=1', 'https://yopass.example/share/' . $id . '?x=1'],
            ['/share/' . $id . '#k', 'https://yopass.example/share/' . $id . '#k'],
            ['/sh%20are/' . $id, 'https://yopass.example/sh%20are/' . $id],
            ['/share/../' . $id, 'https://yopass.example/share/../' . $id],
            ['/share/./' . $id, 'https://yopass.example/share/./' . $id],
            ['/share/' . $id . '/view', 'https://yopass.example/share/' . $id . '/view'],
            ['/share/' . $id, 'https://user@yopass.example/share/' . $id],
            ['/share/' . $id, 'https://yopass.example/other/share/' . $id],
            ['/share/' . $id, 'ftp://yopass.example/share/' . $id],
        ] as [$path, $url]) {
            try {
                YopassClientShareRows::assertLink($path, $url, $id);
                self::fail('refused: ' . $path . ' ' . $url);
            } catch (LogicException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    private function guard(bool $grant): ShareAccessGuardInterface
    {
        return new class($grant) implements ShareAccessGuardInterface {
            public function __construct(private readonly bool $grant)
            {
            }

            public function canManageId(UserRef $user, string $shareId, ShareAccessAction $action): bool
            {
                return $this->grant;
            }
        };
    }

    private function rows(ShareAccessGuardInterface $guard, ?SecretCapturingLogger $logger = null, bool $strict = false): YopassClientShareRows
    {
        $urls = $this->createStub(UrlGeneratorInterface::class);
        $urls->method('generate')->willReturnCallback(static fn (string $name, array $parameters, int $type): string => ($type === UrlGeneratorInterface::ABSOLUTE_URL ? 'https://yopass.example' : '') . '/share/' . $parameters['id']);

        return new YopassClientShareRows($guard, $urls, DefaultShareOptions::get(), 'nowo_yopass_public_show', null, $logger, $strict);
    }
}
