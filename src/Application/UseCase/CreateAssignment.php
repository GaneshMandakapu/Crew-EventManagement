<?php

declare(strict_types=1);

namespace Crew\EventShiftManager\Application\UseCase;

use Crew\EventShiftManager\Domain\Entity\Assignment;
use Crew\EventShiftManager\Domain\Entity\Shift;
use Crew\EventShiftManager\Domain\Service\AssignmentCapacityChecker;
use Crew\EventShiftManager\Infrastructure\Webhook\AssignmentWebhookNotifier;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Use case: Create a new crew assignment for a shift
 */
class CreateAssignment
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly AssignmentCapacityChecker $capacityChecker,
        private readonly AssignmentWebhookNotifier $webhookNotifier
    ) {
    }

    /**
     * @throws \RuntimeException if capacity exceeded or event is archived
     */
    public function execute(Shift $shift, string $crewMemberName, string $status = Assignment::STATUS_PLANNED): Assignment
    {
        // Validate business rules
        $this->capacityChecker->validateAssignment($shift, new Assignment($crewMemberName));

        // Create assignment
        $assignment = new Assignment($crewMemberName, $status);
        $shift->addAssignment($assignment);

        // Persist
        $this->entityManager->persist($assignment);
        $this->entityManager->flush();

        // Send webhook notification
        $this->webhookNotifier->notifyAssignmentCreated($assignment);

        return $assignment;
    }
}
