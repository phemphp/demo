<?php

namespace App\Board;

use App\Entity\{Project, Role, User};
use App\Repository\ProjectRepository;
use Doctrine\ORM\EntityManagerInterface;

final class ProjectCreator
{
    private const COLUMNS = ['To do', 'In progress', 'Review', 'Done'];

    public function __construct(
        private readonly ProjectRepository $projects,
        private readonly EntityManagerInterface $em,
    ) {
    }

    public function hasKey(string $key): bool
    {
        return null !== $this->projects->findOneBy(['key' => strtoupper(trim($key))]);
    }

    /**
     * Creates a project with the default columns. The user is its admin.
     */
    public function create(string $key, string $name, string $description, User $by): Project
    {
        $project = new Project(trim($key), trim($name), trim($description));

        foreach (self::COLUMNS as $column) {
            $project->addColumn($column);
        }

        $project->addMember($by, Role::Admin);

        $this->em->persist($project);
        $this->em->flush();

        return $project;
    }
}
