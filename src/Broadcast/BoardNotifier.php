<?php

namespace App\Broadcast;

use App\Entity\{Task, User};
use App\Ui\Board\BoardPage;
use Phem\Stream\Streams;

/**
 * Tells the other browsers on the board of a task who changed it, with a toast. The browser of
 * the user skips it: it has its own reply.
 */
final class BoardNotifier
{
    public function __construct(
        private readonly Streams $streams,
    ) {
    }

    /**
     * @param string $action the action, with %s for the key of the task, like "archived %s"
     */
    public function tell(Task $task, User $by, string $action): void
    {
        $who = explode(' ', $by->getName())[0];

        $this->streams->toPage(BoardPage::class, ['project' => $task->getProject()])
            ->toast->show($task->getTitle(), title: $who.' '.\sprintf($action, $task->getKey()));
    }
}
