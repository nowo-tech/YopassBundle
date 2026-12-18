<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\ClientApi;

use DateTimeImmutable;
use DateTimeZone;
use LogicException;
use Nowo\YopassBundle\ClientApi\Contract\YopassClientAudiencePolicyInterface;
use Nowo\YopassBundle\ClientApi\Model\YopassClientAudience;
use Nowo\YopassBundle\ClientApi\Model\YopassClientCall;
use Nowo\YopassBundle\ClientApi\Model\YopassClientShareLabels;
use Nowo\YopassBundle\Entity\SecureShare;
use Nowo\YopassBundle\Event\ShareAccessAction;
use Nowo\YopassBundle\Service\ShareAccessGuard;
use Nowo\YopassBundle\Share\ShareAccessGuardInterface;
use Nowo\YopassBundle\Share\ShareView;
use Nowo\YopassBundle\Support\RelativeInterval;
use Psr\Log\LoggerInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

use function end;
use function explode;
use function hash_equals;
use function in_array;
use function is_string;
use function max;
use function preg_match;
use function str_ends_with;
use function str_replace;
use function strlen;
use function strtolower;
use function substr;

/**
 * Builds the client API's share rows (2.5.0, ShareRow): metadata only (never the ciphertext, a box, a salt, the mode
 * or the access log), the host labels from the audience port (one batched `describe()` per page), the plain public
 * path and URL (no query, no fragment: the client adds `#decrypt_key=` itself), and the actions this principal may
 * take on each share now (FR-YC-049: all false without the write flag or the policy's `canRevoke`).
 *
 * Row invariants (tested on every answer): `public_path` always present, `url` = request origin + `public_path`, both
 * ending with the lower-case canonical UUID `id`, without query, fragment, userinfo, `%`-escape or dot segment.
 * Stateless.
 */
final readonly class YopassClientShareRows
{
    /** The lower-case canonical UUID of a share id the API names. */
    public const ID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/D';

    /**
     * Names an `extra` key of an audience choice may not take (FR-YC-016): members of the share row, of `/options` and
     * of the audience object.
     */
    public const RESERVED_EXTRA_KEYS = [
        'value', 'label', 'kind',
        'id', 'created_at', 'expires_at', 'revoked_at', 'max_reads', 'reads_left', 'state', 'shared_with', 'creator',
        'public_path', 'url', 'actions',
        'api_version', 'context', 'contexts', 'scopes', 'can_list', 'can_create', 'can_extend', 'can_revoke', 'can_delete',
        'modes', 'default_mode', 'allow_custom_password', 'min_password_length', 'allow_embed_in_url',
        'default_embed_in_url', 'show_remember_notice', 'expiry_options', 'default_expiry', 'max_reads_options',
        'default_max_reads', 'audience_choices', 'default_audience', 'max_payload_bytes', 'max_secret_chars',
        'min_box_bytes', 'envelope_version', 'key_fragment_param', 'page_size', 'server_logout', 'idempotency', 'limits',
    ];

    /**
     * Credential-like member names a client scrubs (FR-YC-030), compared lower-cased without `_` and `-`.
     */
    public const CREDENTIAL_NAMES = [
        'token', 'accesstoken', 'refreshtoken', 'sessiontoken', 'idtoken', 'bearer', 'secret', 'clientsecret', 'apikey',
        'jwt', 'password', 'ticket',
    ];

    /** A public path: `/`-separated plain segments (unreserved and sub-delims characters only, no `%`, `?`, `#`, `@`). */
    private const PATH_PATTERN = "#^(/[A-Za-z0-9._~!$&'()*+,;=:-]+)+$#D";

    /** The origin before the public path: scheme, host and an optional port, nothing else. */
    private const ORIGIN_PATTERN = '#^https?://([A-Za-z0-9.-]+|\[[0-9A-Fa-f:.]+\])(:[0-9]{1,5})?$#D';

    /** A key of an audience choice's `extra` map. */
    private const EXTRA_KEY_PATTERN = '/^[a-z][a-z0-9_]{0,31}$/D';

    /**
     * @param array{expiration_options: list<array{id: string, interval: string}>, max_reads_options: list<int>} $shareOptions
     * @param string $publicRouteName the route name of the public reveal page (`routes.public_show.name`)
     * @param bool $strictExtraKeys true in the test environment: a broken `extra` key throws instead of being dropped
     */
    public function __construct(
        private ShareAccessGuardInterface $guard,
        private UrlGeneratorInterface $urls,
        private array $shareOptions,
        private string $publicRouteName,
        private ?YopassClientAudiencePolicyInterface $audiences = null,
        private ?LoggerInterface $logger = null,
        private bool $strictExtraKeys = false,
    ) {
    }

    /**
     * The rows of a page of shares, in order. `$canManage` is the principal's write flag and the policy's `canRevoke`.
     *
     * @param list<SecureShare> $shares
     *
     * @return list<array<string, mixed>>
     */
    public function rows(YopassClientCall $call, array $shares, bool $canManage, DateTimeImmutable $now): array
    {
        $views = [];
        foreach ($shares as $share) {
            $views[] = ShareView::fromShare($share, $now);
        }
        $labels = $this->labels($call, $views);

        $rows = [];
        foreach ($shares as $index => $share) {
            $rows[] = $this->row($call, $share, $views[$index], $labels[$share->getId()] ?? null, $canManage, $now);
        }

        return $rows;
    }

    /**
     * One row.
     *
     * @return array<string, mixed>
     */
    public function one(YopassClientCall $call, SecureShare $share, bool $canManage, DateTimeImmutable $now): array
    {
        return $this->rows($call, [$share], $canManage, $now)[0];
    }

    /**
     * An audience choice as a JSON object: `value`, `label`, `kind` and the valid `extra` keys flattened in.
     *
     * @return array<string, scalar|null>
     */
    public function audience(YopassClientAudience $audience): array
    {
        $object = ['value' => $audience->value, 'label' => $audience->label, 'kind' => $audience->kind];
        foreach ($audience->extra as $key => $value) {
            if (!$this->isValidExtraKey((string) $key)) {
                // FR-YC-016: dropped and logged (key name only, never the value); the test environment throws.
                if ($this->strictExtraKeys) {
                    throw new LogicException('nowo_yopass: an audience extra key breaks the client API rules: ' . $key);
                }
                $this->logger?->warning('nowo_yopass: client API audience extra key "{key}" dropped (reserved, credential-like or malformed).', ['key' => (string) $key]);

                continue;
            }
            $object[(string) $key] = $value;
        }

        return $object;
    }

    /**
     * Whether a key may be an `extra` member of an audience choice (FR-YC-016).
     */
    public function isValidExtraKey(string $key): bool
    {
        return preg_match(self::EXTRA_KEY_PATTERN, $key) === 1
            && !in_array(str_replace(['_', '-'], '', strtolower($key)), self::CREDENTIAL_NAMES, true)
            && !in_array($key, self::RESERVED_EXTRA_KEYS, true);
    }

    /**
     * The expiry ids that would extend the share now (new expiry from now later than the current one).
     *
     * @return list<string>
     */
    public function extendingExpiries(ShareView $view, DateTimeImmutable $now): array
    {
        $ids = [];
        foreach ($this->shareOptions['expiration_options'] as $option) {
            $seconds = RelativeInterval::seconds($option['interval']);
            if ($seconds !== null && $now->getTimestamp() + $seconds > $view->expiresAt->getTimestamp()) {
                $ids[] = $option['id'];
            }
        }

        return $ids;
    }

    /**
     * The row invariants of the public link (FR-YC-040 rows, Y-2): `public_path` is `<host prefix>/<id>` made of plain
     * segments (no query, fragment, `%`-escape, userinfo or `.` / `..` segment) ending with the lower-case id, and `url`
     * is exactly an origin followed by `public_path`. A link that breaks one is a host misconfiguration: refused (500)
     * instead of handed to a client.
     *
     * @throws LogicException when a rule is broken
     */
    public static function assertLink(string $publicPath, string $url, string $id): void
    {
        $segments = explode('/', $publicPath);
        $valid    = preg_match(self::PATH_PATTERN, $publicPath) === 1
            && end($segments) === $id
            && !in_array('.', $segments, true)
            && !in_array('..', $segments, true)
            && preg_match(self::ORIGIN_PATTERN, substr($url, 0, max(0, strlen($url) - strlen($publicPath)))) === 1
            && str_ends_with($url, $publicPath);
        if (!$valid) {
            throw new LogicException('nowo_yopass: the public share link breaks the client API row rules (routes.public_show.path must end with "/{id}" and hold plain segments only).');
        }
    }

    /**
     * An RFC 3339 UTC date with `Z`.
     */
    public static function date(?DateTimeImmutable $date): ?string
    {
        return $date?->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z');
    }

    /**
     * @param list<ShareView> $views
     *
     * @return array<string, YopassClientShareLabels>
     */
    private function labels(YopassClientCall $call, array $views): array
    {
        if (!$this->audiences instanceof YopassClientAudiencePolicyInterface || $views === []) {
            return [];
        }

        return $this->audiences->describe($call, $views);
    }

    /**
     * @return array<string, mixed>
     */
    private function row(YopassClientCall $call, SecureShare $share, ShareView $view, ?YopassClientShareLabels $labels, bool $canManage, DateTimeImmutable $now): array
    {
        $id         = strtolower($view->id);
        $publicPath = $this->urls->generate($this->publicRouteName, ['id' => $id], UrlGeneratorInterface::ABSOLUTE_PATH);
        $url        = $this->urls->generate($this->publicRouteName, ['id' => $id], UrlGeneratorInterface::ABSOLUTE_URL);
        self::assertLink($publicPath, $url, $id);
        $creatorId = $view->creatorId;

        return [
            'id'          => $id,
            'created_at'  => self::date($view->createdAt),
            'expires_at'  => self::date($view->expiresAt),
            'revoked_at'  => self::date($view->revokedAt),
            'max_reads'   => $view->maxReads,
            'reads_left'  => $view->readsLeft,
            'state'       => $view->state,
            'shared_with' => $labels?->sharedWith instanceof YopassClientAudience ? $this->audience($labels->sharedWith) : null,
            'creator'     => [
                'id'    => $labels?->creatorId,
                'name'  => $labels?->creatorName,
                'is_me' => is_string($creatorId) && hash_equals($creatorId, $call->principal->userId),
            ],
            'public_path' => $publicPath,
            'url'         => $url,
            'actions'     => $this->actions($call, $share, $view, $canManage, $now),
        ];
    }

    /**
     * @return array{extend: array{expiry_options: list<string>, max_reads_options: list<int>}|false, revoke: bool, delete: bool}
     */
    private function actions(YopassClientCall $call, SecureShare $share, ShareView $view, bool $canManage, DateTimeImmutable $now): array
    {
        if (!$canManage) {
            return ['extend' => false, 'revoke' => false, 'delete' => false];
        }

        $extend = false;
        // ZMT-M2: a blanked share (consumed, or purged after expiry) can never be read again: no extend.
        if ($view->state !== ShareView::STATE_REVOKED && !$share->isCiphertextBlanked() && $this->allows($call, $share, ShareAccessAction::Extend)) {
            $reads = [];
            foreach ($this->shareOptions['max_reads_options'] as $option) {
                if ($option > $view->maxReads) {
                    $reads[] = $option;
                }
            }
            $expiries = $this->extendingExpiries($view, $now);
            if ($expiries !== [] || $reads !== []) {
                $extend = ['expiry_options' => $expiries, 'max_reads_options' => $reads];
            }
        }

        return [
            'extend' => $extend,
            'revoke' => $this->allows($call, $share, ShareAccessAction::Revoke),
            'delete' => $this->allows($call, $share, ShareAccessAction::Delete),
        ];
    }

    private function allows(YopassClientCall $call, SecureShare $share, ShareAccessAction $action): bool
    {
        if ($this->guard instanceof ShareAccessGuard) {
            // The bundle's guard checks the loaded share: no query per row (SC-004).
            return $this->guard->canManageShare($call->principal->userRef(), $share, $action);
        }

        return $this->guard->canManageId($call->principal->userRef(), $share->getId(), $action);
    }

    /**
     * Whether an id is one the API names: the lower-case canonical UUID of a share.
     */
    public static function isApiId(string $id): bool
    {
        return preg_match(self::ID_PATTERN, $id) === 1;
    }
}
