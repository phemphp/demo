<?php

declare(strict_types=1);

namespace App\Tests\Board;

use App\Board\TaskCreator;
use App\Repository\{ProjectRepository, UserRepository};
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class ActivityLogTest extends KernelTestCase
{
    public function testTheDatabaseDeletesTheActivitiesOfADeletedTask(): void
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $project = static::getContainer()->get(ProjectRepository::class)->findOneBy(['key' => 'WEB']);
        $mo = static::getContainer()->get(UserRepository::class)->findOneByEmail('mo@example.com');

        $task = static::getContainer()->get(TaskCreator::class)->add($project, '', 'A task that goes away', $mo);
        $id = $task->getId();
        $activities = static fn (): int => (int) $em->getConnection()->fetchOne('SELECT COUNT(*) FROM activity WHERE task_id = ?', [$id]);
        self::assertSame(1, $activities());

        // SQLite applies the ON DELETE rules of the schema only when its foreign keys are on.
        $em->remove($task);
        $em->flush();
        $em->clear();

        self::assertSame(0, $activities());
    }
}
