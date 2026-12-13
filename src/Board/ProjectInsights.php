<?php

namespace App\Board;

use App\Board\Dto\{ColumnLoad, Workload};
use App\Entity\{Column, Project, Task};
use App\Repository\TaskRepository;
use Psr\Clock\ClockInterface;

final class ProjectInsights
{
    public function __construct(
        private readonly TaskRepository $tasks,
        private readonly ClockInterface $clock,
    ) {
    }

    /**
     * @return list<ColumnLoad> each column but the last one, which holds the done tasks
     */
    public function loads(Project $project): array
    {
        $board = $this->tasks->findOnBoard($project);

        return array_map(static fn ($column): ColumnLoad => new ColumnLoad($column, \count($board[$column->getId()] ?? [])), self::openColumns($project));
    }

    /**
     * The done tasks and all the tasks on the board.
     *
     * @return array{done: int, total: int}
     */
    public function progress(Project $project): array
    {
        $board = $this->tasks->findOnBoard($project);
        $columns = $project->getColumns();
        $last = end($columns);

        return [
            'done' => false === $last ? 0 : \count($board[$last->getId()] ?? []),
            'total' => array_sum(array_map(\count(...), $board)),
        ];
    }

    /**
     * The open tasks by assignee, the busiest first, and nobody last.
     *
     * @return list<Workload>
     */
    public function workloads(Project $project): array
    {
        $byUser = [];
        $nobody = [];

        foreach ($this->openTasks($project, $this->tasks->findOnBoard($project)) as $task) {
            $assignee = $task->getAssignee();

            if (null === $assignee) {
                $nobody[] = $task;
            } else {
                $byUser[$assignee->getId()][] = $task;
            }
        }

        $workloads = array_map(static fn (array $tasks): Workload => new Workload($tasks[0]->getAssignee(), $tasks), array_values($byUser));
        usort($workloads, static fn (Workload $a, Workload $b): int => [\count($b->tasks), $a->assignee?->getName()] <=> [\count($a->tasks), $b->assignee?->getName()]);

        if ([] !== $nobody) {
            $workloads[] = new Workload(null, $nobody);
        }

        return $workloads;
    }

    /**
     * The open tasks whose due date has passed.
     */
    public function overdue(Project $project): int
    {
        $now = $this->clock->now();

        return \count(array_filter($this->openTasks($project, $this->tasks->findOnBoard($project)), static fn (Task $task): bool => null !== $task->getDueAt() && $task->getDueAt() < $now));
    }

    /**
     * @param array<int, list<Task>> $board the tasks of the board, by column id
     *
     * @return list<Task> the tasks of the board that are not done
     */
    private function openTasks(Project $project, array $board): array
    {
        $tasks = [];

        foreach (self::openColumns($project) as $column) {
            array_push($tasks, ...($board[$column->getId()] ?? []));
        }

        return $tasks;
    }

    /**
     * @return list<Column> each column but the last one, which holds the done tasks
     */
    private static function openColumns(Project $project): array
    {
        return \array_slice($project->getColumns(), 0, -1);
    }
}
