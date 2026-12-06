<?php

namespace App\Board;

use App\Entity\Column;
use App\Entity\Task;
use App\Repository\TaskRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;

/**
 * Moves, archives and restores the tasks of a board, and keeps the positions of each column in
 * order: 0, 1, 2… with no gaps.
 */
final class TaskMover
{
    public function __construct(
        private readonly TaskRepository $tasks,
        private readonly EntityManagerInterface $em,
        private readonly ClockInterface $clock,
    ) {
    }

    /**
     * Moves the task to the end of a column of its project.
     */
    public function moveToEnd(Task $task, Column $column): void
    {
        if ($task->getColumn() === $column) {
            return;
        }

        $from = $task->getColumn();
        $task->placeIn($column, \count($this->tasks->findInColumn($column)));

        $this->em->flush();
        $this->renumber($from);
    }

    public function archive(Task $task): void
    {
        $task->archive($this->clock->now());

        $this->em->flush();
        $this->renumber($task->getColumn());
    }

    /**
     * Puts an archived task back, at the end of its column.
     */
    public function restore(Task $task): void
    {
        if (!$task->isArchived()) {
            return;
        }

        $column = $task->getColumn();
        $position = \count($this->tasks->findInColumn($column));

        $task->restore();
        $task->placeIn($column, $position);

        $this->em->flush();
    }

    private function renumber(Column $column): void
    {
        foreach ($this->tasks->findInColumn($column) as $position => $task) {
            $task->placeIn($column, $position);
        }

        $this->em->flush();
    }
}
