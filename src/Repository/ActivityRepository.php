<?php

namespace App\Repository;

use App\Entity\{Activity, Project};
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Activity>
 */
class ActivityRepository extends ServiceEntityRepository
{
    public function __construct(
        ManagerRegistry $registry,
    ) {
        parent::__construct($registry, Activity::class);
    }

    /**
     * A page of the feed of a project: the newest first, older than the activity `$before`.
     *
     * @return list<Activity>
     */
    public function page(Project $project, ?int $before = null, int $limit = 20): array
    {
        $query = $this->createQueryBuilder('a')
            ->addSelect('t', 'u')
            ->innerJoin('a.task', 't')
            ->leftJoin('a.actor', 'u')
            ->andWhere('a.project = :project')
            ->setParameter('project', $project)
            ->orderBy('a.id', \SortDirection::Descending)
            ->setMaxResults($limit);

        if (null !== $before) {
            $query->andWhere('a.id < :before')->setParameter('before', $before);
        }

        return $query->getQuery()->getResult();
    }
}
