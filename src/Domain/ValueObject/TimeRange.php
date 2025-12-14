<?php

declare(strict_types=1);

namespace Crew\EventShiftManager\Domain\ValueObject;

final class TimeRange
{
    private \DateTimeInterface $startTime;
    private \DateTimeInterface $endTime;

    public function __construct(\DateTimeInterface $startTime, \DateTimeInterface $endTime)
    {
        if ($endTime <= $startTime) {
            throw new \InvalidArgumentException('End time must be after start time');
        }

        $this->startTime = $startTime;
        $this->endTime = $endTime;
    }

    public function getStartTime(): \DateTimeInterface
    {
        return $this->startTime;
    }

    public function getEndTime(): \DateTimeInterface
    {
        return $this->endTime;
    }

    public function getDurationInHours(): float
    {
        $diff = $this->endTime->getTimestamp() - $this->startTime->getTimestamp();
        return $diff / 3600;
    }

    public function overlaps(self $other): bool
    {
        return $this->startTime < $other->endTime && $other->startTime < $this->endTime;
    }
}
