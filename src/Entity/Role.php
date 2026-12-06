<?php

namespace App\Entity;

/**
 * The role of a user in a project. A viewer only reads, a member changes the tasks, and an admin
 * also changes the project.
 */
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
