<?php

declare(strict_types=1);

namespace Crew\EventShiftManager\Tests\Domain\ValueObject;

use Crew\EventShiftManager\Domain\ValueObject\TimeRange;
use PHPUnit\Framework\TestCase;

class TimeRangeTest extends TestCase
{
    public function testConstructorThrowsExceptionWhenEndTimeBeforeStartTime(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('End time must be after start time');

        $startTime = new \DateTime('2025-12-15 10:00:00');
        $endTime = new \DateTime('2025-12-15 09:00:00');

        new TimeRange($startTime, $endTime);
    }

    public function testConstructorThrowsExceptionWhenEndTimeEqualsStartTime(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('End time must be after start time');

        $time = new \DateTime('2025-12-15 10:00:00');

        new TimeRange($time, clone $time);
    }

    public function testGetDurationInHoursReturnsCorrectValue(): void
    {
        $startTime = new \DateTime('2025-12-15 10:00:00');
        $endTime = new \DateTime('2025-12-15 18:00:00');

        $timeRange = new TimeRange($startTime, $endTime);

        $this->assertEquals(8.0, $timeRange->getDurationInHours());
    }

    public function testOverlapsReturnsTrueForOverlappingRanges(): void
    {
        $range1 = new TimeRange(
            new \DateTime('2025-12-15 10:00:00'),
            new \DateTime('2025-12-15 14:00:00')
        );

        $range2 = new TimeRange(
            new \DateTime('2025-12-15 12:00:00'),
            new \DateTime('2025-12-15 16:00:00')
        );

        $this->assertTrue($range1->overlaps($range2));
        $this->assertTrue($range2->overlaps($range1));
    }

    public function testOverlapsReturnsFalseForNonOverlappingRanges(): void
    {
        $range1 = new TimeRange(
            new \DateTime('2025-12-15 10:00:00'),
            new \DateTime('2025-12-15 12:00:00')
        );

        $range2 = new TimeRange(
            new \DateTime('2025-12-15 14:00:00'),
            new \DateTime('2025-12-15 16:00:00')
        );

        $this->assertFalse($range1->overlaps($range2));
        $this->assertFalse($range2->overlaps($range1));
    }
}
