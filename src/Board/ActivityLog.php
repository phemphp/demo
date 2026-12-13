<?php

namespace App\Board;

use App\Entity\{Activity, ActivityType, Task, User};
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

final class ActivityLog
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ClockInterface $clock,
        private readonly EventDispatcherInterface $dispatcher,
    ) {
    }

    /**
     * @param array<string, string> $payload
     */
    public function record(Task $task, ?User $actor, ActivityType $type, array $payload = []): Activity
    {
        $activity = new Activity($task, $actor, $type, $this->clock->now(), $payload);

        $this->em->persist($activity);
        // The listeners push the activity to a feed, which needs the id of the activity.
        $this->em->flush();

        $this->dispatcher->dispatch(new ActivityRecorded($activity));

        return $activity;
    }
}
