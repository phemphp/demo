<?php

declare(strict_types=1);

namespace App\Tests\E2e;

use function Playwright\Testing\expect;

final class QuickAddTest extends E2eTestCase
{
    public function testTheCKeyAddsATaskAndTheActivityShowsIt(): void
    {
        $page = $this->visit('/p/PHEM', as: 'mo@example.com');

        $this->shortcut($page, 'c');
        $dialog = $page->getByRole('dialog', ['name' => 'New task']);
        expect($dialog)->toBeVisible();
        $dialog->getByRole('combobox', ['name' => 'Column'])->click();
        $page->getByRole('option', ['name' => 'Review'])->click();
        $dialog->getByLabel('Title')->fill('Write the release notes');
        $review = $page->getByRole('region', ['name' => 'Review', 'exact' => true]);
        $count = (int) $this->text($review->locator('[data-phem-optimistic-target^="count-"]'));
        // The choice of the column goes to the server, which names the column of the copy.
        $copy = $review->locator('template')->getAttribute('data-phem-optimistic-target');
        expect($dialog->locator('form'))->toHaveAttribute('data-phem-optimistic-insert-target-param', $copy);
        $this->holdEvents($page);
        $dialog->getByLabel('Title')->press('Enter');

        // Before the server answers, the column shows a copy of the new card and counts it.
        expect($dialog)->toBeHidden();
        expect($review->locator('.task-card-pending'))->toContainText('Write the release notes');
        expect($review->locator('[data-phem-optimistic-target^="count-"]'))->toHaveText((string) ($count + 1));
        expect($page->locator('[data-phem-toast]'))->toHaveCount(0);

        $this->releaseEvents($page);

        expect($review->locator('.task-card-pending'))->toHaveCount(0);
        expect($page->getByRole('list', ['name' => 'Review', 'exact' => true])->getByRole('listitem')->last())->toHaveAttribute('aria-label', 'Write the release notes');
        expect($page->locator('[data-phem-toast]'))->toContainText('added to Review');

        $page->getByRole('link', ['name' => 'Activity'])->click();

        $first = $page->getByRole('list', ['name' => 'Activity'])->getByRole('listitem')->first();
        expect($first)->toContainText('Write the release notes');
        self::assertStringContainsString('Mo Haddad created PHEM-29 in Review', $this->text($first));
    }

    public function testTheButtonShowsItsShortcutInATooltip(): void
    {
        $page = $this->visit('/p/PHEM', as: 'mo@example.com');
        $button = $page->getByRole('button', ['name' => 'New task']);

        expect($button)->toHaveAttribute('aria-keyshortcuts', 'c');
        $button->hover();

        expect($page->locator('[data-slot="tooltip-popup"]'))->toBeVisible();
        expect($page->locator('[data-slot="tooltip-popup"]'))->toContainText('Add a task');
        self::assertSame('C', $this->text($page->locator('[data-slot="tooltip-popup"] kbd')));
    }

    public function testAViewerCannotAddATask(): void
    {
        // Ana is a viewer of WEB.
        $page = $this->visit('/p/WEB', as: 'ana@example.com');

        expect($page->getByRole('heading', ['name' => 'Website', 'level' => 1]))->toBeVisible();
        self::assertSame(0, $page->getByRole('button', ['name' => 'New task'])->count());
    }

    public function testAnEmptyTitleAddsNoTask(): void
    {
        $page = $this->visit('/p/PHEM', as: 'mo@example.com');
        $todo = $page->getByRole('region', ['name' => 'To do', 'exact' => true]);
        $cards = $page->getByRole('list', ['name' => 'To do', 'exact' => true])->getByRole('listitem');
        $count = $cards->count();

        $page->getByRole('button', ['name' => 'New task'])->click();
        $dialog = $page->getByRole('dialog', ['name' => 'New task']);
        expect($dialog->getByRole('combobox', ['name' => 'Column']))->toContainText('To do');
        $dialog->getByRole('button', ['name' => 'Add task'])->click();

        expect($page->locator('[data-phem-toast]'))->toContainText('Not added');
        expect($page->locator('[data-phem-toast]'))->toContainText('Write a title for the task.');
        // The copy of the new card goes away, and the column counts its tasks again.
        expect($todo->locator('.task-card-pending'))->toHaveCount(0);
        expect($todo->locator('[data-phem-optimistic-target^="count-"]'))->toHaveText((string) $count);
        self::assertSame($count, $cards->count());
    }

    public function testCancelClosesTheDialogAndAddsNoTask(): void
    {
        $page = $this->visit('/p/PHEM', as: 'mo@example.com');
        $cards = $page->getByRole('list', ['name' => 'To do', 'exact' => true])->getByRole('listitem');
        $count = $cards->count();

        $page->getByRole('button', ['name' => 'New task'])->click();
        $dialog = $page->getByRole('dialog', ['name' => 'New task']);
        $dialog->getByLabel('Title')->fill('A task that nobody adds');
        $dialog->getByRole('button', ['name' => 'Cancel'])->click();

        expect($dialog)->toBeHidden();
        expect($page->locator('[data-phem-toast]'))->toHaveCount(0);
        self::assertSame($count, $cards->count());
    }
}
