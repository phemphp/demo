<?php

namespace App\Repository;

use App\Entity\Column;
use App\Entity\Project;
use App\Entity\Task;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @extends ServiceEntityRepository<Task>
 */
class TaskRepository extends ServiceEntityRepository
{
    public function __construct(
        ManagerRegistry $registry,
    ) {
        parent::__construct($registry, Task::class);
    }

    /**
     * The task of a project with its number, like PHEM-12.
     *
     * @throws NotFoundHttpException when the project has no such task
     */
    public function getByNumber(Project $project, int $number): Task
    {
        return $this->findOneBy(['project' => $project, 'number' => $number])
            ?? throw new NotFoundHttpException(\sprintf('%s-%d is not a task.', $project->getKey(), $number));
    }

    /**
     * The tasks of the board that are not archived, by column id, in their order.
     *
     * @return array<int, list<Task>>
     */
    public function findOnBoard(Project $project): array
    {
        $tasks = $this->createQueryBuilder('t')
            ->addSelect('a', 'l')
            ->leftJoin('t.assignee', 'a')
            ->leftJoin('t.labels', 'l')
            ->andWhere('t.project = :project')
            ->andWhere('t.archivedAt IS NULL')
            ->setParameter('project', $project)
            ->orderBy('t.position', 'ASC')
            ->addOrderBy('t.id', 'ASC')
            ->getQuery()
            ->getResult();

        $byColumn = [];

        foreach ($tasks as $task) {
            $byColumn[$task->getColumn()->getId()][] = $task;
        }

        return $byColumn;
    }

    /**
     * The tasks of a column that are not archived, in their order.
     *
     * @return list<Task>
     */
    public function findInColumn(Column $column): array
    {
        return $this->createQueryBuilder('t')
            ->andWhere('t.column = :column')
            ->andWhere('t.archivedAt IS NULL')
            ->setParameter('column', $column)
            ->orderBy('t.position', 'ASC')
            ->addOrderBy('t.id', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
