<?php

declare(strict_types=1);

namespace Crew\EventShiftManager\Domain\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * Audit log for tracking all changes to entities
 */
#[ORM\Entity]
#[ORM\Table(name: 'tl_audit_log')]
#[ORM\Index(columns: ['entity_type', 'entity_id'])]
#[ORM\Index(columns: ['user_id'])]
#[ORM\Index(columns: ['created_at'])]
class AuditLog
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 255)]
    private string $entityType;

    #[ORM\Column(type: 'integer')]
    private int $entityId;

    #[ORM\Column(type: 'string', length: 50)]
    private string $action;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true)]
    private ?User $user = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $oldValues = null;

    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $newValues = null;

    #[ORM\Column(type: 'string', length: 45, nullable: true)]
    private ?string $ipAddress = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $userAgent = null;

    #[ORM\Column(type: 'datetime')]
    private \DateTimeInterface $createdAt;

    // Action constants
    public const ACTION_CREATE = 'create';
    public const ACTION_UPDATE = 'update';
    public const ACTION_DELETE = 'delete';
    public const ACTION_ARCHIVE = 'archive';
    public const ACTION_RESTORE = 'restore';

    public function __construct(
        string $entityType,
        int $entityId,
        string $action,
        ?User $user = null
    ) {
        $this->entityType = $entityType;
        $this->entityId = $entityId;
        $this->action = $action;
        $this->user = $user;
        $this->createdAt = new \DateTime();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEntityType(): string
    {
        return $this->entityType;
    }

    public function getEntityId(): int
    {
        return $this->entityId;
    }

    public function getAction(): string
    {
        return $this->action;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): self
    {
        $this->user = $user;
        return $this;
    }

    public function getOldValues(): ?array
    {
        return $this->oldValues;
    }

    public function setOldValues(?array $oldValues): self
    {
        $this->oldValues = $oldValues;
        return $this;
    }

    public function getNewValues(): ?array
    {
        return $this->newValues;
    }

    public function setNewValues(?array $newValues): self
    {
        $this->newValues = $newValues;
        return $this;
    }

    public function getIpAddress(): ?string
    {
        return $this->ipAddress;
    }

    public function setIpAddress(?string $ipAddress): self
    {
        $this->ipAddress = $ipAddress;
        return $this;
    }

    public function getUserAgent(): ?string
    {
        return $this->userAgent;
    }

    public function setUserAgent(?string $userAgent): self
    {
        $this->userAgent = $userAgent;
        return $this;
    }

    public function getCreatedAt(): \DateTimeInterface
    {
        return $this->createdAt;
    }

    public function getChangeSummary(): string
    {
        $userName = $this->user ? $this->user->getFullName() : 'System';
        $entity = $this->entityType . ' #' . $this->entityId;
        
        return sprintf(
            '%s %s %s at %s',
            $userName,
            $this->action,
            $entity,
            $this->createdAt->format('Y-m-d H:i:s')
        );
    }
}
