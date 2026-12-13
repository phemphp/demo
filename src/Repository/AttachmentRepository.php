<?php

namespace App\Repository;

use App\Entity\{Attachment, Task};
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Attachment>
 */
class AttachmentRepository extends ServiceEntityRepository
{
    public function __construct(
        ManagerRegistry $registry,
    ) {
        parent::__construct($registry, Attachment::class);
    }

    /**
     * @return list<Attachment> the newest first
     */
    public function findForTask(Task $task): array
    {
        return $this->createQueryBuilder('a')
            ->andWhere('a.task = :task')
            ->setParameter('task', $task)
            ->orderBy('a.createdAt', \SortDirection::Descending)
            ->addOrderBy('a.id', \SortDirection::Descending)
            ->getQuery()
            ->getResult();
    }
}
