<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\ClientApi;

use DateTimeImmutable;
use Nowo\YopassBundle\ClientApi\Contract\YopassClientAudiencePolicyInterface;
use Nowo\YopassBundle\ClientApi\Contract\YopassClientContextPolicyInterface;
use Nowo\YopassBundle\ClientApi\Idempotency\YopassClientIdempotency;
use Nowo\YopassBundle\ClientApi\Idempotency\YopassIdempotencyKeyTakenException;
use Nowo\YopassBundle\ClientApi\Model\YopassClientCall;
use Nowo\YopassBundle\Dto\ShareCreateData;
use Nowo\YopassBundle\Entity\ClientIdempotencyRecord;
use Nowo\YopassBundle\Entity\SecureShare;
use Nowo\YopassBundle\Envelope\ShareEnvelopeV1;
use Nowo\YopassBundle\Event\ShareAccessAction;
use Nowo\YopassBundle\Event\ShareClientOrigin;
use Nowo\YopassBundle\Exception\ShareExtendException;
use Nowo\YopassBundle\Repository\ShareRepositoryInterface;
use Nowo\YopassBundle\Security\UserRefSecurityUser;
use Nowo\YopassBundle\Security\YopassAccessPolicyInterface;
use Nowo\YopassBundle\Service\ShareCommands;
use Nowo\YopassBundle\Service\ShareLister;
use Nowo\YopassBundle\Settings\YopassConfigProviderInterface;
use Nowo\YopassBundle\Share\ShareAccessGuardInterface;
use Nowo\YopassBundle\Share\ShareCommandException;
use Nowo\YopassBundle\Share\ShareView;
use Nowo\YopassBundle\Support\RelativeInterval;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Clock\Clock;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Translation\TranslatorInterface;
use Throwable;

use function array_filter;
use function array_values;
use function ceil;
use function ctype_digit;
use function in_array;
use function is_int;
use function is_string;
use function max;
use function min;
use function strlen;

use const JSON_UNESCAPED_SLASHES;

/**
 * The client API v1 (2.5.0, FR-YC-040 – FR-YC-047): options, list, create from a client-encrypted envelope, show,
 * extend, revoke, delete and logout, for native clients holding a host-issued bearer token. Every route goes through
 * {@see YopassClientApiGuard}; the access rules, the lister and the write services are the web's.
 *
 * No route returns a ciphertext (the preview, delete-all, created and access-log pages are not routed). The body is
 * never logged; refusals carry a member name at most. Stateless (FrankenPHP worker mode).
 */
final readonly class YopassClientApiController
{
    /** The bundle's locales, negotiated from `Accept-Language` for the expiry labels (fallback `en`). */
    public const LOCALES = ['en', 'de', 'es', 'fr', 'it', 'nl', 'pt'];

    /** The members a create body may hold (FR-YC-042). */
    private const CREATE_MEMBERS = ['payload', 'expiry', 'max_reads', 'audience'];

    /** The members an extend body may hold (FR-YC-044). */
    private const EXTEND_MEMBERS = ['expiry', 'max_reads'];

    private ClockInterface $clock;

    /**
     * @param array{
     *     default_expiration: string,
     *     default_max_reads: int,
     *     list_page_size: int,
     *     max_reads_options: list<int>,
     *     expiration_options: list<array{id: string, interval: string}>
     * } $shareOptions `nowo_yopass.shares`
     * @param array{
     *     default_encryption: string,
     *     allow_custom_password: bool,
     *     default_embed_in_url: bool,
     *     allow_embed_in_url: bool,
     *     show_remember_notice: bool,
     *     min_password_length: int
     * } $sharingOptions `nowo_yopass.sharing`
     * @param string $pathPrefix `<client_api.prefix>/yopass/v1`
     */
    public function __construct(
        private YopassClientApiGuard $guard,
        private YopassClientShareRows $rows,
        private ShareCommands $commands,
        private ShareRepositoryInterface $shares,
        private ShareLister $lister,
        private ShareAccessGuardInterface $access,
        private YopassAccessPolicyInterface $policy,
        private YopassClientIdempotency $idempotency,
        private YopassConfigProviderInterface $settings,
        private TranslatorInterface $translator,
        private array $shareOptions,
        private array $sharingOptions,
        private int $maxCiphertextBytes,
        private int $maxSecretChars,
        private string $pathPrefix,
        private ?YopassClientAudiencePolicyInterface $audiences = null,
        private ?LoggerInterface $logger = null,
        ?ClockInterface $clock = null,
    ) {
        $this->clock = $clock ?? new Clock();
    }

    /**
     * `GET /options` (FR-YC-040): what this principal may do in this context, and the share options.
     */
    public function options(Request $request): JsonResponse
    {
        $call      = $this->guard->check($request, YopassClientApiGuard::ROUTE_OPTIONS);
        $principal = $call->principal;
        $user      = $principal->userRef();
        $canRevoke = $principal->canWrite && $this->policy->canRevoke($user);
        $password  = $this->sharingOptions['allow_custom_password'];
        $locale    = $request->getPreferredLanguage(self::LOCALES) ?? 'en';

        $expiries = [];
        foreach ($this->shareOptions['expiration_options'] as $option) {
            $expiries[] = [
                'id'      => $option['id'],
                'seconds' => RelativeInterval::seconds($option['interval']),
                'label'   => $this->translator->trans('yopass.expires.' . $option['id'], [], 'NowoYopassBundle', $locale),
            ];
        }

        $contexts = [];
        $policy   = $this->guard->contexts();
        if ($policy instanceof YopassClientContextPolicyInterface) {
            foreach ($policy->contextsFor($principal) as $context) {
                $contexts[] = ['key' => $context->key, 'label' => $context->label];
            }
        }

        $choices = [];
        foreach ($this->audiences?->choices($call) ?? [] as $choice) {
            $choices[] = $this->rows->audience($choice);
        }

        $limits = $this->guard->limits();

        return $this->json([
            'api_version'           => 1,
            'context'               => $call->contextKey,
            'contexts'              => $contexts,
            'scopes'                => ['read' => $principal->canRead, 'write' => $principal->canWrite],
            'can_list'              => $principal->canRead && $this->policy->canList($user),
            'can_create'            => $principal->canWrite && $this->policy->canCreate($user),
            'can_extend'            => $canRevoke,
            'can_revoke'            => $canRevoke,
            'can_delete'            => $canRevoke,
            'modes'                 => $password ? [ShareEnvelopeV1::MODE_KEY, ShareEnvelopeV1::MODE_PASSWORD] : [ShareEnvelopeV1::MODE_KEY],
            'default_mode'          => $password && $this->sharingOptions['default_encryption'] === 'password' ? ShareEnvelopeV1::MODE_PASSWORD : ShareEnvelopeV1::MODE_KEY,
            'allow_custom_password' => $password,
            'min_password_length'   => $this->sharingOptions['min_password_length'],
            'allow_embed_in_url'    => $this->sharingOptions['allow_embed_in_url'],
            'default_embed_in_url'  => $this->sharingOptions['default_embed_in_url'],
            'show_remember_notice'  => $this->sharingOptions['show_remember_notice'],
            'expiry_options'        => $expiries,
            'default_expiry'        => $this->shareOptions['default_expiration'],
            'max_reads_options'     => $this->shareOptions['max_reads_options'],
            'default_max_reads'     => $this->shareOptions['default_max_reads'],
            'audience_choices'      => $choices,
            'default_audience'      => $this->audiences?->defaultChoice($call),
            'max_payload_bytes'     => $this->maxCiphertextBytes,
            'max_secret_chars'      => $this->maxSecretChars,
            'min_box_bytes'         => ShareEnvelopeV1::MIN_BOX_BYTES,
            'envelope_version'      => ShareEnvelopeV1::VERSION,
            'key_fragment_param'    => 'decrypt_key',
            'page_size'             => $this->pageSize(),
            'server_logout'         => $this->guard->revokes(),
            'idempotency'           => ['create' => 'required', 'other_writes' => 'optional', 'ttl_seconds' => $this->idempotency->ttlSeconds()],
            'limits'                => $limits,
        ]);
    }

    /**
     * `GET /shares` (FR-YC-041): the web's list in the request's context, newest first, metadata only.
     */
    public function list(Request $request): JsonResponse
    {
        $call  = $this->guard->check($request, YopassClientApiGuard::ROUTE_LIST);
        $page  = $this->page($request->query->all()['page'] ?? null);
        $state = $request->query->all()['state'] ?? 'any';
        if (!is_string($state) || !in_array($state, ['any', 'active', 'inactive'], true)) {
            $this->guard->refuse($request, $call, Response::HTTP_BAD_REQUEST, 'invalid_field', [], ['field' => 'state']);
        }
        $audience = $request->query->all()['audience'] ?? null;
        if ($audience !== null) {
            if (!is_string($audience) || !$this->isAudienceChoice($call, $audience)) {
                $this->guard->refuse($request, $call, Response::HTTP_BAD_REQUEST, 'invalid_field', [], ['field' => 'audience']);
            }
            $call = $call->withAudienceFilter($audience);
            $request->attributes->set(YopassClientCall::ATTRIBUTE, $call);
        }

        $now      = $this->now();
        $pageSize = $this->pageSize();
        $viewer   = new UserRefSecurityUser($call->principal->userRef());
        $subject  = $call->principal->creatorId();
        // ZMT-M3: the state is filtered in the query (one page loaded); a host override that ignores it only ever
        // yields shorter pages, because a row in the other state is dropped here.
        $result = $this->lister->list($viewer, $pageSize, $page, [], $subject, $state === 'any' ? null : $state, $now);
        $total  = $result['total'];
        $shares = $state === 'any' ? $result['shares'] : array_values(array_filter(
            $result['shares'],
            static fn (SecureShare $share): bool => (ShareView::fromShare($share, $now)->state === ShareView::STATE_ACTIVE) === ($state === 'active'),
        ));

        $visible = [];
        foreach ($shares as $share) {
            if ($this->includes($call, $share, $now)) {
                $visible[] = $share;

                continue;
            }
            // The list listener and the context policy disagree (Q-YC-1): the row is left out and logged.
            $this->logger?->warning('nowo_yopass: client API list row left out by the context policy (share {share}, context {context}).', [
                'share'   => $share->getId(),
                'context' => (string) $call->contextKey,
            ]);
        }

        return $this->json([
            'items'     => $this->rows->rows($call, $visible, $this->canManage($call), $now),
            'page'      => $page,
            'last_page' => $pageSize > 0 ? max(1, (int) ceil($total / $pageSize)) : 1,
            'total'     => $total,
            'page_size' => $pageSize,
        ]);
    }

    /**
     * `POST /shares` (FR-YC-042): stores a client-encrypted envelope; `Idempotency-Key` required.
     */
    public function create(Request $request): JsonResponse
    {
        $call    = $this->guard->check($request, YopassClientApiGuard::ROUTE_CREATE);
        $members = $this->body($request, $call, true, self::CREATE_MEMBERS);

        // Step 3: the idempotency key, and a replay or a reuse of it.
        $key = $request->headers->get(YopassClientIdempotency::HEADER);
        if ($key === null || $key === '') {
            $this->guard->refuse($request, $call, Response::HTTP_BAD_REQUEST, 'idempotency_key_required');
        }
        if (!YopassClientIdempotency::isValidKey($key)) {
            $this->guard->refuse($request, $call, Response::HTTP_BAD_REQUEST, 'idempotency_key_invalid');
        }

        $payload  = $members['payload'] ?? null;
        $envelope = is_string($payload) ? ShareEnvelopeV1::parse($payload) : null;
        $expiry   = YopassClientBody::has($members, 'expiry') ? $members['expiry'] : $this->shareOptions['default_expiration'];
        $maxReads = YopassClientBody::has($members, 'max_reads') ? $members['max_reads'] : $this->shareOptions['default_max_reads'];
        $audience = YopassClientBody::has($members, 'audience') ? $members['audience'] : $this->audiences?->defaultChoice($call);
        $hash     = $this->idempotency->bodyHash(YopassClientApiGuard::ROUTE_CREATE, [
            'payload'   => $envelope?->canonical() ?? (is_string($payload) ? $payload : null),
            'expiry'    => is_string($expiry) ? $expiry : null,
            'max_reads' => is_int($maxReads) ? $maxReads : null,
            'audience'  => is_string($audience) ? $audience : null,
        ]);
        $record = $this->idempotency->lookup($call->principal->tokenId, $key);
        if ($record instanceof ClientIdempotencyRecord) {
            return $this->replayCreate($request, $call, $record, $hash);
        }

        // Step 4: the payload, the strict envelope and its canonical size.
        if (!$envelope instanceof ShareEnvelopeV1) {
            $this->guard->refuse($request, $call, Response::HTTP_UNPROCESSABLE_ENTITY, 'invalid_payload');
        }
        $canonical = $envelope->canonical();
        if (strlen($canonical) > $this->maxCiphertextBytes) {
            $this->guard->refuse($request, $call, Response::HTTP_REQUEST_ENTITY_TOO_LARGE, 'payload_too_large');
        }
        if ($envelope->mode === ShareEnvelopeV1::MODE_PASSWORD && !$this->sharingOptions['allow_custom_password']) {
            $this->guard->refuse($request, $call, Response::HTTP_UNPROCESSABLE_ENTITY, 'invalid_field', [], ['field' => 'payload', 'reason' => 'password_mode_disabled']);
        }

        // Step 5: the options (configured values only, never coerced).
        if (!is_string($expiry) || !$this->isExpiryOption($expiry)) {
            $this->guard->refuse($request, $call, Response::HTTP_UNPROCESSABLE_ENTITY, 'invalid_field', [], ['field' => 'expiry']);
        }
        if (!is_int($maxReads) || !in_array($maxReads, $this->shareOptions['max_reads_options'], true)) {
            $this->guard->refuse($request, $call, Response::HTTP_UNPROCESSABLE_ENTITY, 'invalid_field', [], ['field' => 'max_reads']);
        }
        if (YopassClientBody::has($members, 'audience') && (!is_string($audience) || !$this->isAudienceChoice($call, $audience))) {
            $this->guard->refuse($request, $call, Response::HTTP_UNPROCESSABLE_ENTITY, 'invalid_field', [], ['field' => 'audience']);
        }

        // Step 6: the write, the idempotency claim as the first statement of the insert's unit of work.
        $data              = new ShareCreateData();
        $data->ciphertext  = $canonical;
        $data->expiresIn   = $expiry;
        $data->maxReads    = $maxReads;
        $data->payloadKind = 'text';
        $principal         = $call->principal;
        $origin            = new ShareClientOrigin($principal->channel, $principal->tokenId, $call->contextKey, is_string($audience) ? $audience : null);

        $this->idempotency->purgeExpiredOf($principal->tokenId);
        // ZMT-L3: the share id this request claimed with, so it completes or releases only its own claim.
        $claimer = $this->idempotency->claimer($principal, $key, $hash, YopassClientApiGuard::ROUTE_CREATE);
        $claimed = null;
        $claim   = static function (string $shareId) use ($claimer, &$claimed): void {
            $claimer($shareId);
            $claimed = $shareId;
        };
        try {
            $view = $this->commands->create($principal->creatorId(), $data, $origin, $claim);
        } catch (YopassIdempotencyKeyTakenException) {
            // A concurrent request with the same key committed first (or still holds it).
            $record = $this->idempotency->lookup($principal->tokenId, $key);
            if (!$record instanceof ClientIdempotencyRecord) {
                $this->guard->refuse($request, $call, Response::HTTP_CONFLICT, 'conflict', ['Retry-After' => '1'], ['code' => 'CONFLICT_001']);
            }

            return $this->replayCreate($request, $call, $record, $hash);
        } catch (ShareCommandException $refused) {
            // Defence in depth: every rule ShareCommands checks was checked above against the same configuration.
            // @codeCoverageIgnoreStart
            $this->idempotency->abandon($principal->tokenId, $key, $claimed);
            $this->guard->refuse($request, $call, Response::HTTP_UNPROCESSABLE_ENTITY, 'invalid_field', [], ['reason' => $refused->errorCode]);
            // @codeCoverageIgnoreEnd
        } catch (Throwable $failure) {
            $this->idempotency->abandon($principal->tokenId, $key, $claimed);

            throw $failure;
        }
        $this->idempotency->complete($principal->tokenId, $key, $view->id);

        $share = $this->load($view->id);
        if (!$share instanceof SecureShare) {
            $this->guard->notFound($request, $call); // @codeCoverageIgnore
        }

        return $this->created($call, $share, false);
    }

    /**
     * `GET /shares/{id}` (FR-YC-043).
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $call  = $this->guard->check($request, YopassClientApiGuard::ROUTE_SHOW);
        $share = $this->manageable($request, $call, $id, ShareAccessAction::View);

        return $this->json($this->rows->one($call, $share, $this->canManage($call), $this->now()));
    }

    /**
     * `POST /shares/{id}/extend` (FR-YC-044): the new expiry is computed from now.
     */
    public function extend(Request $request, string $id): JsonResponse
    {
        $call    = $this->guard->check($request, YopassClientApiGuard::ROUTE_EXTEND);
        $members = $this->body($request, $call, true, self::EXTEND_MEMBERS);
        $expiry  = $members['expiry'] ?? null;
        $reads   = $members['max_reads'] ?? null;
        if ($expiry !== null && !is_string($expiry)) {
            $this->guard->refuse($request, $call, Response::HTTP_UNPROCESSABLE_ENTITY, 'invalid_field', [], ['field' => 'expiry']);
        }
        if ($reads !== null && !is_int($reads)) {
            $this->guard->refuse($request, $call, Response::HTTP_UNPROCESSABLE_ENTITY, 'invalid_field', [], ['field' => 'max_reads']);
        }

        $key  = $this->optionalKey($request, $call);
        $hash = $this->idempotency->bodyHash(YopassClientApiGuard::ROUTE_EXTEND, ['id' => $id, 'expiry' => $expiry, 'max_reads' => $reads]);
        if ($key !== null && $this->replayed($request, $call, $key, $hash)) {
            return $this->replayRow($request, $call, $id, ShareAccessAction::Extend);
        }

        $this->manageable($request, $call, $id, ShareAccessAction::Extend);
        try {
            $this->commands->extend($id, $expiry, $reads, $call->principal->userId, $this->origin($call), true);
        } catch (ShareExtendException $refused) {
            $this->extendRefused($request, $call, $refused->errorCode);
        }
        if ($key !== null) {
            $this->idempotency->remember($call->principal, $key, $hash, YopassClientApiGuard::ROUTE_EXTEND, $id, Response::HTTP_OK);
        }

        return $this->json($this->rows->one($call, $this->manageable($request, $call, $id, ShareAccessAction::Extend), $this->canManage($call), $this->now()));
    }

    /**
     * `POST /shares/{id}/revoke` (FR-YC-045): idempotent, the row stays until retention or delete.
     */
    public function revoke(Request $request, string $id): JsonResponse
    {
        $call = $this->guard->check($request, YopassClientApiGuard::ROUTE_REVOKE);
        $this->body($request, $call, false, []);

        $key  = $this->optionalKey($request, $call);
        $hash = $this->idempotency->bodyHash(YopassClientApiGuard::ROUTE_REVOKE, ['id' => $id]);
        if ($key !== null && $this->replayed($request, $call, $key, $hash)) {
            return $this->replayRow($request, $call, $id, ShareAccessAction::Revoke);
        }

        $this->manageable($request, $call, $id, ShareAccessAction::Revoke);
        if (!$this->commands->revoke($id, $call->principal->userId, $this->origin($call)) instanceof ShareView) {
            $this->guard->notFound($request, $call);
        }
        if ($key !== null) {
            $this->idempotency->remember($call->principal, $key, $hash, YopassClientApiGuard::ROUTE_REVOKE, $id, Response::HTTP_OK);
        }

        return $this->json($this->rows->one($call, $this->manageable($request, $call, $id, ShareAccessAction::Revoke), $this->canManage($call), $this->now()));
    }

    /**
     * `DELETE /shares/{id}` (FR-YC-046): `204`; a second delete is `404`, a replay with the same key `204`.
     */
    public function delete(Request $request, string $id): Response
    {
        $call = $this->guard->check($request, YopassClientApiGuard::ROUTE_DELETE);

        $key  = $this->optionalKey($request, $call);
        $hash = $this->idempotency->bodyHash(YopassClientApiGuard::ROUTE_DELETE, ['id' => $id]);
        if ($key !== null && $this->replayed($request, $call, $key, $hash)) {
            $response = new Response(null, Response::HTTP_NO_CONTENT);
            $response->headers->set(YopassClientIdempotency::REPLAYED_HEADER, 'true');

            return $response;
        }

        $this->manageable($request, $call, $id, ShareAccessAction::Delete);
        if (!$this->commands->delete($id, $call->principal->userId, $this->origin($call))) {
            $this->guard->notFound($request, $call);
        }
        if ($key !== null) {
            $this->idempotency->remember($call->principal, $key, $hash, YopassClientApiGuard::ROUTE_DELETE, $id, Response::HTTP_NO_CONTENT);
        }

        return new Response(null, Response::HTTP_NO_CONTENT);
    }

    /**
     * `POST /logout` (FR-YC-047): `204` for any presented token.
     */
    public function logout(Request $request): Response
    {
        $this->guard->logout($request);

        return new Response(null, Response::HTTP_NO_CONTENT);
    }

    /**
     * @param list<string> $allowed
     *
     * @return array<string, mixed>
     */
    private function body(Request $request, YopassClientCall $call, bool $required, array $allowed): array
    {
        try {
            $members = YopassClientBody::read($request, 2 * $this->maxCiphertextBytes + 4096, $required);
            YopassClientBody::assertMembers($members, $allowed);
        } catch (YopassClientApiException $refused) {
            $this->guard->audit($request, $call, $refused);
        }

        return $members;
    }

    private function optionalKey(Request $request, YopassClientCall $call): ?string
    {
        $key = $request->headers->get(YopassClientIdempotency::HEADER);
        if ($key === null) {
            return null;
        }
        if (!YopassClientIdempotency::isValidKey($key)) {
            $this->guard->refuse($request, $call, Response::HTTP_BAD_REQUEST, 'idempotency_key_invalid');
        }

        return $key;
    }

    /**
     * Whether an optional-key write is a replay (same body); `422 idempotency_key_reused` for another body.
     */
    private function replayed(Request $request, YopassClientCall $call, string $key, string $hash): bool
    {
        $record = $this->idempotency->lookup($call->principal->tokenId, $key);
        if (!$record instanceof ClientIdempotencyRecord) {
            return false;
        }
        if ($record->getBodyHash() !== $hash) {
            $this->guard->refuse($request, $call, Response::HTTP_UNPROCESSABLE_ENTITY, 'idempotency_key_reused');
        }

        return true;
    }

    private function replayCreate(Request $request, YopassClientCall $call, ClientIdempotencyRecord $record, string $hash): JsonResponse
    {
        if ($record->getBodyHash() !== $hash || $record->getRoute() !== YopassClientApiGuard::ROUTE_CREATE) {
            $this->guard->refuse($request, $call, Response::HTTP_UNPROCESSABLE_ENTITY, 'idempotency_key_reused');
        }
        if ($record->getStatus() !== Response::HTTP_CREATED) {
            // The request that holds the key has not finished its write yet (stores without a transaction).
            $this->guard->refuse($request, $call, Response::HTTP_CONFLICT, 'conflict', ['Retry-After' => '1'], ['code' => 'CONFLICT_001']);
        }

        $share = $this->visible($call, (string) $record->getShareId(), ShareAccessAction::View);
        if (!$share instanceof SecureShare) {
            // FR-YC-066 (d): a replay after delete.
            $this->guard->notFound($request, $call);
        }

        return $this->created($call, $share, true);
    }

    private function replayRow(Request $request, YopassClientCall $call, string $id, ShareAccessAction $action): JsonResponse
    {
        $share    = $this->manageable($request, $call, $id, $action);
        $response = $this->json($this->rows->one($call, $share, $this->canManage($call), $this->now()));
        $response->headers->set(YopassClientIdempotency::REPLAYED_HEADER, 'true');

        return $response;
    }

    private function created(YopassClientCall $call, SecureShare $share, bool $replayed): JsonResponse
    {
        // ZMT-L2 (FR-YC-046a): a share the context policy does not include yet could not be managed by the next call
        // (`404`), so its row offers no action; the disagreement is logged as on the list.
        $now       = $this->now();
        $canManage = $this->canManage($call);
        if ($canManage && !$this->includes($call, $share, $now)) {
            $canManage = false;
            $this->logger?->warning('nowo_yopass: client API created share not included by the context policy (share {share}, context {context}).', [
                'share'   => $share->getId(),
                'context' => (string) $call->contextKey,
            ]);
        }
        $row      = $this->rows->one($call, $share, $canManage, $now);
        $response = $this->json($row, Response::HTTP_CREATED);
        $response->headers->set('Location', $this->pathPrefix . '/shares/' . $row['id']);
        if ($replayed) {
            $response->headers->set(YopassClientIdempotency::REPLAYED_HEADER, 'true');
        }

        return $response;
    }

    /**
     * The share behind a route id, after the guard's check of the action and the context's `includes()` (FR-YC-048);
     * any refusal is the one audited `404`.
     */
    private function manageable(Request $request, YopassClientCall $call, string $id, ShareAccessAction $action): SecureShare
    {
        $share = $this->visible($call, $id, $action);
        if (!$share instanceof SecureShare) {
            $this->guard->notFound($request, $call);
        }

        return $share;
    }

    private function visible(YopassClientCall $call, string $id, ShareAccessAction $action): ?SecureShare
    {
        if (!YopassClientShareRows::isApiId($id) || !$this->access->canManageId($call->principal->userRef(), $id, $action)) {
            return null;
        }
        $share = $this->load($id);

        return $share instanceof SecureShare && $this->includes($call, $share, $this->now()) ? $share : null;
    }

    private function load(string $id): ?SecureShare
    {
        $share = $this->shares->find($id);

        return $share instanceof SecureShare && $share->getId() === $id ? $share : null;
    }

    private function includes(YopassClientCall $call, SecureShare $share, DateTimeImmutable $now): bool
    {
        $policy = $this->guard->contexts();
        if (!$policy instanceof YopassClientContextPolicyInterface || $call->contextKey === null) {
            return true;
        }

        return $policy->includes($call->principal, $call->contextKey, ShareView::fromShare($share, $now));
    }

    private function canManage(YopassClientCall $call): bool
    {
        return $call->principal->canWrite && $this->policy->canRevoke($call->principal->userRef());
    }

    private function origin(YopassClientCall $call): ShareClientOrigin
    {
        return new ShareClientOrigin($call->principal->channel, $call->principal->tokenId, $call->contextKey);
    }

    private function extendRefused(Request $request, YopassClientCall $call, string $code): never
    {
        match ($code) {
            'not_found'               => $this->guard->notFound($request, $call),
            'revoked'                 => $this->guard->refuse($request, $call, Response::HTTP_CONFLICT, 'share_revoked'),
            'unreadable'              => $this->guard->refuse($request, $call, Response::HTTP_CONFLICT, 'share_unreadable'),
            'invalid_expiration'      => $this->guard->refuse($request, $call, Response::HTTP_UNPROCESSABLE_ENTITY, 'invalid_field', [], ['field' => 'expiry']),
            'invalid_max_reads'       => $this->guard->refuse($request, $call, Response::HTTP_UNPROCESSABLE_ENTITY, 'invalid_field', [], ['field' => 'max_reads']),
            'expiration_not_extended' => $this->guard->refuse($request, $call, Response::HTTP_CONFLICT, 'not_extended', [], ['field' => 'expiry']),
            'max_reads_not_increased' => $this->guard->refuse($request, $call, Response::HTTP_CONFLICT, 'not_extended', [], ['field' => 'max_reads']),
            default                   => $this->guard->refuse($request, $call, Response::HTTP_UNPROCESSABLE_ENTITY, 'invalid_field', [], ['reason' => 'nothing_to_extend']),
        };
    }

    private function isExpiryOption(string $expiry): bool
    {
        foreach ($this->shareOptions['expiration_options'] as $option) {
            if ($option['id'] === $expiry) {
                return true;
            }
        }

        return false;
    }

    private function isAudienceChoice(YopassClientCall $call, string $value): bool
    {
        foreach ($this->audiences?->choices($call) ?? [] as $choice) {
            if ($choice->value === $value) {
                return true;
            }
        }

        return false;
    }

    private function page(mixed $page): int
    {
        if (is_int($page)) {
            return max(1, $page);
        }
        if (!is_string($page) || $page === '' || !ctype_digit($page) || strlen($page) > 7) {
            return 1;
        }

        return max(1, min(1_000_000, (int) $page));
    }

    private function pageSize(): int
    {
        return $this->settings->current()->listPageSize ?? $this->shareOptions['list_page_size'];
    }

    /**
     * @param array<string, mixed> $data
     */
    private function json(array $data, int $status = Response::HTTP_OK): JsonResponse
    {
        $response = new JsonResponse(null, $status);
        $response->setEncodingOptions($response->getEncodingOptions() | JSON_UNESCAPED_SLASHES);
        $response->setData($data);

        return $response;
    }

    private function now(): DateTimeImmutable
    {
        return $this->clock->now();
    }
}
