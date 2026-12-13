<?php

namespace App\Board\Dto;

use App\Entity\{Task, User};

final readonly class Workload
{
    /**
     * @param list<Task> $tasks
     */
    public function __construct(
        public ?User $assignee,
        public array $tasks,
    ) {
    }

    public function points(): int
    {
        return array_sum(array_map(static fn (Task $task): int => $task->getEstimate() ?? 0, $this->tasks));
    }
}
