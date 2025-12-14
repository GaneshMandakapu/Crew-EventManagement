<?php

declare(strict_types=1);

namespace Crew\EventShiftManager\Infrastructure\Webhook;

use Crew\EventShiftManager\Domain\Entity\Assignment;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Sends webhook notifications when assignments are created
 */
class AssignmentWebhookNotifier
{
    private const WEBHOOK_URL = 'https://webhook.site/your-webhook-id'; // Configure via env in production

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly LoggerInterface $logger
    ) {
    }

    public function notifyAssignmentCreated(Assignment $assignment): void
    {
        try {
            $payload = $this->buildPayload($assignment);
            
            $response = $this->httpClient->request('POST', self::WEBHOOK_URL, [
                'json' => $payload,
                'timeout' => 5,
            ]);

            $statusCode = $response->getStatusCode();
            
            if ($statusCode >= 200 && $statusCode < 300) {
                $this->logger->info('Assignment webhook sent successfully', [
                    'assignment_id' => $assignment->getId(),
                    'status_code' => $statusCode,
                ]);
            } else {
                $this->logger->warning('Assignment webhook returned non-2xx status', [
                    'assignment_id' => $assignment->getId(),
                    'status_code' => $statusCode,
                ]);
            }
        } catch (\Throwable $e) {
            // Log failure but don't throw - webhook is a side effect, not critical
            $this->logger->error('Failed to send assignment webhook', [
                'assignment_id' => $assignment->getId(),
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function buildPayload(Assignment $assignment): array
    {
        $shift = $assignment->getShift();
        $event = $shift?->getEvent();

        return [
            'event' => 'assignment.created',
            'timestamp' => (new \DateTime())->format(\DateTime::ATOM),
            'data' => [
                'assignment_id' => $assignment->getId(),
                'crew_member_name' => $assignment->getCrewMemberName(),
                'status' => $assignment->getStatus(),
                'shift' => [
                    'id' => $shift?->getId(),
                    'start_time' => $shift?->getStartTime()->format(\DateTime::ATOM),
                    'end_time' => $shift?->getEndTime()->format(\DateTime::ATOM),
                    'required_crew' => $shift?->getRequiredCrew(),
                ],
                'event' => [
                    'id' => $event?->getId(),
                    'name' => $event?->getName(),
                ],
            ],
        ];
    }
}
