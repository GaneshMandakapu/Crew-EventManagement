<?php

declare(strict_types=1);

namespace Crew\EventShiftManager\Tests\Domain\Service;

use Crew\EventShiftManager\Domain\Entity\Event;
use Crew\EventShiftManager\Domain\Entity\Shift;
use Crew\EventShiftManager\Domain\Service\ShiftValidator;
use PHPUnit\Framework\TestCase;

class ShiftValidatorTest extends TestCase
{
    private ShiftValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new ShiftValidator();
    }

    public function testValidateTimeRangeThrowsExceptionWhenEndTimeBeforeStartTime(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Shift end time must be after start time');

        $startTime = new \DateTime('2025-12-15 10:00:00');
        $endTime = new \DateTime('2025-12-15 09:00:00'); // Before start time

        $shift = new Shift($startTime, $endTime, 5);
        $this->validator->validateTimeRange($shift);
    }

    public function testValidateTimeRangeThrowsExceptionWhenEndTimeEqualsStartTime(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Shift end time must be after start time');

        $time = new \DateTime('2025-12-15 10:00:00');

        $shift = new Shift($time, clone $time, 5);
        $this->validator->validateTimeRange($shift);
    }

    public function testValidateTimeRangeSucceedsWithValidTimeRange(): void
    {
        $startTime = new \DateTime('2025-12-15 10:00:00');
        $endTime = new \DateTime('2025-12-15 18:00:00');

        $shift = new Shift($startTime, $endTime, 5);
        
        // Should not throw
        $this->validator->validateTimeRange($shift);
        $this->assertTrue(true); // Assertion to confirm test runs
    }

    public function testValidateShiftWithinEventThrowsExceptionWhenShiftStartsBeforeEvent(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Shift cannot start before event start date');

        $event = new Event(
            'Test Event',
            new \DateTime('2025-12-20 00:00:00'),
            new \DateTime('2025-12-22 23:59:59')
        );

        $shift = new Shift(
            new \DateTime('2025-12-19 10:00:00'), // Before event start
            new \DateTime('2025-12-19 18:00:00'),
            5
        );
        $event->addShift($shift);

        $this->validator->validateShiftWithinEvent($shift);
    }

    public function testValidateShiftWithinEventThrowsExceptionWhenShiftEndsAfterEvent(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Shift cannot end after event end date');

        $event = new Event(
            'Test Event',
            new \DateTime('2025-12-20 00:00:00'),
            new \DateTime('2025-12-22 23:59:59')
        );

        $shift = new Shift(
            new \DateTime('2025-12-22 10:00:00'),
            new \DateTime('2025-12-23 18:00:00'), // After event end
            5
        );
        $event->addShift($shift);

        $this->validator->validateShiftWithinEvent($shift);
    }

    public function testValidateShiftWithinEventSucceedsWithValidShift(): void
    {
        $event = new Event(
            'Test Event',
            new \DateTime('2025-12-20 00:00:00'),
            new \DateTime('2025-12-22 23:59:59')
        );

        $shift = new Shift(
            new \DateTime('2025-12-21 10:00:00'),
            new \DateTime('2025-12-21 18:00:00'),
            5
        );
        $event->addShift($shift);

        // Should not throw
        $this->validator->validateShiftWithinEvent($shift);
        $this->assertTrue(true);
    }
}
