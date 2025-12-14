<?php

declare(strict_types=1);

namespace Crew\EventShiftManager\Application\UseCase;

use Crew\EventShiftManager\Application\Service\AuditLogger;
use Crew\EventShiftManager\Application\Service\PermissionService;
use Crew\EventShiftManager\Domain\Entity\Event;
use Crew\EventShiftManager\Domain\Entity\Shift;
use Crew\EventShiftManager\Domain\Service\EventGuard;
use Crew\EventShiftManager\Domain\Service\ShiftValidator;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Use case: Create a new shift for an event with audit logging and permissions
 */
class CreateShiftEnhanced
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ShiftValidator $shiftValidator,
        private readonly EventGuard $eventGuard,
        private readonly AuditLogger $auditLogger,
        private readonly PermissionService $permissionService
    ) {
    }

    /**
     * @throws \RuntimeException if event is archived
     * @throws \InvalidArgumentException if time range is invalid
     * @throws \Symfony\Component\Security\Core\Exception\AccessDeniedException if user lacks permission
     */
    public function execute(
        Event $event,
        \DateTimeInterface $startTime,
        \DateTimeInterface $endTime,
        int $requiredCrew
    ): Shift {
        // Check permissions
        $this->permissionService->ensureCanManageEvents();

        // Ensure event is not archived
        $this->eventGuard->ensureNotArchived($event);

        // Create shift
        $shift = new Shift($startTime, $endTime, $requiredCrew);
        $event->addShift($shift);

        // Validate business rules
        $this->shiftValidator->validateTimeRange($shift);
        $this->shiftValidator->validateShiftWithinEvent($shift);

        // Persist
        $this->entityManager->persist($shift);
        $this->entityManager->flush();

        // Log the action
        $this->auditLogger->logCreate(
            'Shift',
            $shift->getId(),
            [
                'event_id' => $event->getId(),
                'event_name' => $event->getName(),
                'start_time' => $startTime->format('Y-m-d H:i:s'),
                'end_time' => $endTime->format('Y-m-d H:i:s'),
                'required_crew' => $requiredCrew,
            ],
            $this->permissionService->getCurrentUser()
        );

        return $shift;
    }
}
