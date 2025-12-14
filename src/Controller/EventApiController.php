<?php

declare(strict_types=1);

namespace Crew\EventShiftManager\Controller;

use Crew\EventShiftManager\Application\UseCase\CreateAssignment;
use Crew\EventShiftManager\Application\UseCase\CreateShift;
use Crew\EventShiftManager\Domain\Entity\Event;
use Crew\EventShiftManager\Domain\Entity\Shift;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Example controller demonstrating API usage
 * Not required for Contao backend, but shows how the use cases can be exposed
 */
#[Route('/api/events', name: 'api_events_')]
class EventApiController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly CreateShift $createShift,
        private readonly CreateAssignment $createAssignment
    ) {
    }

    #[Route('/{id}/shifts', name: 'create_shift', methods: ['POST'])]
    public function createShift(int $id, Request $request): JsonResponse
    {
        try {
            $event = $this->entityManager->getRepository(Event::class)->find($id);
            
            if (!$event) {
                return $this->json(['error' => 'Event not found'], Response::HTTP_NOT_FOUND);
            }

            $data = json_decode($request->getContent(), true);

            $shift = $this->createShift->execute(
                event: $event,
                startTime: new \DateTime($data['start_time']),
                endTime: new \DateTime($data['end_time']),
                requiredCrew: (int) $data['required_crew']
            );

            return $this->json([
                'id' => $shift->getId(),
                'start_time' => $shift->getStartTime()->format(\DateTime::ATOM),
                'end_time' => $shift->getEndTime()->format(\DateTime::ATOM),
                'required_crew' => $shift->getRequiredCrew(),
            ], Response::HTTP_CREATED);
        } catch (\InvalidArgumentException | \RuntimeException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/shifts/{id}/assignments', name: 'create_assignment', methods: ['POST'])]
    public function createAssignment(int $id, Request $request): JsonResponse
    {
        try {
            $shift = $this->entityManager->getRepository(Shift::class)->find($id);
            
            if (!$shift) {
                return $this->json(['error' => 'Shift not found'], Response::HTTP_NOT_FOUND);
            }

            $data = json_decode($request->getContent(), true);

            $assignment = $this->createAssignment->execute(
                shift: $shift,
                crewMemberName: $data['crew_member_name'],
                status: $data['status'] ?? 'planned'
            );

            return $this->json([
                'id' => $assignment->getId(),
                'crew_member_name' => $assignment->getCrewMemberName(),
                'status' => $assignment->getStatus(),
            ], Response::HTTP_CREATED);
        } catch (\RuntimeException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }
    }
}
