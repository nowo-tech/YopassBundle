<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Tests\Unit\Controller;

use DateTimeImmutable;
use Nowo\YopassBundle\Controller\PublicShareController;
use Nowo\YopassBundle\Entity\SecureShare;
use Nowo\YopassBundle\Repository\ShareAccessLogRepositoryInterface;
use Nowo\YopassBundle\Repository\ShareRepositoryInterface;
use Nowo\YopassBundle\Security\PublicEndpointRateLimiter;
use Nowo\YopassBundle\Service\ShareAccessLogger;
use Nowo\YopassBundle\Service\ShareRetriever;
use Nowo\YopassBundle\Tests\Stub\TestUser;
use Nowo\YopassBundle\Tests\Support\ControllerContainerBuilder;
use Nowo\YopassBundle\Ui\YopassPageFactory;
use Nowo\YopassBundle\Ui\YopassPages;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class PublicShareControllerTest extends TestCase
{
    /** @var array<string, array{path: string, name: string}> */
    private array $routes;

    protected function setUp(): void
    {
        $this->routes = [
            'manage'         => ['path' => '/tools/yopass', 'name' => 'nowo_yopass_index'],
            'create'         => ['path' => '/tools/yopass/create', 'name' => 'nowo_yopass_create'],
            'revoke'         => ['path' => '/tools/yopass/{id}/revoke', 'name' => 'nowo_yopass_revoke'],
            'public_show'    => ['path' => '/share/{id}', 'name' => 'nowo_yopass_public_share'],
            'public_consume' => ['path' => '/share/{id}/consume', 'name' => 'nowo_yopass_public_consume'],
        ];
    }

    public function testShowRendersPublicTemplateWithModeFromJson(): void
    {
        $share = new SecureShare('00000000-0000-4000-8000-000000000001', new TestUser());
        $share
            ->setCiphertext('{"mode":"password","box":"abc"}')
            ->setExpiresAt(new DateTimeImmutable('+1 hour'))
            ->setMaxReads(1);

        $controller = $this->controllerWithShare($share);
        ControllerContainerBuilder::bind($controller);

        $response = $controller->show($share->getId(), Request::create('/share/' . $share->getId()));

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        self::assertStringContainsString('@NowoYopassBundle/public/reveal.html.twig', (string) $response->getContent());
    }

    public function testShowResponseIsNotCacheableAndSendsNoReferrer(): void
    {
        $share = new SecureShare('00000000-0000-4000-8000-000000000009', new TestUser());
        $share
            ->setCiphertext('{"mode":"key","box":"abc"}')
            ->setExpiresAt(new DateTimeImmutable('+1 hour'))
            ->setMaxReads(1);

        $controller = $this->controllerWithShare($share);
        ControllerContainerBuilder::bind($controller);

        $response = $controller->show($share->getId(), Request::create('/share/' . $share->getId()));

        self::assertSame('no-referrer', $response->headers->get('Referrer-Policy'));
        self::assertTrue($response->headers->hasCacheControlDirective('no-store'));
        self::assertTrue($response->headers->hasCacheControlDirective('private'));
        self::assertFalse($response->headers->hasCacheControlDirective('public'));
    }

    public function testShowUsesKeyModeForLegacyCiphertext(): void
    {
        $share = new SecureShare('00000000-0000-4000-8000-000000000002', new TestUser());
        $share
            ->setCiphertext('legacy-not-json')
            ->setExpiresAt(new DateTimeImmutable('+1 hour'))
            ->setMaxReads(1);

        $controller = $this->controllerWithShare($share);
        ControllerContainerBuilder::bind($controller);

        self::assertSame(
            Response::HTTP_OK,
            $controller->show($share->getId(), Request::create('/share/' . $share->getId()))->getStatusCode(),
        );
    }

    public function testShowThrowsNotFoundWhenMissing(): void
    {
        $shareRepository = $this->createMock(ShareRepositoryInterface::class);
        $shareRepository->method('find')->willReturn(null);

        $controller = new PublicShareController(
            $shareRepository,
            new ShareRetriever($shareRepository),
            $this->accessLogger(),
            $this->rateLimiter(),
            new YopassPageFactory(new YopassPages()),
            $this->routes,
        );
        ControllerContainerBuilder::bind($controller);

        $this->expectException(NotFoundHttpException::class);
        $controller->show('missing', Request::create('/share/missing'));
    }

    public function testConsumeReturnsOkOrGone(): void
    {
        $share = new SecureShare('00000000-0000-4000-8000-000000000003', new TestUser());
        $share
            ->setCiphertext('{"v":1,"mode":"key","box":"AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA"}')
            ->setExpiresAt(new DateTimeImmutable('+1 hour'))
            ->setMaxReads(1);

        $shareRepository = $this->createMock(ShareRepositoryInterface::class);
        $damaged         = (new SecureShare('00000000-0000-4000-8000-000000000004', new TestUser()))
            ->setCiphertext('{"v":1,"mode":"key","box":"abc"}')
            ->setExpiresAt(new DateTimeImmutable('+1 hour'))
            ->setMaxReads(1);
        $shareRepository->method('consumeReadIfAvailable')->willReturnOnConsecutiveCalls($share, null);
        $shareRepository->method('find')->willReturnCallback(static fn (string $id): ?SecureShare => [$share->getId() => $share, $damaged->getId() => $damaged][$id] ?? null);

        $controller = new PublicShareController(
            $shareRepository,
            new ShareRetriever($shareRepository),
            $this->accessLogger(),
            $this->rateLimiter(),
            new YopassPageFactory(new YopassPages()),
            $this->routes,
        );

        $request = Request::create('/share/' . $share->getId() . '/consume', 'POST');

        $ok   = $controller->consume($share->getId(), $request);
        $gone = $controller->consume('missing', Request::create('/share/missing/consume', 'POST'));

        // FR-YC-096: a stored ciphertext that can never be revealed is refused without spending a read.
        $refused = $controller->consume($damaged->getId(), Request::create('/share/' . $damaged->getId() . '/consume', 'POST'));

        self::assertSame(Response::HTTP_OK, $ok->getStatusCode());
        self::assertSame(Response::HTTP_GONE, $gone->getStatusCode());
        self::assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $refused->getStatusCode());
        self::assertSame(['status' => 'damaged'], json_decode((string) $refused->getContent(), true));
        self::assertSame(1, $damaged->getReadsLeft());
    }

    private function controllerWithShare(SecureShare $share): PublicShareController
    {
        $shareRepository = $this->createMock(ShareRepositoryInterface::class);
        $shareRepository->method('find')->willReturn($share);

        return new PublicShareController(
            $shareRepository,
            new ShareRetriever($shareRepository),
            $this->accessLogger(),
            $this->rateLimiter(),
            new YopassPageFactory(new YopassPages()),
            $this->routes,
        );
    }

    private function rateLimiter(): PublicEndpointRateLimiter
    {
        return new PublicEndpointRateLimiter(null, 0, 0);
    }

    private function accessLogger(): ShareAccessLogger
    {
        $repository = $this->createMock(ShareAccessLogRepositoryInterface::class);

        return new ShareAccessLogger($repository, false);
    }
}
