<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Tests\Support\ClientApi;

use Closure;
use Nowo\YopassBundle\ClientApi\Contract\YopassClientAudiencePolicyInterface;
use Nowo\YopassBundle\ClientApi\Contract\YopassClientContextPolicyInterface;
use Nowo\YopassBundle\ClientApi\Model\YopassClientAudience;
use Nowo\YopassBundle\ClientApi\Model\YopassClientCall;
use Nowo\YopassBundle\ClientApi\Model\YopassClientContext;
use Nowo\YopassBundle\ClientApi\Model\YopassClientPrincipal;
use Nowo\YopassBundle\ClientApi\Model\YopassClientShareLabels;
use Nowo\YopassBundle\Event\ShareClientOrigin;
use Nowo\YopassBundle\Event\ShareCreatedEvent;
use Nowo\YopassBundle\Event\YopassEvents;
use Nowo\YopassBundle\Share\ShareView;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

use function ucfirst;

/**
 * Test tenants and audiences: Ann works in `acme` and `beta`, everybody else in `acme`. A share belongs to the
 * context and the audience it was created in (recorded from the share_created client origin; `acme` otherwise).
 */
final class TestContextAudiencePolicy implements YopassClientContextPolicyInterface, YopassClientAudiencePolicyInterface, EventSubscriberInterface
{
    /** @var array<string, string> share id => context */
    public array $contexts = [];

    /** @var array<string, string> share id => audience */
    public array $audiences = [];

    /** @var array<string, mixed> extra members of the `team` choice (a test may break one) */
    public array $teamExtra = ['members' => 3];

    public int $describeCalls = 0;

    /** Runs once inside the next includes() call (tests of the races between the checks and the write). */
    public ?Closure $onIncludes = null;

    /** Runs once inside the next choices() call (after the create's idempotency lookup, before its claim). */
    public ?Closure $onChoices = null;

    public static function getSubscribedEvents(): array
    {
        return [YopassEvents::SHARE_CREATED => 'onCreated'];
    }

    public function onCreated(ShareCreatedEvent $event): void
    {
        $origin = $event->getClientOrigin();
        if (!$origin instanceof ShareClientOrigin) {
            return;
        }
        $this->contexts[$event->getShareId()] = (string) $origin->contextKey;
        if ($origin->audience !== null) {
            $this->audiences[$event->getShareId()] = $origin->audience;
        }
    }

    public function contextsFor(YopassClientPrincipal $principal): array
    {
        return $principal->userId === 'ann'
            ? [new YopassClientContext('acme', 'Acme'), new YopassClientContext('beta', 'Beta')]
            : [new YopassClientContext('acme', 'Acme')];
    }

    public function allows(YopassClientPrincipal $principal, string $contextKey): bool
    {
        foreach ($this->contextsFor($principal) as $context) {
            if ($context->key === $contextKey) {
                return true;
            }
        }

        return false;
    }

    public function includes(YopassClientPrincipal $principal, string $contextKey, ShareView $share): bool
    {
        [$hook, $this->onIncludes] = [$this->onIncludes, null];
        $hook?->__invoke($share->id);

        return ($this->contexts[$share->id] ?? 'acme') === $contextKey;
    }

    public function choices(YopassClientCall $call): array
    {
        [$hook, $this->onChoices] = [$this->onChoices, null];
        $hook?->__invoke();

        return [
            new YopassClientAudience('only-me', 'Only me', 'person'),
            new YopassClientAudience('team', 'Team', 'group', $this->teamExtra),
        ];
    }

    public function defaultChoice(YopassClientCall $call): string
    {
        return 'only-me';
    }

    public function describe(YopassClientCall $call, array $shares): array
    {
        ++$this->describeCalls;
        $labels = [];
        foreach ($shares as $share) {
            $audience           = $this->audiences[$share->id] ?? null;
            $labels[$share->id] = new YopassClientShareLabels(
                $audience === 'team' ? new YopassClientAudience('team', 'Team', 'group', $this->teamExtra) : null,
                $share->creatorId,
                $share->creatorId === null ? null : ucfirst($share->creatorId),
            );
        }

        return $labels;
    }
}
