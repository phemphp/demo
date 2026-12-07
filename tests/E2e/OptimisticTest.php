<?php

declare(strict_types=1);

namespace App\Tests\E2e;

use function Playwright\Testing\expect;

final class OptimisticTest extends E2eTestCase
{
    public function testAnArchivedCardLeavesTheBoardBeforeTheServerAnswers(): void
    {
        $page = $this->visit('/p/WEB', as: 'mo@example.com');
        $todo = $page->getByRole('region', ['name' => 'To do', 'exact' => true]);
        $count = $todo->locator('[data-phem-optimistic-target^="count-"]');
        $card = $page->getByRole('listitem', ['name' => 'Newsletter sign-up form']);
        expect($count)->toHaveText('4');

        $card->getByRole('button', ['name' => 'Actions of WEB-4'])->click();
        $page->getByRole('menuitem', ['name' => 'Archive…'])->click();
        $this->holdEvents($page);
        $page->getByRole('alertdialog', ['name' => 'Archive WEB-4?'])->getByRole('button', ['name' => 'Archive'])->click();

        expect($card)->toBeHidden();
        expect($count)->toHaveText('3');
        expect($page->locator('[data-phem-toast]'))->toHaveCount(0);

        $this->releaseEvents($page);

        expect($page->locator('[data-phem-toast]'))->toContainText('WEB-4 archived');
        expect($card)->toHaveCount(0);
        expect($count)->toHaveText('3');

        // Undo puts the card back at the end of its column, for the tests that follow.
        $page->locator('[data-phem-toast]')->getByRole('button', ['name' => 'Undo'])->click();

        expect($todo->getByRole('listitem')->last())->toHaveAttribute('aria-label', 'Newsletter sign-up form');
        self::assertSame('4', $this->text($count));
    }
}
