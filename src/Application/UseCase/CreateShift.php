<?php

declare(strict_types=1);

namespace Crew\EventShiftManager\Application\UseCase;

use Crew\EventShiftManager\Domain\Entity\Event;
use Crew\EventShiftManager\Domain\Entity\Shift;
use Crew\EventShiftManager\Domain\Service\EventGuard;
use Crew\EventShiftManager\Domain\Service\ShiftValidator;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Use case: Create a new shift for an event
 */
class CreateShift
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ShiftValidator $shiftValidator,
        private readonly EventGuard $eventGuard
    ) {
    }

    /**
     * @throws \RuntimeException if event is archived
     * @throws \InvalidArgumentException if time range is invalid
     */
    public function execute(
        Event $event,
        \DateTimeInterface $startTime,
        \DateTimeInterface $endTime,
        int $requiredCrew
    ): Shift {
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

        return $shift;
    }
}
