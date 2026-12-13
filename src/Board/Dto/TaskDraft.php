<?php

namespace App\Board\Dto;

use App\Entity\Task;
use Symfony\Component\Validator\Constraints as Assert;

final class TaskDraft
{
    #[Assert\NotBlank(message: 'Give the task a title.', normalizer: 'trim')]
    #[Assert\Length(max: 160, maxMessage: 'Keep the title under {{ limit }} characters.')]
    public string $title = '';

    #[Assert\Length(max: 5000, maxMessage: 'Keep the description under {{ limit }} characters.')]
    public string $description = '';

    /** The id of the assignee, or an empty string for nobody. */
    public string $assignee = '';

    #[Assert\Range(notInRangeMessage: 'Estimate from {{ min }} to {{ max }} points.', min: 0, max: 40)]
    public ?int $estimate = null;

    #[Assert\GreaterThanOrEqual('2000-01-01', message: 'Pick a later date.')]
    public ?\DateTimeImmutable $dueAt = null;

    /** From 1 (highest) to 5 (lowest). */
    #[Assert\Range(notInRangeMessage: 'Pick a priority from {{ min }} to {{ max }}.', min: 1, max: 5)]
    public int $priority = 3;

    /** @var list<string> the ids of the labels */
    public array $labels = [];

    /** @var list<ChecklistItemDraft> */
    #[Assert\Valid]
    #[Assert\Count(max: 20, maxMessage: 'A checklist has {{ limit }} items at most.')]
    public array $checklist = [];

    public static function of(Task $task): self
    {
        $draft = new self();
        $draft->title = $task->getTitle();
        $draft->description = $task->getDescription() ?? '';
        $draft->assignee = (string) $task->getAssignee()?->getId();
        $draft->estimate = $task->getEstimate();
        $draft->dueAt = $task->getDueAt();
        $draft->priority = $task->getPriority();
        $draft->labels = array_map(static fn ($label): string => (string) $label->getId(), $task->getLabels());
        $draft->checklist = array_map(static fn (array $item): ChecklistItemDraft => ChecklistItemDraft::of($item['text'], $item['done']), $task->getChecklist());

        return $draft;
    }
}
