<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Settings;

use function is_int;
use function max;
use function min;

/**
 * Effective runtime settings of the bundle (REQ-RUNTIME-004). Immutable; validates every value it gets, so a provider
 * is never trusted.
 *
 * - `listPageSize`: an override of `shares.list_page_size`, clamped to {@see self::MIN_LIST_PAGE_SIZE}..{@see self::MAX_LIST_PAGE_SIZE}. Null
 *   (also for a value that is not an integer) means "no override": the configured value applies. A stored value is
 *   never 0, so it can never switch the limit off.
 */
final readonly class YopassConfig
{
    public const MIN_LIST_PAGE_SIZE = 1;

    public const MAX_LIST_PAGE_SIZE = 500;

    /** Replaces `shares.list_page_size`; null = no override. */
    public ?int $listPageSize;

    /**
     * @param mixed $listPageSize `list_page_size`
     */
    public function __construct(mixed $listPageSize = null)
    {
        $this->listPageSize = is_int($listPageSize)
            ? max(self::MIN_LIST_PAGE_SIZE, min(self::MAX_LIST_PAGE_SIZE, $listPageSize))
            : null;
    }
}
