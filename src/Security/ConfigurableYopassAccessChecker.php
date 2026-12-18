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
 * 2.5.0 (Q-YC-7): when the security token holds no user (the stateless client API), it decides on the roles of the
 * {@see UserRef} it is given, as the principal resolver reported them (no role hierarchy). The web is unchanged.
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
        // Q-YC-7: without a user in the security token, the given reference's own roles decide.
        $byReference = $user instanceof UserRef && !$this->security->getUser() instanceof UserInterface;
        foreach ($roles as $role) {
            if ($byReference ? $user->hasRole($role) : $this->security->isGranted($role)) {
                return true;
            }
        }

        return false;
    }
}
