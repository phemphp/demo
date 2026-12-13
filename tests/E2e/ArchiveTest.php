<?php

declare(strict_types=1);

namespace App\Tests\E2e;

use App\Board\TaskMover;
use App\Entity\Task;
use App\Repository\{ProjectRepository, TaskRepository, UserRepository};

use function Playwright\Testing\expect;

final class ArchiveTest extends E2eTestCase
{
    /** PHEM-14, the last card of In progress: the undo puts it back in the same place. */
    private const string TITLE = 'Comment feed with load more';

    public function testAnArchiveAndItsUndoShowOnTheBoardOfAnotherMember(): void
    {
        $ana = $this->visitInNewBrowser('/p/PHEM', as: 'ana@example.com');
        $mo = $this->visit('/p/PHEM', as: 'mo@example.com');

        $mo->getByRole('button', ['name' => 'Actions of PHEM-14'])->click();
        $mo->getByRole('menuitem', ['name' => 'Archive…'])->click();
        $mo->getByRole('alertdialog', ['name' => 'Archive PHEM-14?'])->getByRole('button', ['name' => 'Archive'])->click();
        $archived = $mo->locator('[data-phem-toast]')->filter(['hasText' => 'PHEM-14 archived']);
        expect($archived)->toBeVisible();

        // The board of Ana loses the card, and a toast says who archived it.
        $this->deliver($ana);
        expect($ana->getByRole('listitem', ['name' => self::TITLE]))->toHaveCount(0);
        expect($ana->locator('[data-phem-toast]')->filter(['hasText' => 'Mo archived PHEM-14']))->toBeVisible();

        $archived->getByRole('button', ['name' => 'Undo'])->click();

        expect($mo->locator('[data-phem-toast]')->filter(['hasText' => 'PHEM-14 is back']))->toBeVisible();
        expect($mo->getByRole('list', ['name' => 'In progress', 'exact' => true])->getByRole('listitem')->last())->toHaveAttribute('aria-label', self::TITLE);

        // The board of Ana gets the card back, and a toast says who restored it.
        $this->deliver($ana);
        expect($ana->getByRole('list', ['name' => 'In progress', 'exact' => true])->getByRole('listitem')->last())->toHaveAttribute('aria-label', self::TITLE);
        expect($ana->locator('[data-phem-toast]')->filter(['hasText' => 'Mo restored PHEM-14']))->toBeVisible();

        $mo->getByRole('link', ['name' => 'Activity'])->click();

        $items = $mo->getByRole('list', ['name' => 'Activity'])->getByRole('listitem');
        expect($items->first())->toContainText('restored');
        self::assertStringContainsString('Mo Haddad restored PHEM-14', $this->text($items->first()));
        self::assertStringContainsString('Mo Haddad archived PHEM-14', $this->text($items->nth(1)));
    }

    public function testTheActivityOpensAnArchivedTaskAndItsPageSaysThatItIsArchived(): void
    {
        $this->mover()->archive($this->task(), static::getContainer()->get(UserRepository::class)->findOneByEmail('mo@example.com'));

        try {
            $page = $this->visit('/p/PHEM/activity', as: 'ana@example.com');
            $first = $page->getByRole('list', ['name' => 'Activity'])->getByRole('listitem')->first();
            expect($first)->toContainText('archived');

            // The preview of the task says it too.
            $first->getByRole('link')->hover();
            expect($first->locator('[data-slot="preview-card-popup"]'))->toContainText('Archived');

            $first->getByRole('link')->click();

            expect($page->getByRole('heading', ['name' => self::TITLE, 'level' => 1]))->toBeVisible();
            expect($page->locator('article header')->getByText('Archived', ['exact' => true]))->toBeVisible();

            // The board does not show an archived task.
            $page->getByRole('link', ['name' => '← Phem Demo'])->click();

            expect($page->getByRole('heading', ['name' => 'Phem Demo', 'level' => 1]))->toBeVisible();
            self::assertSame(0, $page->getByRole('listitem', ['name' => self::TITLE])->count());
        } finally {
            $this->mover()->restore($this->task(), static::getContainer()->get(UserRepository::class)->findOneByEmail('mo@example.com'));
        }
    }

    private function mover(): TaskMover
    {
        return static::getContainer()->get(TaskMover::class);
    }

    private function task(): Task
    {
        $container = static::getContainer();

        return $container->get(TaskRepository::class)->getByNumber($container->get(ProjectRepository::class)->findOneBy(['key' => 'PHEM']), 14);
    }
}
