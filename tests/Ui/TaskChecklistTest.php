<?php

declare(strict_types=1);

namespace App\Tests\Ui;

use App\Entity\{Task, User};
use App\Repository\{ProjectRepository, TaskRepository, UserRepository};
use App\Ui\Task\TaskForm;
use Doctrine\ORM\EntityManagerInterface;
use Phem\Test\{ComponentTester, InteractsWithPhem};
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * The checklist of the task form, on WEB-1 of AppFixtures: a task with no checklist.
 */
final class TaskChecklistTest extends KernelTestCase
{
    use InteractsWithPhem;

    private const ADD = '[aria-labelledby="task-checklist"] > div > button';

    public function testAnEmptyItemShowsAnErrorWhileTheUserTypes(): void
    {
        $form = $this->form()->click(self::ADD);
        $form->assertDontSee('Write the item, or remove it.');

        $form->change('[aria-label="Item 1"]', ' ')
            ->assertSee('Write the item, or remove it.');
    }

    public function testAnItemThatStaysDoesNotGetTheErrorOfARemovedItem(): void
    {
        $form = $this->form()
            ->click(self::ADD)
            ->click(self::ADD)
            ->change('[aria-label="Item 1"]', ' ')
            ->assertSee('Write the item, or remove it.');

        // The second item is empty, and the user did not change it. It moves to the index of the
        // first item, which had the error.
        $form->click('[aria-label="Remove item 1"]')
            ->assertSelectorCount(1, '[aria-labelledby="task-checklist"] li')
            ->assertDontSee('Write the item, or remove it.');
    }

    public function testAnEmptyItemIsNotSaved(): void
    {
        $this->form()
            ->click(self::ADD)
            ->submit('form')
            ->assertNoRedirect()
            ->assertSee('Write the item, or remove it.');

        self::assertSame([], $this->task()->getChecklist());
    }

    public function testTheChecklistIsSaved(): void
    {
        try {
            $this->form()
                ->click(self::ADD)
                ->click(self::ADD)
                ->fill('[aria-label="Item 1"]', ' Ask Sam for a review ')
                ->fill('[aria-label="Item 2"]', 'Publish the page')
                ->fill('[aria-label="Item 1 is done"] input', true)
                ->submit('form')
                ->assertRedirect('/p/WEB');

            self::assertSame([
                ['text' => 'Ask Sam for a review', 'done' => true],
                ['text' => 'Publish the page', 'done' => false],
            ], $this->task()->getChecklist());
        } finally {
            $this->task()->setChecklist([]);
            static::getContainer()->get(EntityManagerInterface::class)->flush();
        }
    }

    private function form(): ComponentTester
    {
        // Sam is the admin of WEB. Other tests change the role of Mo.
        return $this->mount(TaskForm::class, ['task' => $this->task(), 'canEdit' => true], user: $this->user('sam@example.com'));
    }

    private function task(): Task
    {
        $project = static::getContainer()->get(ProjectRepository::class)->findOneBy(['key' => 'WEB']);

        return static::getContainer()->get(TaskRepository::class)->getByNumber($project, 1);
    }

    private function user(string $email): User
    {
        return static::getContainer()->get(UserRepository::class)->findOneByEmail($email);
    }
}
