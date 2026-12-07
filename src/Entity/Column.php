<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'board_column')]
class Column
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    public function __construct(
        #[ORM\ManyToOne(inversedBy: 'columns')]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private Project $project,
        #[ORM\Column(length: 40)]
        private string $name,
        #[ORM\Column]
        private int $position,
        /** The most tasks the column should hold, for a Meter. */
        #[ORM\Column(nullable: true)]
        private ?int $wipLimit = null,
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProject(): Project
    {
        return $this->project;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function getWipLimit(): ?int
    {
        return $this->wipLimit;
    }

    public function setWipLimit(?int $wipLimit): void
    {
        $this->wipLimit = $wipLimit;
    }
}
