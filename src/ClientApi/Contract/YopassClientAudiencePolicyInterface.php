<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\ClientApi\Contract;

use Nowo\YopassBundle\ClientApi\Model\YopassClientAudience;
use Nowo\YopassBundle\ClientApi\Model\YopassClientCall;
use Nowo\YopassBundle\ClientApi\Model\YopassClientShareLabels;
use Nowo\YopassBundle\Share\ShareView;

/**
 * Optional host port (2.5.0, FR-YC-016, Q-YC-3): the web form's "shared with" choices in a context, and the host labels
 * of share rows. The bundle stores no audience: a create's chosen value reaches the host on `share_created` (the event's
 * client origin), where the host persists it as it does for the web form.
 */
interface YopassClientAudiencePolicyInterface
{
    /**
     * The choices in this call's context, in display order.
     *
     * @return list<YopassClientAudience>
     */
    public function choices(YopassClientCall $call): array;

    /**
     * The value of the default choice (one of {@see self::choices()}), or null.
     */
    public function defaultChoice(YopassClientCall $call): ?string;

    /**
     * The labels of one page of shares, in one batched call, keyed by share id (missing ids: no labels).
     *
     * @param list<ShareView> $shares
     *
     * @return array<string, YopassClientShareLabels>
     */
    public function describe(YopassClientCall $call, array $shares): array;
}
