<?php

namespace App\Repository;

use App\Entity\{Comment, Task};
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Comment>
 */
class CommentRepository extends ServiceEntityRepository
{
    public function __construct(
        ManagerRegistry $registry,
    ) {
        parent::__construct($registry, Comment::class);
    }

    /**
     * @return list<Comment> the oldest first
     */
    public function findForTask(Task $task): array
    {
        return $this->createQueryBuilder('c')
            ->addSelect('a')
            ->leftJoin('c.author', 'a')
            ->andWhere('c.task = :task')
            ->setParameter('task', $task)
            ->orderBy('c.id', \SortDirection::Ascending)
            ->getQuery()
            ->getResult();
    }

    public function countForTask(Task $task): int
    {
        return $this->count(['task' => $task]);
    }
}
