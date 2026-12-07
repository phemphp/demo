<?php

namespace App\Security;

use App\Entity\{Column, Project, Task};
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final class TaskAccess
{
    public function __construct(
        private readonly Security $security,
        private readonly CurrentUser $user,
    ) {
    }

    public function canEdit(Task $task): bool
    {
        return $this->security->isGranted(TaskVoter::EDIT, $task);
    }

    /**
     * @param Project|null $project the project that the task must be in
     */
    public function denyUnlessEditable(Task $task, ?Project $project = null): void
    {
        if ((null !== $project && $task->getProject() !== $project) || !$this->canEdit($task)) {
            throw new AccessDeniedException('You cannot change this task.');
        }
    }

    public function denyUnlessColumnOf(Column $column, Project $project): void
    {
        if ($column->getProject() !== $project) {
            throw new AccessDeniedException('The column is not in this project.');
        }
    }

    public function canAddTasks(Project $project): bool
    {
        return true === $project->roleOf($this->user->get())?->canEditTasks();
    }

    public function denyUnlessCanAddTasks(Project $project): void
    {
        if (!$this->canAddTasks($project)) {
            throw new AccessDeniedException('You cannot add tasks to this project.');
        }
    }
}
