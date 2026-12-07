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
