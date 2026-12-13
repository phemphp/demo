<?php

namespace App\Board;

use App\Board\Dto\{BoardView, TaskFilter};
use App\Entity\{Column, Project, Task, User};
use App\Repository\TaskRepository;

final class BoardQuery
{
    public function __construct(
        private readonly TaskRepository $tasks,
    ) {
    }

    public function load(Project $project, TaskFilter $filter, User $user): BoardView
    {
        $tasks = [];
        $hidden = 0;

        foreach ($this->tasks->findOnBoard($project) as $id => $all) {
            $shown = array_values(array_filter($all, static fn (Task $task): bool => $filter->matches($task, $user)));
            $tasks[$id] = $shown;
            $hidden += \count($all) - \count($shown);
        }

        return new BoardView($project->getColumns(), $tasks, $hidden);
    }

    /**
     * The position in the whole column of a drop at an index of the shown cards: before the shown
     * card at the index, or after the last shown card. The filter hides the other cards.
     */
    public function position(Task $task, Column $column, int $index, TaskFilter $filter, User $user): int
    {
        $all = array_values(array_filter($this->tasks->findInColumn($column), static fn (Task $other): bool => $other !== $task));
        $shown = array_values(array_filter($all, static fn (Task $other): bool => $filter->matches($other, $user)));

        if ($index < \count($shown)) {
            return (int) array_search($shown[max(0, $index)], $all, true);
        }

        return [] === $shown ? \count($all) : (int) array_search(end($shown), $all, true) + 1;
    }

    public function task(Project $project, int $id): ?Task
    {
        return $this->tasks->findOneBy(['id' => $id, 'project' => $project]);
    }

    public function column(Project $project, int $id): ?Column
    {
        return array_find($project->getColumns(), static fn (Column $column): bool => $column->getId() === $id);
    }
}
