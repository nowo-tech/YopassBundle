<?php

declare(strict_types=1);

namespace Nowo\YopassBundle;

use Nowo\YopassBundle\DependencyInjection\Compiler\AccessCheckerAliasPass;
use Nowo\YopassBundle\DependencyInjection\Compiler\AccessLogMappingPass;
use Nowo\YopassBundle\DependencyInjection\Compiler\ClientApiPortsPass;
use Nowo\YopassBundle\DependencyInjection\Compiler\CsrfProtectionPass;
use Nowo\YopassBundle\DependencyInjection\Compiler\FileHandlerPass;
use Nowo\YopassBundle\DependencyInjection\Compiler\ManageWebUiSecurityPass;
use Nowo\YopassBundle\DependencyInjection\Compiler\PrivateEntityManagerPass;
use Nowo\YopassBundle\DependencyInjection\Compiler\PublicRateLimitCachePass;
use Nowo\YopassBundle\DependencyInjection\Compiler\ShareFileHandlerPass;
use Nowo\YopassBundle\DependencyInjection\Compiler\TwigPathsPass;
use Nowo\YopassBundle\DependencyInjection\Compiler\YopassCommitTrackingPass;
use Nowo\YopassBundle\DependencyInjection\YopassExtension;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\HttpKernel\Bundle\Bundle;

/**
 * Yopass-style E2E encrypted secret sharing for Symfony applications.
 */
final class YopassBundle extends Bundle
{
    public const TRANSLATION_DOMAIN = 'NowoYopassBundle';

    /**
     * Registers the bundle compiler passes.
     */
    public function build(ContainerBuilder $container): void
    {
        $container->addCompilerPass(new FileHandlerPass());
        $container->addCompilerPass(new TwigPathsPass());
        $container->addCompilerPass(new ShareFileHandlerPass());
        $container->addCompilerPass(new ManageWebUiSecurityPass());
        $container->addCompilerPass(new CsrfProtectionPass());
        $container->addCompilerPass(new PublicRateLimitCachePass());
        $container->addCompilerPass(new AccessLogMappingPass());
        $container->addCompilerPass(new AccessCheckerAliasPass());
        $container->addCompilerPass(new ClientApiPortsPass());
        // 1.20.0: the private entity manager's rollback middleware only on its own connection, before DoctrineBundle's
        // middleware pass.
        $container->addCompilerPass(new PrivateEntityManagerPass(), PassConfig::TYPE_BEFORE_OPTIMIZATION, 10);
        // 1.21.0 (REQ-RUNTIME-003): scope the commit-tracking middleware before DoctrineBundle's MiddlewaresPass (priority 0).
        $container->addCompilerPass(new YopassCommitTrackingPass(), PassConfig::TYPE_BEFORE_OPTIMIZATION, 5);
    }

    /**
     * Returns the bundle DI extension (alias "nowo_yopass").
     */
    public function getContainerExtension(): ExtensionInterface
    {
        if (!$this->extension instanceof ExtensionInterface) {
            // @igor-ignore - Boot-time Symfony Bundle extension cache (not request state).
            $this->extension = new YopassExtension();
        }

        return $this->extension;
    }
}
