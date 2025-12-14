<?php

declare(strict_types=1);

namespace Crew\EventShiftManager\Application\UseCase;

use Crew\EventShiftManager\Application\Service\AuditLogger;
use Crew\EventShiftManager\Application\Service\NotificationService;
use Crew\EventShiftManager\Application\Service\PermissionService;
use Crew\EventShiftManager\Domain\Entity\Assignment;
use Crew\EventShiftManager\Domain\Entity\Shift;
use Crew\EventShiftManager\Domain\Entity\User;
use Crew\EventShiftManager\Domain\Service\AssignmentCapacityChecker;
use Crew\EventShiftManager\Infrastructure\Webhook\AssignmentWebhookNotifier;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Use case: Create assignment with notifications, audit logging, and permissions
 */
class CreateAssignmentEnhanced
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly AssignmentCapacityChecker $capacityChecker,
        private readonly AssignmentWebhookNotifier $webhookNotifier,
        private readonly AuditLogger $auditLogger,
        private readonly NotificationService $notificationService,
        private readonly PermissionService $permissionService
    ) {
    }

    /**
     * @throws \RuntimeException if capacity exceeded or event is archived
     * @throws \Symfony\Component\Security\Core\Exception\AccessDeniedException if user lacks permission
     */
    public function execute(Shift $shift, string $crewMemberName, string $status = Assignment::STATUS_PLANNED): Assignment
    {
        // Check permissions
        $this->permissionService->ensureCanManageCrew();

        // Validate business rules
        $this->capacityChecker->validateAssignment($shift, new Assignment($crewMemberName));

        // Create assignment
        $assignment = new Assignment($crewMemberName, $status);
        $shift->addAssignment($assignment);

        // Persist
        $this->entityManager->persist($assignment);
        $this->entityManager->flush();

        $currentUser = $this->permissionService->getCurrentUser();
        $event = $shift->getEvent();

        // Log the action
        $this->auditLogger->logCreate(
            'Assignment',
            $assignment->getId(),
            [
                'shift_id' => $shift->getId(),
                'event_name' => $event->getName(),
                'crew_member' => $crewMemberName,
                'status' => $status,
            ],
            $currentUser
        );

        // Send webhook notification
        $this->webhookNotifier->notifyAssignmentCreated($assignment);

        // Send in-app notifications to event managers
        $this->notifyEventManagers($shift, $crewMemberName);

        // Check capacity and send warnings
        $remaining = $shift->getRequiredCrew() - count($shift->getAssignments());
        if ($remaining > 0 && $remaining <= 2) {
            $this->notifyCapacityWarning($shift, $remaining);
        } elseif ($remaining === 0) {
            $this->notifyShiftFull($shift);
        }

        return $assignment;
    }

    private function notifyEventManagers(Shift $shift, string $crewMember): void
    {
        $event = $shift->getEvent();
        $shiftTime = sprintf(
            '%s - %s',
            $shift->getStartTime()->format('H:i'),
            $shift->getEndTime()->format('H:i')
        );

        // Find all event managers
        $eventManagers = $this->entityManager->getRepository(User::class)
            ->createQueryBuilder('u')
            ->where('u.roles LIKE :role OR u.roles LIKE :admin')
            ->setParameter('role', '%ROLE_EVENT_MANAGER%')
            ->setParameter('admin', '%ROLE_ADMIN%')
            ->getQuery()
            ->getResult();

        foreach ($eventManagers as $manager) {
            $this->notificationService->notifyAssignmentCreated(
                $manager,
                $event->getName(),
                $shiftTime,
                $crewMember
            );
        }
    }

    private function notifyCapacityWarning(Shift $shift, int $remaining): void
    {
        $event = $shift->getEvent();
        $shiftTime = sprintf(
            '%s - %s',
            $shift->getStartTime()->format('H:i'),
            $shift->getEndTime()->format('H:i')
        );

        $eventManagers = $this->getEventManagers();

        foreach ($eventManagers as $manager) {
            $this->notificationService->notifyCapacityWarning(
                $manager,
                $event->getName(),
                $shiftTime,
                $remaining
            );
        }
    }

    private function notifyShiftFull(Shift $shift): void
    {
        $event = $shift->getEvent();
        $shiftTime = sprintf(
            '%s - %s',
            $shift->getStartTime()->format('H:i'),
            $shift->getEndTime()->format('H:i')
        );

        $eventManagers = $this->getEventManagers();

        foreach ($eventManagers as $manager) {
            $this->notificationService->notifyShiftFull(
                $manager,
                $event->getName(),
                $shiftTime
            );
        }
    }

    private function getEventManagers(): array
    {
        return $this->entityManager->getRepository(User::class)
            ->createQueryBuilder('u')
            ->where('u.roles LIKE :role OR u.roles LIKE :admin')
            ->setParameter('role', '%ROLE_EVENT_MANAGER%')
            ->setParameter('admin', '%ROLE_ADMIN%')
            ->getQuery()
            ->getResult();
    }
}
