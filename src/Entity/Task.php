<?php

namespace App\Entity;

use App\Repository\TaskRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TaskRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_task_number', fields: ['project', 'number'])]
#[ORM\Index(name: 'idx_task_board', columns: ['column_id', 'archived_at', 'position'])]
class Task
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Project $project;

    /** The number in the project: 12 in PHEM-12. */
    #[ORM\Column]
    private int $number;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $assignee = null;

    /** @var Collection<int, Label> */
    #[ORM\ManyToMany(targetEntity: Label::class)]
    #[ORM\OrderBy(['name' => \SortDirection::Ascending])]
    private Collection $labels;

    /** From 1 (highest) to 5 (lowest). */
    #[ORM\Column(type: Types::SMALLINT)]
    private int $priority = 3;

    /** The estimate in points. */
    #[ORM\Column(nullable: true)]
    private ?int $estimate = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $dueAt = null;

    /** @var list<array{text: string, done: bool}> */
    #[ORM\Column]
    private array $checklist = [];

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $archivedAt = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(name: 'column_id', nullable: false, onDelete: 'CASCADE')]
        private Column $column,
        #[ORM\Column(length: 160)]
        private string $title,
        #[ORM\Column]
        private int $position = 0,
    ) {
        $this->project = $column->getProject();
        $this->number = $this->project->nextTaskNumber();
        $this->labels = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProject(): Project
    {
        return $this->project;
    }

    public function getNumber(): int
    {
        return $this->number;
    }

    /** The key of the task: PHEM-12. */
    public function getKey(): string
    {
        return $this->project->getKey().'-'.$this->number;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function rename(string $title): void
    {
        $this->title = $title;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    public function getColumn(): Column
    {
        return $this->column;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    /** Puts the task in a column of its project, at a position. TaskMover keeps the positions in order. */
    public function placeIn(Column $column, int $position): void
    {
        if ($column->getProject() !== $this->project) {
            throw new \InvalidArgumentException(\sprintf('The column "%s" is not in the project of %s.', $column->getName(), $this->getKey()));
        }

        $this->column = $column;
        $this->position = $position;
    }

    public function getAssignee(): ?User
    {
        return $this->assignee;
    }

    public function assign(?User $assignee): void
    {
        $this->assignee = $assignee;
    }

    /** @return list<Label> */
    public function getLabels(): array
    {
        return array_values($this->labels->toArray());
    }

    public function addLabel(Label $label): void
    {
        if (!$this->labels->contains($label)) {
            $this->labels->add($label);
        }
    }

    /**
     * @param list<Label> $labels labels of the project of the task
     */
    public function setLabels(array $labels): void
    {
        foreach ($labels as $label) {
            if ($label->getProject() !== $this->project) {
                throw new \InvalidArgumentException(\sprintf('The label "%s" is not in the project of %s.', $label->getName(), $this->getKey()));
            }
        }

        $this->labels->clear();

        foreach ($labels as $label) {
            $this->labels->add($label);
        }
    }

    public function getPriority(): int
    {
        return $this->priority;
    }

    public function setPriority(int $priority): void
    {
        $this->priority = max(1, min(5, $priority));
    }

    public function getEstimate(): ?int
    {
        return $this->estimate;
    }

    public function setEstimate(?int $estimate): void
    {
        $this->estimate = $estimate;
    }

    public function getDueAt(): ?\DateTimeImmutable
    {
        return $this->dueAt;
    }

    public function setDueAt(?\DateTimeImmutable $dueAt): void
    {
        $this->dueAt = $dueAt;
    }

    /** @return list<array{text: string, done: bool}> */
    public function getChecklist(): array
    {
        return $this->checklist;
    }

    /**
     * @param list<array{text: string, done: bool}> $checklist
     */
    public function setChecklist(array $checklist): void
    {
        $this->checklist = $checklist;
    }

    public function isArchived(): bool
    {
        return null !== $this->archivedAt;
    }

    public function archive(\DateTimeImmutable $at): void
    {
        $this->archivedAt = $at;
    }

    public function restore(): void
    {
        $this->archivedAt = null;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
