<?php

namespace App\Repository;

use App\Entity\Project;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Project>
 */
class ProjectRepository extends ServiceEntityRepository
{
    public function __construct(
        ManagerRegistry $registry,
    ) {
        parent::__construct($registry, Project::class);
    }

    /**
     * The projects that the user is a member of, by name.
     *
     * @return list<Project>
     */
    public function findForMember(User $user): array
    {
        return $this->createQueryBuilder('p')
            ->join('p.memberships', 'm')
            ->andWhere('m.user = :user')
            ->setParameter('user', $user)
            ->orderBy('p.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * The projects with a key, for the UniqueEntity constraint of a new project. A project keeps
     * its key in upper case, and the user can type it in lower case.
     *
     * @param array{key: string} $criteria
     *
     * @return list<Project>
     */
    public function findByKeyIgnoringCase(array $criteria): array
    {
        return $this->findBy(['key' => strtoupper(trim($criteria['key']))]);
    }
}
