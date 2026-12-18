<?php

declare(strict_types=1);

namespace Nowo\YopassBundle\Security;

use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Role-based default implementation of {@see YopassAccessPolicyInterface}: it decides on the roles of the current
 * security token (role hierarchy included), whatever user is passed. Deny by default: an empty role list grants
 * nothing.
 *
 * 2.5.0 (Q-YC-7, ZMT-M1): when it is given a {@see UserRef} that is not the security token's own user (the stateless
 * client API: no token, or a token left over from another request in a kept-alive worker), it decides on that
 * reference's roles, as the principal resolver reported them (no role hierarchy). The token decides only for its own
 * user (same id, and both ids or both identifiers): the web, which always passes the signed-in user, is unchanged.
 */
final readonly class ConfigurableYopassAccessChecker implements YopassAccessPolicyInterface
{
    /**
     * Creates the checker with the configured role lists (an empty list grants nothing).
     *
     * @param list<string> $adminRoles
     * @param list<string> $accessRoles
     * @param list<string> $createRoles
     * @param list<string> $listRoles
     * @param list<string> $revokeRoles
     */
    public function __construct(
        private Security $security,
        private array $adminRoles,
        private array $accessRoles,
        private array $createRoles,
        private array $listRoles,
        private array $revokeRoles,
    ) {
    }

    /**
     * Whether the current user may open the manage UI.
     */
    public function canAccess(?UserRef $user = null): bool
    {
        if ($this->isAdmin($user)) {
            return true;
        }

        return $this->hasAnyRole($this->accessRoles, $user);
    }

    /**
     * Whether the current user may create shares.
     */
    public function canCreate(?UserRef $user = null): bool
    {
        if ($this->isAdmin($user)) {
            return true;
        }

        return $this->hasAnyRole($this->createRoles, $user);
    }

    /**
     * Whether the current user may list shares.
     */
    public function canList(?UserRef $user = null): bool
    {
        if ($this->isAdmin($user)) {
            return true;
        }

        return $this->hasAnyRole($this->listRoles, $user);
    }

    /**
     * Whether the current user may revoke shares.
     */
    public function canRevoke(?UserRef $user = null): bool
    {
        if ($this->isAdmin($user)) {
            return true;
        }

        return $this->hasAnyRole($this->revokeRoles, $user);
    }

    private function isAdmin(?UserRef $user): bool
    {
        return $this->hasAnyRole($this->adminRoles, $user);
    }

    /**
     * @param list<string> $roles
     */
    private function hasAnyRole(array $roles, ?UserRef $user): bool
    {
        // Q-YC-7, ZMT-M1: a reference that is not the token's own user decides on its own roles, so a missing or stale
        // token (kept-alive worker, `security: false` firewall) never lends its roles to another person.
        $byReference = $user instanceof UserRef && !$this->isTokenUser($user);
        foreach ($roles as $role) {
            if ($byReference ? $user->hasRole($role) : $this->security->isGranted($role)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the security token holds the user the reference describes: same id, read the same way, and (2.5.1,
     * ZMT-v-L1) the same non-empty security identifier, so a stale token of another user class that shares the id
     * (`Admin#5` against principal `5`) never decides. When in doubt (no identifier on the reference) the reference's
     * own roles decide.
     */
    private function isTokenUser(UserRef $user): bool
    {
        $tokenUser = $this->security->getUser();
        $reference = $tokenUser instanceof UserInterface ? YopassAccessDecider::userRef($tokenUser) : null;

        return $reference instanceof UserRef
            && $reference->id === $user->id
            && $reference->idIsIdentifier === $user->idIsIdentifier
            && $user->identifier !== ''
            && $reference->identifier === $user->identifier;
    }
}
