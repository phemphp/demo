<?php

namespace App\Entity;

enum Role: string
{
    case Viewer = 'viewer';
    case Member = 'member';
    case Admin = 'admin';

    public function canEditTasks(): bool
    {
        return self::Viewer !== $this;
    }
}
