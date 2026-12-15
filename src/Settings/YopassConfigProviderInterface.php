<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Settings;

/**
 * Source of the runtime settings of the bundle (REQ-RUNTIME-004): `list_page_size`. The full list, env-only settings
 * included, is {@see YopassSettings::SETTINGS}.
 *
 * Consumers ask the port on every use, never once when the container is built, so a value changed in the database
 * applies to the next request without a cache clear or a worker restart. The returned {@see YopassConfig} validates
 * every value itself: an implementation is never trusted.
 *
 * Default implementations: {@see ConfiguredYopassConfigProvider} (no override: the configuration, the previous
 * behaviour) and, when the host sets `runtime_settings.source: instance_settings`,
 * {@see InstanceSettingsYopassConfigProvider} (the `yopass` Instance Settings section). A host serves the settings from
 * its own store by aliasing this interface to its service. An implementation must be worker-safe: do not memoize
 * across requests, or reset the memo with `kernel.reset`.
 */
interface YopassConfigProviderInterface
{
    /**
     * Effective settings for a call happening now.
     */
    public function current(): YopassConfig;
}
