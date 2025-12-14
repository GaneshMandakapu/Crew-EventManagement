<?php

declare(strict_types=1);

namespace Crew\EventShiftManager\Domain\Service;

use Crew\EventShiftManager\Domain\Entity\Event;

/**
 * Domain service to enforce event immutability rules
 */
class EventGuard
{
    /**
     * Ensures event is not archived before allowing modifications
     *
     * @throws \RuntimeException
     */
    public function ensureNotArchived(Event $event): void
    {
        if ($event->isArchived()) {
            throw new \RuntimeException(
                sprintf('Event "%s" is archived and cannot be modified', $event->getName())
            );
        }
    }

    /**
     * Validates event date range
     *
     * @throws \InvalidArgumentException
     */
    public function validateDateRange(Event $event): void
    {
        if ($event->getEndDate() <= $event->getStartDate()) {
            throw new \InvalidArgumentException(
                'Event end date must be after start date'
            );
        }
    }
}
