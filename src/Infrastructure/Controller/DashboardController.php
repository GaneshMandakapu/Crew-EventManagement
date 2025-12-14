<?php

declare(strict_types=1);

namespace Crew\EventShiftManager\Infrastructure\Controller;

use Crew\EventShiftManager\Application\Service\NotificationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Dashboard controller with real-time notifications
 */
#[Route('/dashboard')]
class DashboardController extends AbstractController
{
    public function __construct(
        private readonly NotificationService $notificationService
    ) {
    }

    #[Route('', name: 'app_dashboard')]
    public function index(): Response
    {
        $user = $this->getUser();
        $unreadNotifications = $this->notificationService->getUnreadNotifications($user);

        return $this->render('@CrewEventShiftManager/dashboard/index.html.twig', [
            'notifications' => $unreadNotifications,
        ]);
    }

    #[Route('/notifications', name: 'app_notifications')]
    public function notifications(): Response
    {
        $user = $this->getUser();
        $notifications = $this->notificationService->getUnreadNotifications($user, 50);

        return $this->render('@CrewEventShiftManager/dashboard/notifications.html.twig', [
            'notifications' => $notifications,
        ]);
    }

    #[Route('/notifications/unread-count', name: 'app_notifications_count')]
    public function notificationsCount(): JsonResponse
    {
        $user = $this->getUser();
        $count = $this->notificationService->getUnreadCount($user);

        return new JsonResponse(['count' => $count]);
    }

    #[Route('/notifications/{id}/mark-read', name: 'app_notifications_mark_read', methods: ['POST'])]
    public function markNotificationRead(int $id): JsonResponse
    {
        $notification = $this->notificationService->getEntityManager()
            ->getRepository(\Crew\EventShiftManager\Domain\Entity\Notification::class)
            ->find($id);

        if (!$notification || $notification->getUser() !== $this->getUser()) {
            return new JsonResponse(['error' => 'Notification not found'], 404);
        }

        $this->notificationService->markAsRead($notification);

        return new JsonResponse(['success' => true]);
    }
}
