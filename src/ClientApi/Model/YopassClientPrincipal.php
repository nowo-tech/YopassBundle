<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\ClientApi\Model;

use InvalidArgumentException;
use Nowo\YopassBundle\ClientApi\Contract\YopassClientPrincipalResolverInterface;
use Nowo\YopassBundle\Creator\CreatorId;
use Nowo\YopassBundle\Security\UserRef;

use function array_values;
use function preg_match;

/**
 * The person and device behind a client API bearer token (2.5.0, FR-YC-011), as the host's
 * {@see YopassClientPrincipalResolverInterface} validated it for this request.
 * Framework-free (REQ-ARCH-001 rule 3): scalars only.
 *
 * - `userId`: the person, as a share creator id ({@see CreatorId} rules);
 * - `tokenId`: a stable, non-secret id of the token (never the token): keys the budgets, the idempotency store and the
 *   audit events;
 * - `canRead`, `canWrite`: the host's scopes mapped to the two flags of the API;
 * - `channel`: the client family for audits (e.g. `desktop`);
 * - `contextKey`: the tenant the token is bound to, or null;
 * - `identifier`, `roles`: optional, fill the {@see UserRef} handed to the access policy (Q-YC-7).
 */
final readonly class YopassClientPrincipal
{
    /** A token id: 1–128 characters, alphanumeric first. */
    public const TOKEN_ID_PATTERN = '/^[A-Za-z0-9][A-Za-z0-9._:-]{0,127}$/D';

    /** A channel name: lower-case, 1–32 characters. */
    public const CHANNEL_PATTERN = '/^[a-z][a-z0-9._-]{0,31}$/D';

    /** A context key: 1–128 characters of `[A-Za-z0-9._:-]`, alphanumeric first. */
    public const CONTEXT_PATTERN = '/^[A-Za-z0-9][A-Za-z0-9._:-]{0,127}$/D';

    /** @var list<string> */
    public array $roles;

    /**
     * @param array<string> $roles
     *
     * @throws InvalidArgumentException when an id, the channel or the context key breaks its rule
     */
    public function __construct(
        public string $userId,
        public string $tokenId,
        public bool $canRead,
        public bool $canWrite,
        public string $channel,
        public ?string $contextKey = null,
        public string $identifier = '',
        array $roles = [],
    ) {
        if (!CreatorId::isUsable($userId)) {
            throw new InvalidArgumentException('A client principal needs a usable user id (creator id rules).');
        }
        if (preg_match(self::TOKEN_ID_PATTERN, $tokenId) !== 1) {
            throw new InvalidArgumentException('A client principal token id must match ' . self::TOKEN_ID_PATTERN . '.');
        }
        if (preg_match(self::CHANNEL_PATTERN, $channel) !== 1) {
            throw new InvalidArgumentException('A client principal channel must match ' . self::CHANNEL_PATTERN . '.');
        }
        if ($contextKey !== null && preg_match(self::CONTEXT_PATTERN, $contextKey) !== 1) {
            throw new InvalidArgumentException('A client principal context key must match ' . self::CONTEXT_PATTERN . '.');
        }
        $this->roles = array_values($roles);
    }

    /**
     * The reference handed to the access policy and the share access guard.
     */
    public function userRef(): UserRef
    {
        return new UserRef($this->userId, $this->identifier, $this->roles);
    }

    /**
     * The person as a share creator.
     */
    public function creatorId(): CreatorId
    {
        return new CreatorId($this->userId);
    }
}
