<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Tests\Unit\ClientApi;

use DateTimeImmutable;
use InvalidArgumentException;
use Nowo\YopassBundle\ClientApi\Contract\YopassModuleForbiddenException;
use Nowo\YopassBundle\ClientApi\Idempotency\YopassIdempotencyKeyTakenException;
use Nowo\YopassBundle\ClientApi\Model\YopassClientAudience;
use Nowo\YopassBundle\ClientApi\Model\YopassClientCall;
use Nowo\YopassBundle\ClientApi\Model\YopassClientContext;
use Nowo\YopassBundle\ClientApi\Model\YopassClientPrincipal;
use Nowo\YopassBundle\ClientApi\Model\YopassClientRequest;
use Nowo\YopassBundle\ClientApi\Model\YopassClientShareLabels;
use Nowo\YopassBundle\ClientApi\YopassClientApiException;
use Nowo\YopassBundle\ClientApi\YopassClientCallAccessor;
use Nowo\YopassBundle\Entity\ClientIdempotencyRecord;
use Nowo\YopassBundle\Event\ShareClientOrigin;
use Nowo\YopassBundle\Event\YopassClientApiDeniedEvent;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

use function str_repeat;

final class ClientApiValuesTest extends TestCase
{
    public function testAPrincipalBuildsTheUserReferenceAndTheCreatorId(): void
    {
        $principal = new YopassClientPrincipal('user-1', 'tok-1', true, false, 'desktop', 'acme', 'ann@example.test', ['a' => 'ROLE_USER']);

        self::assertSame(['ROLE_USER'], $principal->roles);
        self::assertSame('user-1', $principal->userRef()->id);
        self::assertSame('ann@example.test', $principal->userRef()->identifier);
        self::assertTrue($principal->userRef()->hasRole('ROLE_USER'));
        self::assertSame('user-1', $principal->creatorId()->getId());
        self::assertSame('acme', $principal->contextKey);
    }

    /**
     * @return iterable<string, array{string, string, string, ?string}>
     */
    public static function brokenPrincipals(): iterable
    {
        yield 'user id' => ['', 'tok', 'desktop', null];
        yield 'token id' => ['u', '-tok', 'desktop', null];
        yield 'long token' => ['u', str_repeat('t', 129), 'desktop', null];
        yield 'channel' => ['u', 'tok', 'Desktop', null];
        yield 'context key' => ['u', 'tok', 'desktop', 'a b'];
    }

    #[DataProvider('brokenPrincipals')]
    public function testAPrincipalRefusesBrokenValues(string $userId, string $tokenId, string $channel, ?string $context): void
    {
        $this->expectException(InvalidArgumentException::class);

        new YopassClientPrincipal($userId, $tokenId, true, true, $channel, $context);
    }

    public function testACallKeepsItsPrincipalWithAnAudienceFilter(): void
    {
        $call     = new YopassClientCall(new YopassClientPrincipal('u', 'tok', true, true, 'desktop'), 'acme');
        $filtered = $call->withAudienceFilter('team');

        self::assertNull($call->audienceFilter);
        self::assertSame('team', $filtered->audienceFilter);
        self::assertSame($call->principal, $filtered->principal);
        self::assertSame('acme', $filtered->contextKey);
    }

    public function testAContextRefusesABrokenKey(): void
    {
        self::assertSame('Acme', (new YopassClientContext('acme', 'Acme'))->label);

        $this->expectException(InvalidArgumentException::class);
        new YopassClientContext('', 'Nobody');
    }

    public function testAnAudienceNeedsAValue(): void
    {
        $audience = new YopassClientAudience('team', 'Team', 'group', ['size' => 3]);
        self::assertSame(['size' => 3], $audience->extra);

        $this->expectException(InvalidArgumentException::class);
        new YopassClientAudience('', 'Nobody', 'group');
    }

    public function testPlainValues(): void
    {
        $request = new YopassClientRequest('GET', '/api/yopass/v1/options', '192.0.2.1', 'acme');
        self::assertSame('acme', $request->contextHeader);

        $labels = new YopassClientShareLabels(null, 'creator-1', 'Ann');
        self::assertSame('Ann', $labels->creatorName);

        $origin = new ShareClientOrigin('desktop', 'tok', 'acme', 'team');
        self::assertSame('team', $origin->audience);

        $denied = new YopassClientApiDeniedEvent('rate_limited', 'tok', 'u', '192.0.2.0/24', 'nowo_yopass_api_v1_options');
        self::assertSame(['rate_limited', 'tok', 'u', '192.0.2.0/24', 'nowo_yopass_api_v1_options'], [$denied->getReason(), $denied->getTokenId(), $denied->getUserId(), $denied->getIpPrefix(), $denied->getRoute()]);

        $refusal = new YopassClientApiException(422, 'forbidden_field', ['X' => 'y'], ['field' => 'key']);
        self::assertSame([422, 'forbidden_field', ['X' => 'y'], ['field' => 'key'], 'forbidden_field'], [$refusal->status, $refusal->error, $refusal->headers, $refusal->extra, $refusal->getMessage()]);

        $principal = new YopassClientPrincipal('u', 'tok', true, true, 'desktop');
        self::assertSame($principal, (new YopassModuleForbiddenException($principal))->principal);
        self::assertNull((new YopassModuleForbiddenException())->principal);

        $previous = new RuntimeException('duplicate');
        self::assertSame($previous, (new YopassIdempotencyKeyTakenException($previous))->getPrevious());

        $createdAt = new DateTimeImmutable('2026-12-18 10:00:00');
        $record    = new ClientIdempotencyRecord('tok', 'key-0123456789abcdef', 'u', str_repeat('a', 64), 'create', 'share-1', 201, $createdAt);
        self::assertSame(['tok', 'key-0123456789abcdef', 'u', str_repeat('a', 64), 'create', 'share-1', 201, $createdAt], [$record->getTokenId(), $record->getIdempotencyKey(), $record->getUserId(), $record->getBodyHash(), $record->getRoute(), $record->getShareId(), $record->getStatus(), $record->getCreatedAt()]);
    }

    public function testTheAccessorReadsTheCallOfTheMainRequest(): void
    {
        $stack    = new RequestStack();
        $accessor = new YopassClientCallAccessor($stack);
        self::assertNull($accessor->current());

        $request = Request::create('/api/yopass/v1/options');
        $stack->push($request);
        self::assertNull($accessor->current());

        $call = new YopassClientCall(new YopassClientPrincipal('u', 'tok', true, true, 'desktop'), null);
        $request->attributes->set(YopassClientCall::ATTRIBUTE, $call);
        $stack->push(Request::create('/sub'));
        self::assertSame($call, $accessor->current());
    }
}
