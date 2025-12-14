<?php

declare(strict_types=1);

namespace Crew\EventShiftManager\Domain\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'tl_shift')]
class Shift
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Event::class, inversedBy: 'shifts')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Event $event = null;

    #[ORM\Column(type: 'datetime')]
    private \DateTimeInterface $startTime;

    #[ORM\Column(type: 'datetime')]
    private \DateTimeInterface $endTime;

    #[ORM\Column(type: 'integer')]
    private int $requiredCrew;

    #[ORM\OneToMany(mappedBy: 'shift', targetEntity: Assignment::class, cascade: ['persist', 'remove'])]
    private Collection $assignments;

    public function __construct(
        \DateTimeInterface $startTime,
        \DateTimeInterface $endTime,
        int $requiredCrew
    ) {
        $this->startTime = $startTime;
        $this->endTime = $endTime;
        $this->requiredCrew = $requiredCrew;
        $this->assignments = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEvent(): ?Event
    {
        return $this->event;
    }

    public function setEvent(?Event $event): self
    {
        $this->event = $event;
        return $this;
    }

    public function getStartTime(): \DateTimeInterface
    {
        return $this->startTime;
    }

    public function setStartTime(\DateTimeInterface $startTime): self
    {
        $this->startTime = $startTime;
        return $this;
    }

    public function getEndTime(): \DateTimeInterface
    {
        return $this->endTime;
    }

    public function setEndTime(\DateTimeInterface $endTime): self
    {
        $this->endTime = $endTime;
        return $this;
    }

    public function getRequiredCrew(): int
    {
        return $this->requiredCrew;
    }

    public function setRequiredCrew(int $requiredCrew): self
    {
        $this->requiredCrew = $requiredCrew;
        return $this;
    }

    /**
     * @return Collection<int, Assignment>
     */
    public function getAssignments(): Collection
    {
        return $this->assignments;
    }

    public function addAssignment(Assignment $assignment): self
    {
        if (!$this->assignments->contains($assignment)) {
            $this->assignments[] = $assignment;
            $assignment->setShift($this);
        }

        return $this;
    }

    public function removeAssignment(Assignment $assignment): self
    {
        if ($this->assignments->removeElement($assignment)) {
            if ($assignment->getShift() === $this) {
                $assignment->setShift(null);
            }
        }

        return $this;
    }

    public function getAssignmentCount(): int
    {
        return $this->assignments->count();
    }
}
