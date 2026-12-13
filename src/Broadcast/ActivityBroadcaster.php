<?php

namespace App\Broadcast;

use App\Board\ActivityRecorded;
use App\Ui\Activity\ActivityFeed;
use Phem\Stream\Streams;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener]
final class ActivityBroadcaster
{
    public function __construct(
        private readonly Streams $streams,
    ) {
    }

    public function __invoke(ActivityRecorded $event): void
    {
        // The activity pages of the project show it at the top.
        $this->streams->toComponent(ActivityFeed::class, ['project' => $event->activity->getProject()])
            ->feed('activities')
            ->prepend($event->activity);
    }
}
