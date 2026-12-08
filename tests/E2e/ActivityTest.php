<?php

declare(strict_types=1);

namespace App\Tests\E2e;

use function Playwright\Testing\expect;

final class ActivityTest extends E2eTestCase
{
    public function testTheActivityLoadsOlderItemsAtTheEndOfTheList(): void
    {
        $page = $this->visit('/p/PHEM/activity', as: 'sam@example.com');
        $items = $page->getByRole('list', ['name' => 'Activity'])->getByRole('listitem');

        expect($items)->toHaveCount(20);

        $page->getByText('Loading older activity…')->scrollIntoViewIfNeeded();
        expect($items)->toHaveCount(40);

        $page->getByText('Loading older activity…')->scrollIntoViewIfNeeded();
        expect($page->getByText('That is all the activity of Phem Demo.'))->toBeVisible();
        // The oldest activity: the first task of the fixtures.
        expect($page->getByText('That is all the activity of Phem Demo.'))->toBeVisible();
        self::assertStringContainsString('created PHEM-1 in To do', $this->text($items->last()));
    }

    public function testTheLinkOfATaskShowsAPreviewCardOnHover(): void
    {
        $page = $this->visit('/p/PHEM/activity', as: 'sam@example.com');
        $first = $page->getByRole('list', ['name' => 'Activity'])->getByRole('listitem')->first();
        $link = $first->getByRole('link');
        $card = $first->locator('[data-slot="preview-card-popup"]');
        expect($card)->toBeHidden();

        $link->hover();

        expect($card)->toBeVisible();
        expect($card)->toContainText($this->text($link));
        self::assertMatchesRegularExpression('/To do|In progress|Review|Done/', $this->text($card));
    }

    public function testTheLinkOfATaskOpensItsPageAndTheBackLinkOpensTheBoard(): void
    {
        $page = $this->visit('/p/PHEM/activity', as: 'sam@example.com');
        expect($page->getByRole('link', ['name' => 'Activity', 'exact' => true]))->toHaveAttribute('aria-current', 'page');
        $first = $page->getByRole('list', ['name' => 'Activity'])->getByRole('listitem')->first();
        $title = $this->text($first->locator('span.truncate'));

        $first->getByRole('link')->click();

        // The link is not a phem:modal link: the task has the full page.
        expect($page->getByRole('heading', ['name' => $title, 'level' => 1]))->toBeVisible();
        expect($this->modal($page))->toHaveCount(0);
        self::assertMatchesRegularExpression('#/p/PHEM/t/\d+$#', $page->url());

        $page->getByRole('link', ['name' => '← Phem Demo'])->click();

        expect($page->getByRole('heading', ['name' => 'Phem Demo', 'level' => 1]))->toBeVisible();
        self::assertStringEndsWith('/p/PHEM', $page->url());
    }

    public function testAMoveShowsUpAtTheTopOfTheActivityOfAnotherMember(): void
    {
        $ana = $this->visitInNewBrowser('/p/PHEM/activity', as: 'ana@example.com');
        $mo = $this->visit('/p/PHEM', as: 'mo@example.com');

        $mo->getByRole('button', ['name' => 'Actions of PHEM-18'])->click();
        $mo->getByRole('menuitem', ['name' => 'Move to'])->click();
        $mo->getByRole('menuitem', ['name' => 'Done'])->click();
        expect($mo->locator('[data-phem-toast]'))->toContainText('PHEM-18 moved');

        $this->deliver($ana);

        $first = $ana->getByRole('list', ['name' => 'Activity'])->getByRole('listitem')->first();
        expect($first)->toContainText('PHEM-18');
        self::assertStringContainsString('Mo Haddad moved PHEM-18 from Review to Done', $this->text($first));
    }
}
