<?php

declare(strict_types=1);

namespace Crew\EventShiftManager\Domain\Service;

use Crew\EventShiftManager\Domain\Entity\Assignment;
use Crew\EventShiftManager\Domain\Entity\Shift;

/**
 * Domain service to enforce assignment capacity rules
 */
class AssignmentCapacityChecker
{
    /**
     * Checks if a shift can accept a new assignment
     *
     * @throws \RuntimeException
     */
    public function ensureCapacity(Shift $shift): void
    {
        if ($shift->getAssignmentCount() >= $shift->getRequiredCrew()) {
            throw new \RuntimeException(
                sprintf(
                    'Shift #%d has reached maximum capacity (%d crew members)',
                    $shift->getId() ?? 0,
                    $shift->getRequiredCrew()
                )
            );
        }
    }

    /**
     * Checks if a shift has available capacity
     */
    public function hasAvailableCapacity(Shift $shift): bool
    {
        return $shift->getAssignmentCount() < $shift->getRequiredCrew();
    }

    /**
     * Gets remaining capacity for a shift
     */
    public function getRemainingCapacity(Shift $shift): int
    {
        $remaining = $shift->getRequiredCrew() - $shift->getAssignmentCount();
        return max(0, $remaining);
    }

    /**
     * Validates that assignment can be added to shift
     *
     * @throws \RuntimeException
     */
    public function validateAssignment(Shift $shift, Assignment $assignment): void
    {
        // Check if shift belongs to archived event
        $event = $shift->getEvent();
        if ($event !== null && $event->isArchived()) {
            throw new \RuntimeException('Cannot modify assignments for archived events');
        }

        // Check capacity
        if (!$assignment->getShift() || $assignment->getShift()->getId() !== $shift->getId()) {
            $this->ensureCapacity($shift);
        }
    }
}
