<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Tests\Integration\ClientApi;

use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
use Doctrine\DBAL\Logging\Middleware;
use Nowo\FormKitBundle\NowoFormKitBundle;
use Nowo\UiKitBundle\NowoUiKitBundle;
use Nowo\YopassBundle\Tests\Stub\TestUser;
use Nowo\YopassBundle\Tests\Support\ClientApi\QueryCounter;
use Nowo\YopassBundle\Tests\Support\ClientApi\TestContextAudiencePolicy;
use Nowo\YopassBundle\Tests\Support\ClientApi\TestPrincipalResolver;
use Nowo\YopassBundle\Tests\Support\SecretCapturingLogger;
use Nowo\YopassBundle\YopassBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\SecurityBundle\SecurityBundle;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Twig\Extra\TwigExtraBundle\TwigExtraBundle;

use function array_replace_recursive;
use function md5;
use function serialize;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;
use function sys_get_temp_dir;

use const PHP_VERSION_ID;

/**
 * Host kernel of the 2.5.0 client API tests: Doctrine ORM (SQLite, or a database server), the creator stored by id,
 * the test token resolver / revoker and the test context and audience policies. `$yopass` is merged over the base
 * configuration; `client_api: false` leaves the API off.
 */
final class ClientApiTestKernel extends Kernel
{
    use MicroKernelTrait;

    /**
     * @param array<string, mixed> $yopass extra `nowo_yopass` configuration (merged recursively)
     * @param bool $ports false: no context and audience policies, no revoker
     */
    public function __construct(private readonly array $yopass = [], private readonly bool $ports = true, private readonly ?string $databaseUrl = null, private readonly bool $apiOn = true)
    {
        parent::__construct('test', false);
    }

    public static function baseDir(): string
    {
        return sys_get_temp_dir() . '/nowo-yopass-client-api';
    }

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new TwigBundle();
        yield new TwigExtraBundle();
        yield new SecurityBundle();
        yield new DoctrineBundle();
        yield new NowoUiKitBundle();
        yield new NowoFormKitBundle();
        yield new YopassBundle();
    }

    public function getProjectDir(): string
    {
        return self::baseDir();
    }

    public function getCacheDir(): string
    {
        return self::baseDir() . '/' . md5(serialize([$this->yopass, $this->ports, $this->databaseUrl, $this->apiOn])) . '/cache';
    }

    public function getLogDir(): string
    {
        return self::baseDir() . '/log';
    }

    private function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', [
            'secret'               => 'client-api-test-secret',
            'test'                 => true,
            'http_method_override' => false,
            'router'               => ['utf8' => true],
            'csrf_protection'      => true,
            'form'                 => ['csrf_protection' => true],
            'session'              => ['storage_factory_id' => 'session.storage.factory.mock_file'],
            'trusted_hosts'        => ['^localhost$', '^yopass\.example$'],
        ]);
        $container->extension('security', [
            'providers' => ['users' => ['memory' => null]],
            'firewalls' => ['main' => ['stateless' => true, 'provider' => 'users']],
        ]);
        $orm = [];
        if (PHP_VERSION_ID >= 80400) {
            $orm['enable_native_lazy_objects'] = true;
        }
        $container->extension('doctrine', [
            'dbal' => ['url' => $this->databaseUrl ?? 'sqlite:///%kernel.cache_dir%/client-api.sqlite'],
            'orm'  => $orm,
        ]);
        $services = $container->services();
        $services->set('logger', SecretCapturingLogger::class)->public();
        $services->set(TestPrincipalResolver::class)->public();
        $services->set(QueryCounter::class)->public();
        $services->set('yopass_test.query_counter_middleware', Middleware::class)->args([service(QueryCounter::class)])->tag('doctrine.middleware');
        $services->set(TestContextAudiencePolicy::class)->public()->tag('kernel.event_subscriber');

        // Generous budgets: the tests that spend one set their own numbers.
        $api = $this->apiOn ? ['principal_resolver' => TestPrincipalResolver::class, 'limits' => [
            'per_ip_per_minute'             => 10000,
            'per_token_per_minute'          => 10000,
            'writes_per_token_per_minute'   => 10000,
            'creates_per_person_per_minute' => 10000,
            'logout_per_token_per_minute'   => 0,
        ]] : [];
        if ($this->apiOn && $this->ports) {
            $api += [
                'context_policy'  => TestContextAudiencePolicy::class,
                'audience_policy' => TestContextAudiencePolicy::class,
                'token_revoker'   => TestPrincipalResolver::class,
            ];
        }
        $container->extension('nowo_yopass', array_replace_recursive([
            'user_class'   => TestUser::class,
            'user_mapping' => 'id',
            'database'     => ['platform' => 'sqlite'],
            'security'     => [
                'access_roles' => ['ROLE_YOPASS'],
                'roles'        => ['admin' => [], 'create' => ['ROLE_YOPASS_CREATE'], 'list' => ['ROLE_YOPASS'], 'revoke' => ['ROLE_YOPASS_REVOKE']],
            ],
            'client_api' => $api,
        ], $this->yopass));
    }

    private function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->import('.', 'nowo_yopass');
        $routes->import('.', 'nowo_yopass_client_api');
    }
}
