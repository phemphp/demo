<?php

declare(strict_types=1);

namespace App\Tests\E2e;

use function Playwright\Testing\expect;

final class BoardTest extends E2eTestCase
{
    public function testTheBoardShowsTheColumnsAndTheirTasks(): void
    {
        $page = $this->visit('/p/PHEM', as: 'ana@example.com');
        self::assertResponseIsSuccessful();

        expect($page->getByRole('heading', ['name' => 'Phem Demo', 'level' => 1]))->toBeVisible();
        self::assertSame(['To do', 'In progress', 'Review', 'Done'], $page->getByRole('heading', ['level' => 2])->evaluateAll('(headings) => headings.map((h) => h.textContent.trim())'));
        expect($page->getByRole('list', ['name' => 'To do', 'exact' => true])->getByRole('link', ['name' => 'Archive with undo']))->toBeVisible();
    }

    public function testATaskOpensInAModalOverTheBoard(): void
    {
        $page = $this->visit('/p/PHEM', as: 'ana@example.com');

        $page->getByRole('link', ['name' => 'Filters in the URL'])->click();

        expect($this->modal($page)->getByRole('heading', ['name' => 'Filters in the URL']))->toBeVisible();
        self::assertMatchesRegularExpression('#/p/PHEM/t/\d+$#', $page->url());
        // The board stays under the modal.
        expect($page->getByRole('heading', ['name' => 'Phem Demo', 'level' => 1]))->toBeAttached();

        $page->keyboard()->press('Escape');

        expect($this->modal($page))->toHaveCount(0);
        self::assertStringEndsWith('/p/PHEM', $page->url());
    }

    public function testAnEditShowsUpInTheBrowserOfAnotherMember(): void
    {
        $ana = $this->visitInNewBrowser('/p/PHEM', as: 'ana@example.com');
        $mo = $this->visit('/p/PHEM', as: 'mo@example.com');
        $mo->getByRole('link', ['name' => 'Task page in a modal'])->click();
        $title = $this->modal($mo)->getByLabel('Title');
        $title->fill('Open a task in a modal');
        $this->modal($mo)->getByRole('button', ['name' => 'Save task'])->click();

        // The save closes the modal of Mo.
        expect($this->modal($mo))->toHaveCount(0);
        expect($mo->locator('[data-phem-toast]'))->toContainText('saved');
        $this->deliver($mo, $ana);
        expect($mo->getByRole('link', ['name' => 'Open a task in a modal']))->toBeVisible();

        // The board of Ana shows the new title, and a toast says who changed it.
        expect($ana->getByRole('link', ['name' => 'Open a task in a modal']))->toBeVisible();
        expect($ana->locator('[data-phem-toast]'))->toContainText('Mo edited');
        self::assertStringEndsWith('/p/PHEM', $ana->url());
    }

    public function testACardDragsToAnotherColumnThroughAHole(): void
    {
        $page = $this->visit('/p/PHEM', as: 'ana@example.com');
        $card = $page->getByRole('listitem', ['name' => 'Archive with undo']);
        $done = $page->getByRole('list', ['name' => 'Done', 'exact' => true]);
        $first = $done->getByRole('listitem')->first();

        // The press is on the title, a link that covers the card.
        $from = $card->boundingBox();
        $to = $first->boundingBox();
        $mouse = $page->mouse();
        $mouse->move($from['x'] + 30, $from['y'] + 20);
        $mouse->down();
        $mouse->move($to['x'] + $to['width'] / 2, $to['y'] + $to['height'] * 0.25, ['steps' => 10]);

        // The card stays as a hole, a copy follows the pointer, and Done opens a hole at the top.
        expect($card)->toHaveAttribute('data-sortable-hole', '');
        expect($page->locator('[data-sortable-ghost]'))->toHaveCount(1);
        expect($first)->toHaveAttribute('data-sortable-gap', 'start');

        $mouse->up();

        expect($done->getByRole('listitem')->first())->toHaveAttribute('aria-label', 'Archive with undo');
        expect($page->locator('[data-sortable-ghost]'))->toHaveCount(0);
        // The release was not a click on the title.
        self::assertStringEndsWith('/p/PHEM', $page->url());
    }

    public function testAPressOnTheArchiveAlertOfACardDoesNotDragTheCard(): void
    {
        $page = $this->visit('/p/PHEM', as: 'ana@example.com');
        $card = $page->getByRole('listitem', ['name' => 'Rate limit the quick add']);
        $card->getByRole('button', ['name' => 'Actions of PHEM-6'])->click();
        $page->getByRole('menuitem', ['name' => 'Archive…'])->click();
        $alert = $page->getByRole('alertdialog', ['name' => 'Archive PHEM-6?']);
        expect($alert)->toBeVisible();

        // The alert is in the card, but it is not a part to drag: it has the default cursor.
        self::assertSame('default', $alert->getByRole('heading')->evaluate('el => getComputedStyle(el).cursor'));
        self::assertSame('default', $alert->getByRole('button', ['name' => 'Cancel'])->evaluate('el => getComputedStyle(el).cursor'));

        // A drag on the alert does not move the card.
        $from = $alert->getByRole('heading')->boundingBox();
        $to = $page->getByRole('list', ['name' => 'Done', 'exact' => true])->boundingBox();
        $mouse = $page->mouse();
        $mouse->move($from['x'] + 10, $from['y'] + 10);
        $mouse->down();
        $mouse->move($to['x'] + 20, $to['y'] + 20, ['steps' => 10]);
        $mouse->up();

        expect($page->locator('[data-sortable-ghost]'))->toHaveCount(0);
        expect($alert)->toBeVisible();
        $alert->getByRole('button', ['name' => 'Cancel'])->click();
        expect($page->getByRole('list', ['name' => 'To do', 'exact' => true])->getByRole('listitem', ['name' => 'Rate limit the quick add']))->toBeVisible();
        self::assertStringEndsWith('/p/PHEM', $page->url());
    }

    public function testAViewerSeesATaskAsReadOnly(): void
    {
        // Ana is a viewer of WEB.
        $page = $this->visit('/p/WEB', as: 'ana@example.com');

        $page->getByRole('link', ['name' => 'Search in the docs'])->click();

        expect($this->modal($page)->getByText('Read only', ['exact' => true]))->toBeVisible();
        expect($this->modal($page)->getByLabel('Title'))->toBeDisabled();
        expect($this->modal($page)->getByRole('button', ['name' => 'Save task']))->toHaveCount(0);
        self::assertMatchesRegularExpression('#/p/WEB/t/\d+$#', $page->url());
    }

    public function testAMoveFromTheMenuShowsUpOnTheBoardOfAnotherMember(): void
    {
        $ana = $this->visitInNewBrowser('/p/PHEM', as: 'ana@example.com');
        $mo = $this->visit('/p/PHEM', as: 'mo@example.com');

        // The first card of Review: its menu opens in the window with no scroll.
        $mo->getByRole('button', ['name' => 'Actions of PHEM-15'])->click();
        $mo->getByRole('menuitem', ['name' => 'Move to'])->hover();
        expect($mo->getByRole('menuitem', ['name' => 'Done']))->toBeVisible();
        // A card does not move to its own column.
        expect($mo->getByRole('menuitem', ['name' => 'Review']))->toHaveAttribute('aria-disabled', 'true');
        $mo->getByRole('menuitem', ['name' => 'Done'])->click();

        expect($mo->locator('[data-phem-toast]'))->toContainText('PHEM-15 moved');
        expect($mo->locator('[data-phem-toast]'))->toContainText('It is in Done now.');
        expect($mo->getByRole('list', ['name' => 'Done', 'exact' => true])->getByRole('listitem')->last())->toHaveAttribute('aria-label', 'Sync moves in real time');

        // The board of Ana moves the card, and a toast says who moved it.
        $this->deliver($mo, $ana);
        expect($ana->getByRole('list', ['name' => 'Done', 'exact' => true])->getByRole('listitem')->last())->toHaveAttribute('aria-label', 'Sync moves in real time');
        expect($ana->locator('[data-phem-toast]'))->toContainText('Mo moved PHEM-15 to Done');
        self::assertSame(0, $ana->getByRole('list', ['name' => 'Review', 'exact' => true])->getByRole('listitem', ['name' => 'Sync moves in real time'])->count());
    }

    public function testARightClickOnACardOpensItsActions(): void
    {
        $page = $this->visit('/p/PHEM', as: 'sam@example.com');
        $card = $page->getByRole('listitem', ['name' => 'Unsaved-changes warning in the task form']);

        // The title is a link that covers the card.
        $card->getByRole('link')->click(['button' => 'right']);

        expect($page->getByRole('menu')->getByText('Move to'))->toBeVisible();
        $page->getByRole('menuitem', ['name' => 'Archive…'])->click();

        $alert = $page->getByRole('alertdialog', ['name' => 'Archive PHEM-17?']);
        expect($alert)->toContainText('“Unsaved-changes warning in the task form” leaves the board.');
        $alert->getByRole('button', ['name' => 'Cancel'])->click();

        expect($alert)->toBeHidden();
        expect($card)->toBeVisible();
        self::assertStringEndsWith('/p/PHEM', $page->url());
    }

    public function testTheKeyboardMovesACardToTheNextColumn(): void
    {
        // Sam is the admin of WEB. The card is the last one of Review.
        $page = $this->visit('/p/WEB', as: 'sam@example.com');
        $card = $page->getByRole('listitem', ['name' => 'Cache headers of the docs']);
        $done = $page->getByRole('list', ['name' => 'Done', 'exact' => true]);
        expect($page->getByRole('list', ['name' => 'Review', 'exact' => true])->getByRole('listitem')->last())->toHaveAttribute('aria-label', 'Cache headers of the docs');

        // Space takes the card, the right arrow moves it to the next column, and Space drops it.
        $card->press('Space');
        expect($card)->toHaveAttribute('data-dragging', '');
        $card->press('ArrowRight');
        $card->press('Space');

        expect($card)->not()->toHaveAttribute('data-dragging', '');
        expect($done->getByRole('listitem', ['name' => 'Cache headers of the docs']))->toBeVisible();

        try {
            // The server has the move: a new page shows the card in Done.
            $page->reload();

            expect($done->getByRole('listitem', ['name' => 'Cache headers of the docs']))->toBeVisible();
            self::assertSame(0, $page->getByRole('list', ['name' => 'Review', 'exact' => true])->getByRole('listitem', ['name' => 'Cache headers of the docs'])->count());
        } finally {
            // The card goes back to the end of Review, for the tests that follow.
            $this->move('WEB-8', 'Review', 'sam@example.com');
        }
    }
}
