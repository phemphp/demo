<?php

namespace App\Board;

use App\Entity\{Project, Role, User};
use App\Repository\TaskRepository;
use Doctrine\ORM\EntityManagerInterface;

final class ProjectSettings
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly TaskRepository $tasks,
        private readonly TaskMover $mover,
    ) {
    }

    public function change(Project $project, string $name, bool $public): void
    {
        $project->rename(trim($name));
        $project->setPublic($public);

        $this->em->flush();
    }

    /**
     * @param array<int, int> $limits the WIP limit of each column, by id: 0 for no limit
     */
    public function limit(Project $project, array $limits): void
    {
        foreach ($project->getColumns() as $column) {
            if (\array_key_exists((int) $column->getId(), $limits)) {
                $column->setWipLimit(max(0, $limits[(int) $column->getId()]) ?: null);
            }
        }

        $this->em->flush();
    }

    /**
     * @param array<int, Role> $roles the role of each membership, by id
     *
     * @throws \DomainException when no admin is left
     */
    public function assign(Project $project, array $roles): void
    {
        $admins = 0;
        foreach ($project->getMemberships() as $membership) {
            $role = $roles[(int) $membership->getId()] ?? $membership->getRole();
            $admins += Role::Admin === $role ? 1 : 0;
        }

        if (0 === $admins) {
            throw new \DomainException('Keep at least one admin.');
        }

        foreach ($project->getMemberships() as $membership) {
            $membership->setRole($roles[(int) $membership->getId()] ?? $membership->getRole());
        }

        $this->em->flush();
    }

    /**
     * Archives the tasks of the last column, which holds the done tasks.
     *
     * @return int the number of archived tasks
     */
    public function archiveDone(Project $project, User $by): int
    {
        $columns = $project->getColumns();
        $done = $this->tasks->findInColumn(end($columns));

        foreach ($done as $task) {
            $this->mover->archive($task, $by);
        }

        return \count($done);
    }
}
