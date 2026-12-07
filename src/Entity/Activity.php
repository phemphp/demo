<?php

namespace App\Entity;

use App\Repository\ActivityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ActivityRepository::class)]
#[ORM\Index(name: 'idx_activity_feed', columns: ['project_id', 'id'])]
class Activity
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Project $project;

    /**
     * @param array<string, string> $payload the names of the change, such as the column: they stay
     *                                       right when the column gets a new name
     */
    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private Task $task,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
        private ?User $actor,
        #[ORM\Column(length: 20, enumType: ActivityType::class)]
        private ActivityType $type,
        #[ORM\Column]
        private \DateTimeImmutable $createdAt,
        #[ORM\Column(type: Types::JSON)]
        private array $payload = [],
    ) {
        $this->project = $task->getProject();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProject(): Project
    {
        return $this->project;
    }

    public function getTask(): Task
    {
        return $this->task;
    }

    public function getActor(): ?User
    {
        return $this->actor;
    }

    public function getType(): ActivityType
    {
        return $this->type;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    /** What the actor did to the task: "moved". */
    public function getVerb(): string
    {
        return match ($this->type) {
            ActivityType::Commented => 'commented on',
            default => $this->type->value,
        };
    }

    /** The end of the sentence, after the key of the task: " from To do to Done". */
    public function getDetail(): string
    {
        $from = $this->payload['from'] ?? null;
        $column = $this->payload['column'] ?? null;

        return match (true) {
            ActivityType::Created === $this->type && null !== $column => ' in '.$column,
            ActivityType::Moved === $this->type && null !== $from && $from !== $column => \sprintf(' from %s to %s', $from, $column),
            ActivityType::Moved === $this->type && null !== $column => ' in '.$column,
            default => '',
        };
    }
}
