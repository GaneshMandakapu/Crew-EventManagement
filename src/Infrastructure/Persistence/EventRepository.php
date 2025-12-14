<?php

declare(strict_types=1);

namespace Crew\EventShiftManager\Infrastructure\Persistence;

use Crew\EventShiftManager\Domain\Entity\Event;
use Doctrine\ORM\EntityRepository;

/**
 * @extends EntityRepository<Event>
 */
class EventRepository extends EntityRepository
{
    /**
     * @return Event[]
     */
    public function findActiveEvents(): array
    {
        return $this->createQueryBuilder('e')
            ->where('e.status = :status')
            ->setParameter('status', Event::STATUS_ACTIVE)
            ->orderBy('e.startDate', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Event[]
     */
    public function findUpcomingEvents(\DateTimeInterface $from = null): array
    {
        $qb = $this->createQueryBuilder('e')
            ->where('e.status != :archived')
            ->setParameter('archived', Event::STATUS_ARCHIVED);

        if ($from !== null) {
            $qb->andWhere('e.startDate >= :from')
                ->setParameter('from', $from);
        }

        return $qb->orderBy('e.startDate', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
