<?php

namespace App\Board;

use App\Entity\{Activity, ActivityType, Task, User};
use App\Ui\Activity\ActivityFeed;
use Doctrine\ORM\EntityManagerInterface;
use Phem\Stream\Streams;
use Psr\Clock\ClockInterface;

final class ActivityLog
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ClockInterface $clock,
        private readonly Streams $streams,
    ) {
    }

    /**
     * @param array<string, string> $payload
     */
    public function record(Task $task, ?User $actor, ActivityType $type, array $payload = []): Activity
    {
        $activity = new Activity($task, $actor, $type, $this->clock->now(), $payload);

        $this->em->persist($activity);
        $this->em->flush();

        // The activity pages of the project show it at the top.
        $this->streams->toComponent(ActivityFeed::class, ['project' => $task->getProject()])
            ->feed('activities')
            ->prepend($activity);

        return $activity;
    }
}
