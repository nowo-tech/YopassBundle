<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Tests\Support;

use Nowo\YopassBundle\Settings\YopassConfig;
use Nowo\YopassBundle\Settings\YopassConfigProviderInterface;

/**
 * Host-style provider whose value changes while the container stays alive (REQ-RUNTIME-004 worker tests).
 */
final class MutableYopassConfigProvider implements YopassConfigProviderInterface
{
    public function __construct(
        public YopassConfig $config = new YopassConfig(),
    ) {
    }

    public function current(): YopassConfig
    {
        return $this->config;
    }
}
