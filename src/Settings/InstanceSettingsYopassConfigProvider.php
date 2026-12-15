<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Settings;

use Nowo\InstanceSettingsBundle\Settings\InstanceSettingsInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * {@see YopassConfigProviderInterface} over the `yopass` Instance Settings section
 * ({@see YopassRuntimeSettingsSection}); a field left empty, or holding a value {@see YopassConfig} cannot use, means "no
 * override": the configuration applies. Selected with `runtime_settings.source: instance_settings`.
 *
 * Only the runtime keys of {@see YopassSettings::runtimeKeys()} are read: an env-only setting is never taken from the
 * database.
 *
 * Reads the store on every call and keeps nothing (Instance Settings memoizes per request and clears its memo when a
 * section is saved), so a saved value applies to the next call, in FPM and in worker mode. A store that cannot be read
 * never breaks a page: the configuration applies and a warning without any value is logged.
 */
final readonly class InstanceSettingsYopassConfigProvider implements YopassConfigProviderInterface
{
    /**
     * @param InstanceSettingsInterface $settings Instance Settings (the `yopass` section)
     * @param LoggerInterface|null $logger warnings without any stored value
     */
    public function __construct(
        private InstanceSettingsInterface $settings,
        private ?LoggerInterface $logger = null,
    ) {
    }

    /**
     * Stored values over the configuration.
     */
    public function current(): YopassConfig
    {
        try {
            return new YopassConfig($this->settings->getInt(YopassSettings::SECTION . '.' . YopassSettings::LIST_PAGE_SIZE));
        } catch (Throwable $e) {
            // The exception class only: a store error message is not needed and could quote a value.
            $this->logger?->warning('Yopass settings could not be read from the instance settings ({exception_class}); using the configuration.', ['exception_class' => $e::class]);

            return new YopassConfig();
        }
    }
}
