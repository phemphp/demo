<?php

namespace App\Entity;

use App\Repository\ProjectRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ProjectRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_project_key', fields: ['key'])]
class Project
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** The prefix of the task keys: PHEM gives PHEM-12. */
    #[ORM\Column(name: 'project_key', length: 10)]
    private string $key;

    #[ORM\Column(length: 80)]
    private string $name;

    #[ORM\Column(type: Types::TEXT)]
    private string $description;

    #[ORM\Column]
    private bool $isPublic = false;

    /** @var Collection<int, Column> */
    #[ORM\OneToMany(targetEntity: Column::class, mappedBy: 'project', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['position' => \SortDirection::Ascending])]
    private Collection $columns;

    /** @var Collection<int, Membership> */
    #[ORM\OneToMany(targetEntity: Membership::class, mappedBy: 'project', cascade: ['persist'], orphanRemoval: true)]
    private Collection $memberships;

    /** @var Collection<int, Label> */
    #[ORM\OneToMany(targetEntity: Label::class, mappedBy: 'project', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['name' => \SortDirection::Ascending])]
    private Collection $labels;

    #[ORM\Column]
    private int $lastTaskNumber = 0;

    public function __construct(string $key, string $name, string $description = '')
    {
        $this->key = strtoupper($key);
        $this->name = $name;
        $this->description = $description;
        $this->columns = new ArrayCollection();
        $this->memberships = new ArrayCollection();
        $this->labels = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getKey(): string
    {
        return $this->key;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function isPublic(): bool
    {
        return $this->isPublic;
    }

    public function rename(string $name): void
    {
        $this->name = $name;
    }

    public function setPublic(bool $isPublic): void
    {
        $this->isPublic = $isPublic;
    }

    /** @return list<Column> */
    public function getColumns(): array
    {
        return array_values($this->columns->toArray());
    }

    public function addColumn(string $name, ?int $wipLimit = null): Column
    {
        $column = new Column($this, $name, $this->columns->count(), $wipLimit);
        $this->columns->add($column);

        return $column;
    }

    /** @return list<Label> */
    public function getLabels(): array
    {
        return array_values($this->labels->toArray());
    }

    public function addLabel(string $name, LabelColor $color): Label
    {
        $label = new Label($this, $name, $color);
        $this->labels->add($label);

        return $label;
    }

    /** @return list<Membership> */
    public function getMemberships(): array
    {
        return array_values($this->memberships->toArray());
    }

    public function addMember(User $user, Role $role): Membership
    {
        $membership = new Membership($user, $this, $role);
        $this->memberships->add($membership);

        return $membership;
    }

    public function roleOf(User $user): ?Role
    {
        foreach ($this->memberships as $membership) {
            if ($membership->getUser() === $user) {
                return $membership->getRole();
            }
        }

        return null;
    }

    /** The number of the next task: the numbers of a project never repeat. */
    public function nextTaskNumber(): int
    {
        return ++$this->lastTaskNumber;
    }
}
