<?php

declare(strict_types=1);

namespace App\Tests\E2e;

use function Playwright\Testing\expect;

final class SecurityTest extends E2eTestCase
{
    public function testAViewerHasNoControlsToMoveACard(): void
    {
        $page = $this->visit('/p/WEB', as: 'ana@example.com');

        expect($page->getByRole('heading', ['name' => 'Website', 'level' => 1]))->toBeVisible();
        self::assertSame(0, $page->getByRole('button', ['name' => 'Actions of WEB-1', 'exact' => true])->count());
    }

    public function testAViewerCannotAddAFileOrAComment(): void
    {
        // Ana is a viewer of WEB.
        $page = $this->visit('/p/WEB/t/2', as: 'ana@example.com');
        expect($page->getByText('Read only', ['exact' => true]))->toBeVisible();

        $page->getByRole('tab', ['name' => 'Files'])->click();
        expect($page->getByText('No files yet.'))->toBeVisible();
        expect($page->getByRole('button', ['name' => 'Upload']))->toHaveCount(0);

        $page->getByRole('tab', ['name' => 'Comments'])->click();
        expect($page->getByText('No comments yet.'))->toBeVisible();
        expect($page->getByLabel('Add a comment'))->toHaveCount(0);
        self::assertSame(0, $page->getByRole('button', ['name' => 'Comment', 'exact' => true])->count());
    }

    public function testAViewerSeesTheBoardAsReadOnly(): void
    {
        $page = $this->visit('/p/WEB', as: 'ana@example.com');
        $card = $page->getByRole('listitem', ['name' => 'Search in the docs']);

        expect($page->getByText('READ ONLY', ['exact' => true]))->toBeVisible();
        // The cards are not parts of a sortable list.
        expect($card)->not()->toHaveAttribute('data-phem-sortable-target', 'item');
        self::assertSame(0, $page->locator('[data-controller="phem-sortable"]')->count());
    }

    public function testTheServerRefusesAMoveOfAMemberWhoBecameAViewer(): void
    {
        $mo = $this->visit('/p/WEB', as: 'mo@example.com');
        $card = $mo->getByRole('list', ['name' => 'To do'])->getByRole('button', ['name' => 'Actions of WEB-1', 'exact' => true]);
        expect($card)->toBeVisible();

        // An admin makes Mo a viewer, while the board of Mo still has the controls of a member.
        $sam = $this->visitInNewBrowser('/p/WEB/settings', as: 'sam@example.com');
        $sam->getByRole('radiogroup', ['name' => 'Mo Haddad'])->getByRole('radio', ['name' => 'Viewer'])->click();
        $sam->getByRole('button', ['name' => 'Save roles'])->click();
        expect($sam->locator('[data-phem-toast]'))->toContainText('Roles saved');

        // The event replays the state of the page, but the server renders the board again with
        // the role of the database: a viewer has no move handler, so the browser reloads the page.
        $card->click();
        $mo->getByRole('menuitem', ['name' => 'Move to'])->hover();
        $mo->getByRole('menuitem', ['name' => 'Done'])->click();

        expect($mo->getByText('Read only'))->toBeVisible();
        expect($card)->toHaveCount(0);
        self::assertSame(1, $mo->getByRole('list', ['name' => 'To do'])->getByText('WEB-1 · 3 points')->count());
    }
}
