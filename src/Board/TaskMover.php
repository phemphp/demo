<?php

namespace App\Board;

use App\Entity\{ActivityType, Column, Task, User};
use App\Repository\TaskRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;

final class TaskMover
{
    public function __construct(
        private readonly TaskRepository $tasks,
        private readonly EntityManagerInterface $em,
        private readonly ClockInterface $clock,
        private readonly ActivityLog $log,
    ) {
    }

    /**
     * Moves the task to the end of a column of its project.
     */
    public function moveToEnd(Task $task, Column $column, User $by): void
    {
        if ($task->getColumn() === $column) {
            return;
        }

        $from = $task->getColumn();
        $task->placeIn($column, \count($this->tasks->findInColumn($column)));

        $this->em->flush();
        $this->renumber($from);
        $this->log->record($task, $by, ActivityType::Moved, ['from' => $from->getName(), 'column' => $column->getName()]);
    }

    /**
     * Moves the task to a position in a column of its project, for a drop of the board. A position
     * out of the column puts the task at its start or its end.
     */
    public function moveTo(Task $task, Column $column, int $position, User $by): void
    {
        $from = $task->getColumn();
        $tasks = array_values(array_filter($this->tasks->findInColumn($column), static fn (Task $other): bool => $other !== $task));

        array_splice($tasks, max(0, min($position, \count($tasks))), 0, [$task]);

        foreach ($tasks as $index => $each) {
            $each->placeIn($column, $index);
        }

        $this->em->flush();

        if ($from !== $column) {
            $this->renumber($from);
        }

        $this->log->record($task, $by, ActivityType::Moved, ['from' => $from->getName(), 'column' => $column->getName()]);
    }

    public function archive(Task $task, User $by): void
    {
        $task->archive($this->clock->now());

        $this->em->flush();
        $this->renumber($task->getColumn());
        $this->log->record($task, $by, ActivityType::Archived);
    }

    /**
     * Puts an archived task back, at the end of its column.
     */
    public function restore(Task $task, User $by): void
    {
        if (!$task->isArchived()) {
            return;
        }

        $column = $task->getColumn();
        $position = \count($this->tasks->findInColumn($column));

        $task->restore();
        $task->placeIn($column, $position);

        $this->em->flush();
        $this->log->record($task, $by, ActivityType::Restored);
    }

    private function renumber(Column $column): void
    {
        foreach ($this->tasks->findInColumn($column) as $position => $task) {
            $task->placeIn($column, $position);
        }

        $this->em->flush();
    }
}
