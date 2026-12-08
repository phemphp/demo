<?php

namespace App\Board;

use App\Entity\{ActivityType, Comment, Task, User};
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;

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

    public function remove(Comment $comment): void
    {
        $this->em->remove($comment);
        $this->em->flush();
    }
}
