<?php

declare(strict_types=1);

namespace Crew\EventShiftManager\Tests\Domain\Service;

use Crew\EventShiftManager\Domain\Entity\Assignment;
use Crew\EventShiftManager\Domain\Entity\Event;
use Crew\EventShiftManager\Domain\Entity\Shift;
use Crew\EventShiftManager\Domain\Service\AssignmentCapacityChecker;
use PHPUnit\Framework\TestCase;

class AssignmentCapacityCheckerTest extends TestCase
{
    private AssignmentCapacityChecker $capacityChecker;

    protected function setUp(): void
    {
        $this->capacityChecker = new AssignmentCapacityChecker();
    }

    public function testEnsureCapacityThrowsExceptionWhenShiftIsFull(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/has reached maximum capacity/');

        $shift = new Shift(
            new \DateTime('2025-12-15 10:00:00'),
            new \DateTime('2025-12-15 18:00:00'),
            2 // Only 2 crew members allowed
        );

        // Add 2 assignments (full capacity)
        $shift->addAssignment(new Assignment('John Doe'));
        $shift->addAssignment(new Assignment('Jane Smith'));

        // This should throw
        $this->capacityChecker->ensureCapacity($shift);
    }

    public function testEnsureCapacitySucceedsWhenShiftHasAvailableSpace(): void
    {
        $shift = new Shift(
            new \DateTime('2025-12-15 10:00:00'),
            new \DateTime('2025-12-15 18:00:00'),
            3 // 3 crew members allowed
        );

        // Add 1 assignment (2 spots remaining)
        $shift->addAssignment(new Assignment('John Doe'));

        // Should not throw
        $this->capacityChecker->ensureCapacity($shift);
        $this->assertTrue(true);
    }

    public function testHasAvailableCapacityReturnsTrueWhenSpaceAvailable(): void
    {
        $shift = new Shift(
            new \DateTime('2025-12-15 10:00:00'),
            new \DateTime('2025-12-15 18:00:00'),
            5
        );

        $shift->addAssignment(new Assignment('John Doe'));
        $shift->addAssignment(new Assignment('Jane Smith'));

        $this->assertTrue($this->capacityChecker->hasAvailableCapacity($shift));
    }

    public function testHasAvailableCapacityReturnsFalseWhenShiftIsFull(): void
    {
        $shift = new Shift(
            new \DateTime('2025-12-15 10:00:00'),
            new \DateTime('2025-12-15 18:00:00'),
            2
        );

        $shift->addAssignment(new Assignment('John Doe'));
        $shift->addAssignment(new Assignment('Jane Smith'));

        $this->assertFalse($this->capacityChecker->hasAvailableCapacity($shift));
    }

    public function testGetRemainingCapacityReturnsCorrectCount(): void
    {
        $shift = new Shift(
            new \DateTime('2025-12-15 10:00:00'),
            new \DateTime('2025-12-15 18:00:00'),
            5
        );

        $this->assertEquals(5, $this->capacityChecker->getRemainingCapacity($shift));

        $shift->addAssignment(new Assignment('John Doe'));
        $this->assertEquals(4, $this->capacityChecker->getRemainingCapacity($shift));

        $shift->addAssignment(new Assignment('Jane Smith'));
        $this->assertEquals(3, $this->capacityChecker->getRemainingCapacity($shift));
    }

    public function testValidateAssignmentThrowsExceptionForArchivedEvent(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Cannot modify assignments for archived events');

        $event = new Event(
            'Test Event',
            new \DateTime('2025-12-20 00:00:00'),
            new \DateTime('2025-12-22 23:59:59'),
            Event::STATUS_ARCHIVED
        );

        $shift = new Shift(
            new \DateTime('2025-12-21 10:00:00'),
            new \DateTime('2025-12-21 18:00:00'),
            5
        );
        $event->addShift($shift);

        $assignment = new Assignment('John Doe');

        $this->capacityChecker->validateAssignment($shift, $assignment);
    }

    public function testValidateAssignmentThrowsExceptionWhenCapacityExceeded(): void
    {
        $this->expectException(\RuntimeException::class);
        
        $event = new Event(
            'Test Event',
            new \DateTime('2025-12-20 00:00:00'),
            new \DateTime('2025-12-22 23:59:59'),
            Event::STATUS_ACTIVE
        );

        $shift = new Shift(
            new \DateTime('2025-12-21 10:00:00'),
            new \DateTime('2025-12-21 18:00:00'),
            1 // Only 1 crew member allowed
        );
        $event->addShift($shift);
        
        // Fill capacity
        $shift->addAssignment(new Assignment('John Doe'));

        // Try to add another
        $assignment = new Assignment('Jane Smith');
        $this->capacityChecker->validateAssignment($shift, $assignment);
    }

    public function testValidateAssignmentSucceedsForValidAssignment(): void
    {
        $event = new Event(
            'Test Event',
            new \DateTime('2025-12-20 00:00:00'),
            new \DateTime('2025-12-22 23:59:59'),
            Event::STATUS_ACTIVE
        );

        $shift = new Shift(
            new \DateTime('2025-12-21 10:00:00'),
            new \DateTime('2025-12-21 18:00:00'),
            5
        );
        $event->addShift($shift);

        $assignment = new Assignment('John Doe');

        // Should not throw
        $this->capacityChecker->validateAssignment($shift, $assignment);
        $this->assertTrue(true);
    }
}
