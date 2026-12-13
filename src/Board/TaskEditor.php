<?php

namespace App\Board;

use App\Board\Dto\{ChecklistItemDraft, TaskDraft};
use App\Entity\{ActivityType, Label, Task, User};
use Doctrine\ORM\EntityManagerInterface;

final class TaskEditor
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ActivityLog $log,
    ) {
    }

    public function save(Task $task, TaskDraft $draft, User $by): void
    {
        $project = $task->getProject();
        $assignee = '' === $draft->assignee ? null : $this->em->find(User::class, (int) $draft->assignee);

        if (null !== $assignee && null === $project->roleOf($assignee)) {
            throw new \InvalidArgumentException('The assignee is not a member of the project.');
        }

        $labels = array_values(array_filter(
            $project->getLabels(),
            static fn (Label $label): bool => \in_array((string) $label->getId(), $draft->labels, true),
        ));

        $task->rename(trim($draft->title));
        $task->setDescription('' === trim($draft->description) ? null : trim($draft->description));
        $task->assign($assignee);
        $task->setEstimate($draft->estimate);
        $task->setDueAt($draft->dueAt);
        $task->setPriority($draft->priority);
        $task->setLabels($labels);
        $task->setChecklist(array_map(
            static fn (ChecklistItemDraft $item): array => ['text' => trim($item->text), 'done' => $item->done],
            $draft->checklist,
        ));

        $this->log->record($task, $by, ActivityType::Edited);
    }
}
