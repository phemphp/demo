<?php

namespace App\Board;

use App\Entity\{ActivityType, Comment, Task, User};
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final class Discussion
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ClockInterface $clock,
        private readonly ActivityLog $log,
    ) {
    }

    public function comment(Task $task, User $author, string $body): Comment
    {
        $comment = new Comment($task, $author, trim($body), $this->clock->now());

        $this->em->persist($comment);
        $this->em->flush();
        $this->log->record($task, $author, ActivityType::Commented);

        return $comment;
    }

    /**
     * Only the author of a comment of the task can delete it.
     *
     * @throws AccessDeniedException when the comment is not in the task, or not of the user
     */
    public function denyUnlessAuthor(Comment $comment, Task $task, User $user): void
    {
        if ($comment->getTask() !== $task || $comment->getAuthor() !== $user) {
            throw new AccessDeniedException('You can delete only your own comments.');
        }
    }

    public function remove(Comment $comment): void
    {
        $this->em->remove($comment);
        $this->em->flush();
    }
}
