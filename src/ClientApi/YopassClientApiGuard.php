<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\ClientApi;

use DateTimeImmutable;
use Nowo\YopassBundle\ClientApi\Contract\YopassClientContextPolicyInterface;
use Nowo\YopassBundle\ClientApi\Contract\YopassClientPrincipalResolverInterface;
use Nowo\YopassBundle\ClientApi\Contract\YopassClientTokenRevokerInterface;
use Nowo\YopassBundle\ClientApi\Contract\YopassModuleForbiddenException;
use Nowo\YopassBundle\ClientApi\Model\YopassClientCall;
use Nowo\YopassBundle\ClientApi\Model\YopassClientPrincipal;
use Nowo\YopassBundle\ClientApi\Model\YopassClientRequest;
use Nowo\YopassBundle\Event\YopassClientApiDeniedEvent;
use Nowo\YopassBundle\Event\YopassEvents;
use Nowo\YopassBundle\Security\YopassAccessPolicyInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\Clock;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

use function filter_var;
use function hash;
use function is_string;
use function max;
use function preg_match;
use function str_contains;
use function strlen;
use function strncasecmp;
use function substr;
use function trim;

use const FILTER_FLAG_IPV4;
use const FILTER_VALIDATE_IP;

/**
 * The client API's check chain (2.5.0, FR-YC-092), in this order: per-IP budget → Bearer → principal resolver (module
 * forbidden: token budget, then 403) → per-token budget → read / write flag (`insufficient_scope`) → context → access
 * policy feature (`module_forbidden` when `canAccess` is false, `feature_forbidden` otherwise) → write and create
 * budgets. The checked call goes into the request attributes ({@see YopassClientCall::ATTRIBUTE}); every refusal from
 * the resolver step on dispatches {@see YopassClientApiDeniedEvent} (FR-YC-061).
 *
 * Stateless (FrankenPHP worker mode): nothing request-specific is kept in the service; the resolver is asked on every
 * request and limiter keys are SHA-256 hashes of the token id, the person and the IP (prefix).
 */
final readonly class YopassClientApiGuard
{
    public const ROUTE_OPTIONS = 'options';
    public const ROUTE_LIST    = 'list';
    public const ROUTE_CREATE  = 'create';
    public const ROUTE_SHOW    = 'show';
    public const ROUTE_EXTEND  = 'extend';
    public const ROUTE_REVOKE  = 'revoke';
    public const ROUTE_DELETE  = 'delete';

    /** The longest bearer token passed to the resolver. */
    public const MAX_TOKEN_LENGTH = 4096;

    /** The longest context header kept. */
    public const MAX_CONTEXT_LENGTH = 128;

    public const MODULE_FORBIDDEN_MESSAGE = 'Secret sharing is not available for this account.';

    /**
     * Per route: whether it writes, and the access policy features it needs (FR-YC-003).
     *
     * @var array<self::ROUTE_*, array{write: bool, features: list<string>}>
     */
    public const ROUTES = [
        self::ROUTE_OPTIONS => ['write' => false, 'features' => ['access']],
        self::ROUTE_LIST    => ['write' => false, 'features' => ['access', 'list']],
        self::ROUTE_CREATE  => ['write' => true, 'features' => ['access', 'create']],
        self::ROUTE_SHOW    => ['write' => false, 'features' => ['access', 'list']],
        self::ROUTE_EXTEND  => ['write' => true, 'features' => ['access', 'revoke']],
        self::ROUTE_REVOKE  => ['write' => true, 'features' => ['access', 'revoke']],
        self::ROUTE_DELETE  => ['write' => true, 'features' => ['access', 'revoke']],
    ];

    private ClockInterface $clock;

    public function __construct(
        private YopassClientPrincipalResolverInterface $resolver,
        private YopassAccessPolicyInterface $policy,
        private YopassClientRateLimits $limits,
        private string $contextHeader = 'X-Yopass-Context',
        private string $moduleName = 'yopass',
        private ?YopassClientContextPolicyInterface $contexts = null,
        private ?YopassClientTokenRevokerInterface $revoker = null,
        private ?EventDispatcherInterface $events = null,
        ?ClockInterface $clock = null,
    ) {
        $this->clock = $clock ?? new Clock();
    }

    /**
     * Checks a request for a route of {@see self::ROUTES} and stores the call in the request attributes.
     *
     * @param self::ROUTE_* $route
     *
     * @throws YopassClientApiException on any refusal
     */
    public function check(Request $request, string $route): YopassClientCall
    {
        $needs    = self::ROUTES[$route];
        $ipPrefix = self::ipPrefix($request->getClientIp());
        $this->consume($this->limits->perIp, 'ip_' . $this->ipKey($request->getClientIp()), $request, null, $ipPrefix, false);

        $bearer = self::bearer($request);
        if ($bearer === null) {
            throw new YopassClientApiException(Response::HTTP_UNAUTHORIZED, 'invalid_token', ['WWW-Authenticate' => 'Bearer']);
        }

        $header = $request->headers->get($this->contextHeader);
        try {
            $principal = $this->resolver->resolve($bearer, $this->clientRequest($request, $header));
        } catch (YopassModuleForbiddenException $forbidden) {
            $known = $forbidden->principal;
            if ($known instanceof YopassClientPrincipal) {
                $this->consume($this->limits->perToken, 'token_' . $known->tokenId, $request, $known, $ipPrefix);
            }
            $this->moduleForbidden($request, $known, $ipPrefix);
        }
        if (!$principal instanceof YopassClientPrincipal) {
            $this->deny($request, Response::HTTP_UNAUTHORIZED, 'invalid_token', null, $ipPrefix, ['WWW-Authenticate' => 'Bearer error="invalid_token"']);
        }

        $this->consume($this->limits->perToken, 'token_' . $principal->tokenId, $request, $principal, $ipPrefix);

        // FR-YC-049: a token without the flag is refused before any body work, idempotency lookup or write budget.
        if ($needs['write'] ? !$principal->canWrite : !$principal->canRead) {
            $this->deny($request, Response::HTTP_FORBIDDEN, 'insufficient_scope', $principal, $ipPrefix, ['WWW-Authenticate' => 'Bearer error="insufficient_scope"']);
        }

        $contextKey = $this->context($request, $principal, $header, $ipPrefix);

        $user = $principal->userRef();
        foreach ($needs['features'] as $feature) {
            $granted = match ($feature) {
                'access' => $this->policy->canAccess($user),
                'list'   => $this->policy->canList($user),
                'create' => $this->policy->canCreate($user),
                default  => $this->policy->canRevoke($user),
            };
            if (!$granted) {
                if ($feature === 'access') {
                    $this->moduleForbidden($request, $principal, $ipPrefix);
                }
                $this->deny($request, Response::HTTP_FORBIDDEN, 'feature_forbidden', $principal, $ipPrefix);
            }
        }

        if ($needs['write']) {
            $this->consume($this->limits->writesPerToken, 'write_' . $principal->tokenId, $request, $principal, $ipPrefix);
        }
        if ($route === self::ROUTE_CREATE) {
            $this->consume($this->limits->createsPerPerson, 'create_' . $principal->userId, $request, $principal, $ipPrefix);
        }

        $call = new YopassClientCall($principal, $contextKey);
        $request->attributes->set(YopassClientCall::ATTRIBUTE, $call);

        return $call;
    }

    /**
     * `POST /logout` (FR-YC-047): `204` for any presented token (no oracle); only a token the resolver accepts, or one
     * it answers with {@see YopassModuleForbiddenException} naming the principal, reaches the revoker. Per-IP budget,
     * then the token's logout budget; no scope or context check; `401` only without a Bearer header.
     *
     * @throws YopassClientApiException without a Bearer header, or when a budget is spent
     */
    public function logout(Request $request): void
    {
        $ipPrefix = self::ipPrefix($request->getClientIp());
        $this->consume($this->limits->perIp, 'ip_' . $this->ipKey($request->getClientIp()), $request, null, $ipPrefix, false);

        $bearer = self::bearer($request);
        if ($bearer === null) {
            throw new YopassClientApiException(Response::HTTP_UNAUTHORIZED, 'invalid_token', ['WWW-Authenticate' => 'Bearer']);
        }

        try {
            $principal = $this->resolver->resolve($bearer, $this->clientRequest($request, $request->headers->get($this->contextHeader)));
        } catch (YopassModuleForbiddenException $forbidden) {
            $principal = $forbidden->principal;
        }
        if (!$principal instanceof YopassClientPrincipal) {
            return;
        }

        $this->consume($this->limits->logoutPerToken, 'logout_' . $principal->tokenId, $request, $principal, $ipPrefix);
        $this->revoker?->revoke($principal);
    }

    /**
     * Whether `POST /logout` revokes the token on the server (`/options` `server_logout`).
     */
    public function revokes(): bool
    {
        return $this->revoker instanceof YopassClientTokenRevokerInterface;
    }

    /**
     * The five budgets for `/options` `limits` (0: that budget is off).
     *
     * @return array{per_ip_per_minute: int, per_token_per_minute: int, writes_per_token_per_minute: int, creates_per_person_per_minute: int, logout_per_token_per_minute: int}
     */
    public function limits(): array
    {
        return $this->limits->numbers;
    }

    public function contexts(): ?YopassClientContextPolicyInterface
    {
        return $this->contexts;
    }

    /**
     * The one `404 not_found` of every share refusal (FR-YC-048), audited.
     *
     * @throws YopassClientApiException always
     */
    public function notFound(Request $request, YopassClientCall $call): never
    {
        $this->deny($request, Response::HTTP_NOT_FOUND, 'not_found', $call->principal, self::ipPrefix($request->getClientIp()));
    }

    /**
     * A refusal after the guard (body, idempotency, payload, options), audited like the guard's own.
     *
     * @param array<string, string> $headers
     * @param array<string, scalar> $extra
     *
     * @throws YopassClientApiException always
     */
    public function refuse(Request $request, YopassClientCall $call, int $status, string $error, array $headers = [], array $extra = []): never
    {
        $this->deny($request, $status, $error, $call->principal, self::ipPrefix($request->getClientIp()), $headers, $extra);
    }

    /**
     * Audits a refusal raised after the guard by another unit (the body reader) and throws it on.
     *
     * @throws YopassClientApiException always
     */
    public function audit(Request $request, YopassClientCall $call, YopassClientApiException $refusal): never
    {
        $this->deny($request, $refusal->status, $refusal->error, $call->principal, self::ipPrefix($request->getClientIp()), $refusal->headers, $refusal->extra);
    }

    /**
     * The token as sent after `Bearer ` (case-insensitive scheme), or null when missing, blank, of another scheme or
     * longer than {@see self::MAX_TOKEN_LENGTH} bytes.
     */
    public static function bearer(Request $request): ?string
    {
        $header = $request->headers->get('Authorization');
        if (!is_string($header) || strncasecmp($header, 'Bearer ', 7) !== 0) {
            return null;
        }
        $token = trim(substr($header, 7));

        return $token === '' || strlen($token) > self::MAX_TOKEN_LENGTH ? null : $token;
    }

    /**
     * The audit prefix of an IP: IPv4 /24, IPv6 /64; null for a missing or invalid IP.
     */
    public static function ipPrefix(?string $ip): ?string
    {
        if ($ip === null || filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return null;
        }

        return str_contains($ip, ':') ? IpUtils::anonymize($ip, 0, 8) . '/64' : IpUtils::anonymize($ip) . '/24';
    }

    private function clientRequest(Request $request, ?string $header): YopassClientRequest
    {
        return new YopassClientRequest(
            $request->getMethod(),
            $request->getPathInfo(),
            $request->getClientIp(),
            $header === null ? null : substr($header, 0, self::MAX_CONTEXT_LENGTH),
        );
    }

    /**
     * The request's context (FR-YC-013, Q-YC-13): with a policy the header is required, bound tokens included (equal
     * to their bound key); without one, a header or a bound token fails closed.
     */
    private function context(Request $request, YopassClientPrincipal $principal, ?string $header, ?string $ipPrefix): ?string
    {
        if ($header !== null && preg_match(YopassClientPrincipal::CONTEXT_PATTERN, $header) !== 1) {
            $this->deny($request, Response::HTTP_BAD_REQUEST, 'invalid_context', $principal, $ipPrefix);
        }

        $policy = $this->contexts;
        if (!$policy instanceof YopassClientContextPolicyInterface) {
            if ($header !== null || $principal->contextKey !== null) {
                $this->deny($request, Response::HTTP_FORBIDDEN, 'context_forbidden', $principal, $ipPrefix, [], [], 'context_unverifiable');
            }

            return null;
        }

        if ($header === null) {
            $this->deny($request, Response::HTTP_BAD_REQUEST, 'context_required', $principal, $ipPrefix);
        }
        if (($principal->contextKey !== null && $principal->contextKey !== $header) || !$policy->allows($principal, $header)) {
            $this->deny($request, Response::HTTP_FORBIDDEN, 'context_forbidden', $principal, $ipPrefix);
        }

        return $header;
    }

    private function moduleForbidden(Request $request, ?YopassClientPrincipal $principal, ?string $ipPrefix): never
    {
        $this->deny($request, Response::HTTP_FORBIDDEN, 'module_forbidden', $principal, $ipPrefix, [], [
            'message' => self::MODULE_FORBIDDEN_MESSAGE,
            'module'  => $this->moduleName,
        ]);
    }

    /**
     * Spends one unit of a budget (none when the budget is off); `429 rate_limited` + `Retry-After` when spent.
     */
    private function consume(?RateLimiterFactoryInterface $factory, string $key, Request $request, ?YopassClientPrincipal $principal, ?string $ipPrefix, bool $audit = true): void
    {
        if (!$factory instanceof RateLimiterFactoryInterface) {
            return;
        }

        $limit = $factory->create('nowo_yopass_client_' . hash('sha256', $key))->consume();
        if ($limit->isAccepted()) {
            return;
        }

        $retry   = (string) max(1, $limit->getRetryAfter()->getTimestamp() - $this->now()->getTimestamp());
        $headers = ['Retry-After' => $retry];
        if (!$audit) {
            throw new YopassClientApiException(Response::HTTP_TOO_MANY_REQUESTS, 'rate_limited', $headers);
        }
        $this->deny($request, Response::HTTP_TOO_MANY_REQUESTS, 'rate_limited', $principal, $ipPrefix, $headers);
    }

    /**
     * The limiter key of an IP: the address for IPv4, its /64 for IPv6.
     */
    private function ipKey(?string $ip): string
    {
        if ($ip === null || filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return 'unknown';
        }

        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false ? $ip : IpUtils::anonymize($ip, 0, 8);
    }

    /**
     * @param array<string, string> $headers
     * @param array<string, scalar> $extra
     *
     * @throws YopassClientApiException always
     */
    private function deny(Request $request, int $status, string $error, ?YopassClientPrincipal $principal, ?string $ipPrefix, array $headers = [], array $extra = [], ?string $reason = null): never
    {
        $route = $request->attributes->get('_route');
        $this->events?->dispatch(
            new YopassClientApiDeniedEvent($reason ?? $error, $principal?->tokenId, $principal?->userId, $ipPrefix, is_string($route) ? $route : ''),
            YopassEvents::CLIENT_API_DENIED,
        );

        throw new YopassClientApiException($status, $error, $headers, $extra);
    }

    private function now(): DateTimeImmutable
    {
        return $this->clock->now();
    }
}
