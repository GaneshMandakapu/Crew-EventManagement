<?php

declare(strict_types=1);

namespace Crew\EventShiftManager\Domain\Service;

use Crew\EventShiftManager\Domain\Entity\Shift;

/**
 * Domain service to validate shift time constraints
 */
class ShiftValidator
{
    /**
     * Validates that shift end time is after start time
     *
     * @throws \InvalidArgumentException
     */
    public function validateTimeRange(Shift $shift): void
    {
        if ($shift->getEndTime() <= $shift->getStartTime()) {
            throw new \InvalidArgumentException(
                'Shift end time must be after start time'
            );
        }
    }

    /**
     * Validates that shift belongs to an event and falls within event date range
     *
     * @throws \InvalidArgumentException
     */
    public function validateShiftWithinEvent(Shift $shift): void
    {
        $event = $shift->getEvent();
        
        if ($event === null) {
            throw new \InvalidArgumentException('Shift must belong to an event');
        }

        if ($shift->getStartTime() < $event->getStartDate()) {
            throw new \InvalidArgumentException(
                'Shift cannot start before event start date'
            );
        }

        if ($shift->getEndTime() > $event->getEndDate()) {
            throw new \InvalidArgumentException(
                'Shift cannot end after event end date'
            );
        }
    }
}
