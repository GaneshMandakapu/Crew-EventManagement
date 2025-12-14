<?php

declare(strict_types=1);

namespace Crew\EventShiftManager\Application\Service;

use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Crew\EventShiftManager\Domain\Entity\User;

/**
 * Service for handling role-based permissions
 */
class PermissionService
{
    public function __construct(
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly TokenStorageInterface $tokenStorage
    ) {
    }

    public function getCurrentUser(): ?User
    {
        $token = $this->tokenStorage->getToken();
        if (!$token) {
            return null;
        }

        $user = $token->getUser();
        return $user instanceof User ? $user : null;
    }

    public function canManageEvents(): bool
    {
        return $this->authorizationChecker->isGranted(User::ROLE_EVENT_MANAGER)
            || $this->authorizationChecker->isGranted(User::ROLE_ADMIN);
    }

    public function canManageCrew(): bool
    {
        return $this->authorizationChecker->isGranted(User::ROLE_CREW_MANAGER)
            || $this->authorizationChecker->isGranted(User::ROLE_ADMIN);
    }

    public function canViewAuditLog(): bool
    {
        return $this->authorizationChecker->isGranted(User::ROLE_ADMIN);
    }

    public function canManageUsers(): bool
    {
        return $this->authorizationChecker->isGranted(User::ROLE_ADMIN);
    }

    public function ensureCanManageEvents(): void
    {
        if (!$this->canManageEvents()) {
            throw new AccessDeniedException('You do not have permission to manage events.');
        }
    }

    public function ensureCanManageCrew(): void
    {
        if (!$this->canManageCrew()) {
            throw new AccessDeniedException('You do not have permission to manage crew assignments.');
        }
    }

    public function ensureCanViewAuditLog(): void
    {
        if (!$this->canViewAuditLog()) {
            throw new AccessDeniedException('You do not have permission to view audit logs.');
        }
    }

    public function ensureCanManageUsers(): void
    {
        if (!$this->canManageUsers()) {
            throw new AccessDeniedException('You do not have permission to manage users.');
        }
    }
}
