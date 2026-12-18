<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Tests\Unit\DependencyInjection;

use LogicException;
use Nowo\YopassBundle\ClientApi\Contract\YopassClientPrincipalResolverInterface;
use Nowo\YopassBundle\ClientApi\Contract\YopassClientTokenRevokerInterface;
use Nowo\YopassBundle\ClientApi\Idempotency\DoctrineMongoClientIdempotencyStore;
use Nowo\YopassBundle\ClientApi\Idempotency\DoctrineOrmClientIdempotencyStore;
use Nowo\YopassBundle\ClientApi\Idempotency\YopassClientIdempotency;
use Nowo\YopassBundle\ClientApi\YopassClientApiController;
use Nowo\YopassBundle\ClientApi\YopassClientApiGuard;
use Nowo\YopassBundle\ClientApi\YopassClientApiRouteLoader;
use Nowo\YopassBundle\ClientApi\YopassClientRateLimits;
use Nowo\YopassBundle\ClientApi\YopassClientShareRows;
use Nowo\YopassBundle\Creator\DoctrineCreatorReferenceResolver;
use Nowo\YopassBundle\DependencyInjection\Compiler\ClientApiPortsPass;
use Nowo\YopassBundle\DependencyInjection\Configuration;
use Nowo\YopassBundle\DependencyInjection\YopassExtension;
use Nowo\YopassBundle\Doctrine\SecureShareMetadataListener;
use Nowo\YopassBundle\Doctrine\YopassEntityManager;
use Nowo\YopassBundle\Service\ShareCommands;
use Nowo\YopassBundle\Tests\Support\ClientApi\TestPrincipalResolver;
use PHPUnit\Framework\TestCase;
use stdClass;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;

/**
 * 2.5.0: the client API wiring (`client_api`), its configuration and the build-time checks of its ports.
 */
final class YopassExtensionClientApiTest extends TestCase
{
    public function testTheApiIsOffByDefaultWithTheStoreKeptForErasure(): void
    {
        $container = $this->load([]);

        self::assertFalse($container->getParameter(YopassExtension::CLIENT_API_ENABLED_PARAMETER));
        self::assertSame('/api/yopass/v1', $container->getParameter(YopassExtension::CLIENT_API_PATH_PARAMETER));
        self::assertSame([false, '/api/yopass/v1'], $container->getDefinition(YopassClientApiRouteLoader::class)->getArguments());
        self::assertFalse($container->hasDefinition(YopassClientApiGuard::class));
        self::assertFalse($container->hasDefinition(YopassClientApiController::class));
        self::assertTrue($container->hasDefinition(DoctrineOrmClientIdempotencyStore::class));
        self::assertSame(DoctrineOrmClientIdempotencyStore::class, (string) $container->getDefinition(ShareCommands::class)->getArgument('$idempotency'));
    }

    public function testTheApiOnRegistersItsServices(): void
    {
        $container = $this->load(['client_api' => [
            'principal_resolver' => 'app.resolver',
            'token_revoker'      => 'app.revoker',
            'prefix'             => '/internal',
            'limits'             => ['per_ip_per_minute' => 0],
        ], 'table_prefix' => 'app_']);

        self::assertTrue($container->getParameter(YopassExtension::CLIENT_API_ENABLED_PARAMETER));
        self::assertSame('/internal/yopass/v1', $container->getParameter(YopassExtension::CLIENT_API_PATH_PARAMETER));
        self::assertSame([
            YopassClientPrincipalResolverInterface::class => ['principal_resolver', 'app.resolver'],
            YopassClientTokenRevokerInterface::class      => ['token_revoker', 'app.revoker'],
        ], $container->getParameter(YopassExtension::CLIENT_API_PORTS_PARAMETER));
        $guard = $container->getDefinition(YopassClientApiGuard::class);
        self::assertSame('app.resolver', (string) $guard->getArgument('$resolver'));
        self::assertNull($guard->getArgument('$contexts'));
        self::assertSame('app.revoker', (string) $guard->getArgument('$revoker'));
        self::assertTrue($container->getDefinition(YopassClientApiController::class)->isPublic());
        self::assertTrue($container->getDefinition(YopassClientIdempotency::class)->getArgument(3), 'the ORM claim commits with the insert');
        $limits = $container->getDefinition(YopassClientRateLimits::class);
        self::assertNull($limits->getArgument('$perIp'));
        self::assertInstanceOf(Definition::class, $limits->getArgument('$perToken'));
        self::assertSame('app_client_idempotency', $container->getDefinition(SecureShareMetadataListener::class)->getArgument('$idempotencyTableName'));
        self::assertFalse($container->getDefinition(YopassClientShareRows::class)->getArgument('$strictExtraKeys'), 'No environment: lenient.');
    }

    /**
     * ZMT-I1 (FR-YC-016): a broken audience `extra` key throws in the test environment only, not in dev.
     */
    public function testBrokenExtraKeysThrowInTheTestEnvironmentOnly(): void
    {
        foreach (['test' => true, 'dev' => false, 'prod' => false] as $environment => $strict) {
            $container = new ContainerBuilder();
            $container->setParameter('kernel.debug', true);
            $container->setParameter('kernel.environment', $environment);
            (new YopassExtension())->load([['user_class' => 'App\\Entity\\User', 'client_api' => ['principal_resolver' => 'app.resolver']]], $container);

            self::assertSame($strict, $container->getDefinition(YopassClientShareRows::class)->getArgument('$strictExtraKeys'), $environment);
        }
    }

    public function testTheMongoDriverKeepsTheRecordsInACollection(): void
    {
        $container = $this->load(['database' => ['driver' => 'doctrine_mongodb', 'platform' => 'mongodb'], 'client_api' => ['principal_resolver' => 'app.resolver']]);

        self::assertSame('yopass_client_idempotency', $container->getDefinition(DoctrineMongoClientIdempotencyStore::class)->getArgument(1));
        self::assertFalse($container->getDefinition(YopassClientIdempotency::class)->getArgument(3), 'pending claims are completed after the insert');
    }

    public function testTheCustomDriverOnANonRelationalPlatformHasNoStore(): void
    {
        $custom    = ['database' => ['driver' => 'custom', 'platform' => 'mongodb', 'repository' => 'app.repository']];
        $container = $this->load($custom);
        self::assertFalse($container->hasDefinition(DoctrineOrmClientIdempotencyStore::class));
        self::assertNull($container->getDefinition(DoctrineCreatorReferenceResolver::class)->getArguments()['$idReferenceManager'] ?? null);

        // On a relational platform a bare creator id becomes a reference on the bundle's own entity manager.
        $relational = $this->load(['database' => ['driver' => 'custom', 'platform' => 'mysql', 'repository' => 'app.repository']]);
        self::assertSame(YopassEntityManager::class, (string) $relational->getDefinition(DoctrineCreatorReferenceResolver::class)->getArgument('$idReferenceManager'));

        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('database.driver "custom" with platform "mongodb" has none');
        $this->load($custom + ['client_api' => ['principal_resolver' => 'app.resolver']]);
    }

    public function testThePublicShowPathMustEndWithTheIdWhileTheApiIsOn(): void
    {
        $this->load(['web_ui' => ['path_prefix' => '/{_locale}'], 'routes' => ['public_show' => ['path' => '/s/{id}']], 'client_api' => ['principal_resolver' => 'app.resolver']]);
        $this->load(['routes' => ['public_show' => ['path' => '/s/{id}/view']]]);
        $this->addToAssertionCount(2);

        foreach (['/s/{id}/view', '/s/{id}?x=1', '/{tenant}/s/{id}', '/s%20/{id}'] as $path) {
            try {
                $this->load(['routes' => ['public_show' => ['path' => $path]], 'client_api' => ['principal_resolver' => 'app.resolver']]);
                self::fail('refused: ' . $path);
            } catch (InvalidConfigurationException $refused) {
                self::assertStringContainsString('routes.public_show.path', $refused->getMessage());
            }
        }
    }

    public function testTheApiNeedsTheRateLimiter(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('symfony/rate-limiter');

        $this->load(['client_api' => ['principal_resolver' => 'app.resolver']], new YopassExtension(rateLimiterInterface: 'Missing\\RateLimiterInterface'));
    }

    public function testConfigurationDefaultsAndValidation(): void
    {
        $config = (new Processor())->processConfiguration(new Configuration(), [['user_class' => 'App\\Entity\\User']]);
        self::assertSame(8, $config['sharing']['min_password_length']);
        self::assertSame([
            'principal_resolver' => null,
            'context_policy'     => null,
            'audience_policy'    => null,
            'token_revoker'      => null,
            'prefix'             => '/api',
            'context_header'     => 'X-Yopass-Context',
            'module_name'        => 'yopass',
            'idempotency_ttl'    => '24 hours',
            'limits'             => ['per_ip_per_minute' => 300, 'per_token_per_minute' => 60, 'writes_per_token_per_minute' => 30, 'creates_per_person_per_minute' => 10, 'logout_per_token_per_minute' => 10],
        ], $config['client_api']);

        foreach ([['prefix' => 'api'], ['context_header' => 'X Context'], ['module_name' => 'Yopass'], ['idempotency_ttl' => '10 minutes']] as $broken) {
            try {
                (new Processor())->processConfiguration(new Configuration(), [['user_class' => 'App\\Entity\\User', 'client_api' => $broken]]);
                self::fail('refused: ' . json_encode($broken));
            } catch (InvalidConfigurationException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testThePortsPassChecksTheConfiguredServices(): void
    {
        $pass      = new ClientApiPortsPass();
        $container = new ContainerBuilder();
        $pass->process($container);
        $this->addToAssertionCount(1);

        $container->setParameter(YopassExtension::CLIENT_API_PORTS_PARAMETER, [YopassClientPrincipalResolverInterface::class => ['principal_resolver', 'app.resolver']]);
        $this->assertProcessFails($pass, $container, '"cache.app"');

        $container->setDefinition('cache.app', new Definition(stdClass::class));
        $this->assertProcessFails($pass, $container, 'does not exist');

        $container->setDefinition('app.resolver', new Definition(stdClass::class));
        $this->assertProcessFails($pass, $container, 'must implement');

        $container->setDefinition('app.resolver', (new Definition(stdClass::class))->setFactory([new Reference('factory'), 'build']));
        $pass->process($container);

        $container->setDefinition('app.resolver', new Definition(TestPrincipalResolver::class));
        $pass->process($container);
        $this->addToAssertionCount(2);
    }

    private function assertProcessFails(ClientApiPortsPass $pass, ContainerBuilder $container, string $message): void
    {
        try {
            $pass->process($container);
            self::fail('expected a failure: ' . $message);
        } catch (LogicException $failure) {
            self::assertStringContainsString($message, $failure->getMessage());
        }
    }

    /**
     * @param array<string, mixed> $config
     */
    private function load(array $config, ?YopassExtension $extension = null): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.debug', false);
        ($extension ?? new YopassExtension())->load([['user_class' => 'App\\Entity\\User'] + $config], $container);

        return $container;
    }
}
