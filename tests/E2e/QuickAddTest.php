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
        $dialog->getByLabel('Title')->press('Enter');

        expect($dialog)->toBeHidden();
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
}
