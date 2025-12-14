<?php

declare(strict_types=1);

namespace Crew\EventShiftManager\Domain\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'tl_assignment')]
class Assignment
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Shift::class, inversedBy: 'assignments')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Shift $shift = null;

    #[ORM\Column(type: 'string', length: 255)]
    private string $crewMemberName;

    #[ORM\Column(type: 'string', length: 20)]
    private string $status;

    public const STATUS_PLANNED = 'planned';
    public const STATUS_CONFIRMED = 'confirmed';

    public function __construct(
        string $crewMemberName,
        string $status = self::STATUS_PLANNED
    ) {
        $this->crewMemberName = $crewMemberName;
        $this->status = $status;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getShift(): ?Shift
    {
        return $this->shift;
    }

    public function setShift(?Shift $shift): self
    {
        $this->shift = $shift;
        return $this;
    }

    public function getCrewMemberName(): string
    {
        return $this->crewMemberName;
    }

    public function setCrewMemberName(string $crewMemberName): self
    {
        $this->crewMemberName = $crewMemberName;
        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): self
    {
        $this->status = $status;
        return $this;
    }

    public function confirm(): void
    {
        $this->status = self::STATUS_CONFIRMED;
    }

    public function isConfirmed(): bool
    {
        return $this->status === self::STATUS_CONFIRMED;
    }
}
