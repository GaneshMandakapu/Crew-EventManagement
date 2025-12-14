<?php

declare(strict_types=1);

namespace Crew\EventShiftManager\Application\Service;

use Crew\EventShiftManager\Domain\Entity\Notification;
use Crew\EventShiftManager\Domain\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Service for managing notifications and real-time updates
 */
class NotificationService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager
    ) {
    }

    public function notify(
        User $user,
        string $type,
        string $title,
        string $message,
        ?array $metadata = null
    ): Notification {
        $notification = new Notification($user, $type, $title, $message);
        
        if ($metadata) {
            $notification->setMetadata($metadata);
        }

        $this->entityManager->persist($notification);
        $this->entityManager->flush();

        return $notification;
    }

    public function notifyAssignmentCreated(User $user, string $eventName, string $shiftTime, string $crewMember): void
    {
        $this->notify(
            $user,
            Notification::TYPE_ASSIGNMENT_CREATED,
            'New Assignment Created',
            sprintf('%s has been assigned to %s (%s)', $crewMember, $eventName, $shiftTime),
            [
                'event_name' => $eventName,
                'shift_time' => $shiftTime,
                'crew_member' => $crewMember,
            ]
        );
    }

    public function notifyAssignmentConfirmed(User $user, string $eventName, string $crewMember): void
    {
        $this->notify(
            $user,
            Notification::TYPE_ASSIGNMENT_CONFIRMED,
            'Assignment Confirmed',
            sprintf('%s confirmed their assignment for %s', $crewMember, $eventName),
            [
                'event_name' => $eventName,
                'crew_member' => $crewMember,
            ]
        );
    }

    public function notifyShiftFull(User $user, string $eventName, string $shiftTime): void
    {
        $this->notify(
            $user,
            Notification::TYPE_SHIFT_FULL,
            'Shift Reached Capacity',
            sprintf('Shift %s for %s is now full', $shiftTime, $eventName),
            [
                'event_name' => $eventName,
                'shift_time' => $shiftTime,
            ]
        );
    }

    public function notifyCapacityWarning(User $user, string $eventName, string $shiftTime, int $remaining): void
    {
        $this->notify(
            $user,
            Notification::TYPE_CAPACITY_WARNING,
            'Capacity Warning',
            sprintf('Only %d spot%s remaining for %s (%s)', $remaining, $remaining !== 1 ? 's' : '', $eventName, $shiftTime),
            [
                'event_name' => $eventName,
                'shift_time' => $shiftTime,
                'remaining' => $remaining,
            ]
        );
    }

    public function getUnreadNotifications(User $user, int $limit = 20): array
    {
        return $this->entityManager->getRepository(Notification::class)
            ->createQueryBuilder('n')
            ->where('n.user = :user')
            ->andWhere('n.isRead = :isRead')
            ->setParameter('user', $user)
            ->setParameter('isRead', false)
            ->orderBy('n.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function getUnreadCount(User $user): int
    {
        return (int) $this->entityManager->getRepository(Notification::class)
            ->createQueryBuilder('n')
            ->select('COUNT(n.id)')
            ->where('n.user = :user')
            ->andWhere('n.isRead = :isRead')
            ->setParameter('user', $user)
            ->setParameter('isRead', false)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function markAsRead(Notification $notification): void
    {
        $notification->markAsRead();
        $this->entityManager->flush();
    }

    public function markAllAsRead(User $user): void
    {
        $this->entityManager->createQueryBuilder()
            ->update(Notification::class, 'n')
            ->set('n.isRead', ':isRead')
            ->set('n.readAt', ':readAt')
            ->where('n.user = :user')
            ->andWhere('n.isRead = :notRead')
            ->setParameter('isRead', true)
            ->setParameter('readAt', new \DateTime())
            ->setParameter('user', $user)
            ->setParameter('notRead', false)
            ->getQuery()
            ->execute();
    }
}
