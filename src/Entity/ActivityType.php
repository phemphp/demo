<?php

namespace App\Entity;

enum ActivityType: string
{
    case Created = 'created';
    case Edited = 'edited';
    case Moved = 'moved';
    case Archived = 'archived';
    case Restored = 'restored';
    case Commented = 'commented';
}
