<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\DependencyInjection\Compiler;

use LogicException;
use Nowo\YopassBundle\DependencyInjection\YopassExtension;
use ReflectionClass;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

use function is_array;
use function is_string;
use function sprintf;

/**
 * 2.5.0: fails the container build when a configured client API port (`client_api.principal_resolver`,
 * `context_policy`, `audience_policy`, `token_revoker`) names a missing service or one whose class does not implement
 * its interface, and when the API is on without the `cache.app` pool its budgets live in. A service built by a factory
 * is not checked.
 */
final class ClientApiPortsPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasParameter(YopassExtension::CLIENT_API_PORTS_PARAMETER)) {
            return;
        }
        $ports = $container->getParameter(YopassExtension::CLIENT_API_PORTS_PARAMETER);
        if (!is_array($ports)) {
            return; // @codeCoverageIgnore
        }

        if (!$container->has('cache.app')) {
            throw new LogicException('nowo_yopass.client_api needs the "cache.app" cache pool (FrameworkBundle cache): the client API budgets are kept there, shared across workers.');
        }

        foreach ($ports as $interface => [$key, $id]) {
            if (!$container->has($id)) {
                throw new LogicException(sprintf('The "nowo_yopass.client_api.%s" service "%s" does not exist.', $key, $id));
            }
            $definition = $container->findDefinition($id);
            if ($definition->getFactory() !== null) {
                continue;
            }
            $class      = $container->getParameterBag()->resolveValue($definition->getClass() ?? $id);
            $reflection = is_string($class) ? $container->getReflectionClass($class, false) : null;
            if (!$reflection instanceof ReflectionClass || !$reflection->implementsInterface($interface)) {
                throw new LogicException(sprintf('The "nowo_yopass.client_api.%s" service "%s" must implement "%s".', $key, $id, $interface));
            }
        }
    }
}
