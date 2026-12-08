<?php

namespace App\Board;

use App\Entity\Activity;

final readonly class ActivityRecorded
{
    public function __construct(
        public Activity $activity,
    ) {
    }
}
