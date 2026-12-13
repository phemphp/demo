<?php

namespace App\Board;

use App\Board\Dto\ProjectDraft;
use App\Entity\{Project, Role, User};
use Doctrine\ORM\EntityManagerInterface;

final class ProjectCreator
{
    private const COLUMNS = ['To do', 'In progress', 'Review', 'Done'];

    public function __construct(
        private readonly EntityManagerInterface $em,
    ) {
    }

    /**
     * Creates a project with the default columns. The user is its admin.
     */
    public function create(ProjectDraft $draft, User $by): Project
    {
        $project = new Project(trim($draft->key), trim($draft->name), trim($draft->description));

        foreach (self::COLUMNS as $column) {
            $project->addColumn($column);
        }

        $project->addMember($by, Role::Admin);

        $this->em->persist($project);

        return $project;
    }
}
