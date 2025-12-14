<?php

declare(strict_types=1);

namespace Crew\EventShiftManager\Application\Service;

use Crew\EventShiftManager\Domain\Entity\AuditLog;
use Crew\EventShiftManager\Domain\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Service for creating audit trail entries
 */
class AuditLogger
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly RequestStack $requestStack
    ) {
    }

    public function logCreate(string $entityType, int $entityId, array $values, ?User $user = null): void
    {
        $log = new AuditLog($entityType, $entityId, AuditLog::ACTION_CREATE, $user);
        $log->setNewValues($values);
        $this->addRequestContext($log);

        $this->entityManager->persist($log);
        $this->entityManager->flush();
    }

    public function logUpdate(string $entityType, int $entityId, array $oldValues, array $newValues, ?User $user = null): void
    {
        $log = new AuditLog($entityType, $entityId, AuditLog::ACTION_UPDATE, $user);
        $log->setOldValues($oldValues);
        $log->setNewValues($newValues);
        $this->addRequestContext($log);

        $this->entityManager->persist($log);
        $this->entityManager->flush();
    }

    public function logDelete(string $entityType, int $entityId, array $oldValues, ?User $user = null): void
    {
        $log = new AuditLog($entityType, $entityId, AuditLog::ACTION_DELETE, $user);
        $log->setOldValues($oldValues);
        $this->addRequestContext($log);

        $this->entityManager->persist($log);
        $this->entityManager->flush();
    }

    public function logArchive(string $entityType, int $entityId, ?User $user = null): void
    {
        $log = new AuditLog($entityType, $entityId, AuditLog::ACTION_ARCHIVE, $user);
        $this->addRequestContext($log);

        $this->entityManager->persist($log);
        $this->entityManager->flush();
    }

    public function getAuditTrail(string $entityType, int $entityId, int $limit = 50): array
    {
        return $this->entityManager->getRepository(AuditLog::class)
            ->createQueryBuilder('a')
            ->where('a.entityType = :type')
            ->andWhere('a.entityId = :id')
            ->setParameter('type', $entityType)
            ->setParameter('id', $entityId)
            ->orderBy('a.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    private function addRequestContext(AuditLog $log): void
    {
        $request = $this->requestStack->getCurrentRequest();
        if ($request) {
            $log->setIpAddress($request->getClientIp());
            $log->setUserAgent($request->headers->get('User-Agent'));
        }
    }
}
