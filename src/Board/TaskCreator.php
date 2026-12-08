<?php

namespace App\Board;

use App\Entity\{ActivityType, Column, Project, Task, User};
use App\Repository\TaskRepository;
use Doctrine\ORM\EntityManagerInterface;

final class TaskCreator
{
    public function __construct(
        private readonly TaskRepository $tasks,
        private readonly EntityManagerInterface $em,
        private readonly ActivityLog $log,
    ) {
    }

    /**
     * Adds a task at the end of a column of a project, from the values of a form.
     *
     * @param string $column the id of the column, or '' (or an unknown id) for the first column
     */
    public function add(Project $project, string $column, string $title, User $by): Task
    {
        $columns = $project->getColumns();
        $in = array_find($columns, static fn (Column $each): bool => (string) $each->getId() === $column) ?? $columns[0];

        return $this->create($in, $title, $by);
    }

    /**
     * Adds a task at the end of a column.
     */
    public function create(Column $column, string $title, User $by): Task
    {
        $task = new Task($column, trim($title), \count($this->tasks->findInColumn($column)));

        $this->em->persist($task);
        $this->em->flush();
        $this->log->record($task, $by, ActivityType::Created, ['column' => $column->getName()]);

        return $task;
    }
}
