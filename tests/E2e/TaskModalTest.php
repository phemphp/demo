<?php

declare(strict_types=1);

namespace App\Tests\E2e;

use Playwright\Page\PageInterface;

use function Playwright\Testing\expect;

final class TaskModalTest extends E2eTestCase
{
    public function testCancelClosesTheModalAndSavesNothing(): void
    {
        $page = $this->visit('/p/PHEM', as: 'sam@example.com');
        $page->getByRole('link', ['name' => 'Velocity chart on the insights page'])->click();
        $modal = $this->modal($page);
        $this->countQuestions($page);

        $modal->getByRole('button', ['name' => 'More points'])->click();
        expect($modal->getByLabel('Estimate (points)'))->toHaveValue('4');
        $modal->getByRole('button', ['name' => 'Cancel'])->click();

        // The modal closes with no question and no toast, and the board shows the old estimate.
        expect($modal)->toHaveCount(0);
        self::assertStringEndsWith('/p/PHEM', $page->url());
        expect($page->locator('[data-phem-toast]'))->toHaveCount(0);
        expect($page->getByText('PHEM-7 · 3 points'))->toBeVisible();
        self::assertSame(0, $page->evaluate('() => window.questions'));

        $page->getByRole('link', ['name' => 'Velocity chart on the insights page'])->click();
        expect($modal->getByLabel('Estimate (points)'))->toHaveValue('3');
    }

    public function testSaveClosesTheModalAndGoesBackToTheFilteredBoard(): void
    {
        $page = $this->visit('/p/PHEM?q=copy', as: 'sam@example.com');
        $page->getByRole('link', ['name' => 'Copy a task link to the clipboard'])->click();
        $modal = $this->modal($page);
        $this->countQuestions($page);

        $modal->getByRole('button', ['name' => 'More points'])->click();
        expect($modal->getByLabel('Estimate (points)'))->toHaveValue('2');
        $modal->getByRole('button', ['name' => 'Save task'])->click();

        // The modal closes with no question, and the board keeps its search.
        expect($modal)->toHaveCount(0);
        self::assertStringEndsWith('/p/PHEM?q=copy', $page->url());
        expect($page->getByRole('searchbox', ['name' => 'Search the tasks']))->toHaveValue('copy');
        $toast = $page->locator('[data-phem-toast]');
        expect($toast)->toContainText('PHEM-9 saved');
        $toast->getByRole('button', ['name' => 'Dismiss'])->click();
        expect($toast)->toHaveCount(0);
        $this->deliver($page);
        expect($page->getByText('PHEM-9 · 2 points'))->toBeVisible();
        self::assertSame(0, $page->evaluate('() => window.questions'));
    }

    public function testEnterInAFieldSavesAndClosesTheModal(): void
    {
        $page = $this->visit('/p/PHEM', as: 'sam@example.com');
        $page->getByRole('link', ['name' => 'Velocity chart on the insights page'])->click();
        $modal = $this->modal($page);
        $this->countQuestions($page);

        $modal->getByLabel('Title')->fill('Velocity chart on the reports page');
        $modal->getByLabel('Title')->press('Enter');

        expect($modal)->toHaveCount(0);
        expect($page->locator('[data-phem-toast]'))->toContainText('PHEM-7 saved');
        $this->deliver($page);
        expect($page->getByRole('link', ['name' => 'Velocity chart on the reports page']))->toBeVisible();
        self::assertSame(0, $page->evaluate('() => window.questions'));
    }

    /**
     * Needs the phemc of the phem release after 0.19.0: phemc 0.19.0 gives no `type` to a bound
     * field with a spread, so the date comes back as a date-time and the date input empties.
     */
    public function testADueDateStaysInItsFieldAfterTheCheckAndTheSave(): void
    {
        $page = $this->visit('/p/PHEM', as: 'sam@example.com');
        $page->getByRole('link', ['name' => 'Offline page for the PWA'])->click();
        $modal = $this->modal($page);
        $due = $modal->getByLabel('Due date');

        $due->fill('2027-03-15');

        // The server checked the draft: the form shows that it is not saved.
        expect($modal->locator('form[data-phem-guard-unsaved="true"]'))->toHaveCount(1);
        expect($due)->toHaveValue('2027-03-15');

        $modal->getByRole('button', ['name' => 'Save task'])->click();

        expect($modal)->toHaveCount(0);
        expect($page->locator('[data-phem-toast]'))->toContainText('PHEM-3 saved');

        $page->getByRole('link', ['name' => 'Offline page for the PWA'])->click();
        expect($due)->toHaveValue('2027-03-15');
        self::assertSame('2027-03-15', $due->inputValue());
    }

    public function testSaveOnTheTaskPageGoesToTheBoard(): void
    {
        $page = $this->visit('/p/PHEM/t/10', as: 'mo@example.com');

        $page->getByRole('button', ['name' => 'Save task'])->click();

        expect($page->getByRole('heading', ['name' => 'Phem Demo', 'level' => 1]))->toBeVisible();
        self::assertStringEndsWith('/p/PHEM', $page->url());
        expect($page->locator('[data-phem-toast]'))->toContainText('PHEM-10 saved');
    }

    public function testCancelOnTheTaskPageGoesToTheBoard(): void
    {
        $page = $this->visit('/p/PHEM/t/10', as: 'mo@example.com');

        $page->getByRole('button', ['name' => 'Cancel'])->click();

        expect($page->getByRole('heading', ['name' => 'Phem Demo', 'level' => 1]))->toBeVisible();
        self::assertStringEndsWith('/p/PHEM', $page->url());
        expect($page->locator('[data-phem-toast]'))->toHaveCount(0);
    }

    public function testThePrioritySliderHasAMarkForEachPriority(): void
    {
        $page = $this->visit('/p/PHEM/t/10', as: 'mo@example.com');
        $slider = $page->locator('[data-slot="slider"]');

        self::assertSame(['1', '2', '3', '4', '5'], $slider->locator('[aria-hidden="true"] > span')->evaluateAll('(marks) => marks.map((mark) => mark.textContent.trim())'));

        // A step is one priority.
        $thumb = $slider->getByRole('slider', ['name' => 'Priority']);
        $thumb->focus();
        $thumb->press('ArrowLeft');
        expect($thumb)->toHaveAttribute('aria-valuenow', '3');
    }

    public function testAColumnShowsTheNumberOfItsShownTasks(): void
    {
        $page = $this->visit('/p/PHEM', as: 'ana@example.com');
        $badge = $page->getByRole('region', ['name' => 'To do'])->locator('h2 + span');
        $cards = $page->getByRole('list', ['name' => 'To do', 'exact' => true])->getByRole('listitem');

        self::assertSame((string) $cards->count(), $this->text($badge));

        // A search shows fewer cards, and the badge counts them.
        $page->getByRole('searchbox', ['name' => 'Search the tasks'])->fill('PWA');
        expect($cards)->toHaveCount(2);
        expect($badge)->toHaveText('2');
    }

    public function testAReloadOfTheModalShowsTheTaskAsAFullPage(): void
    {
        $page = $this->visit('/p/PHEM', as: 'ana@example.com');
        $page->getByRole('link', ['name' => 'Filters in the URL'])->click();
        expect($this->modal($page)->getByRole('heading', ['name' => 'Filters in the URL']))->toBeVisible();

        $page->reload();

        // The URL of the modal is the URL of the task: the page has the app shell and no modal.
        expect($page->getByRole('main')->getByRole('heading', ['name' => 'Filters in the URL', 'level' => 1]))->toBeVisible();
        expect($this->modal($page))->toHaveCount(0);
        expect($page->getByRole('link', ['name' => '← Phem Demo']))->toBeVisible();
        self::assertMatchesRegularExpression('#/p/PHEM/t/13$#', $page->url());
    }

    public function testAMoveOfAnotherMemberShowsOnTheOpenTask(): void
    {
        // PHEM-10 is the last card of To do.
        $ana = $this->visitInNewBrowser('/p/PHEM/t/10', as: 'ana@example.com');
        $header = $ana->locator('article header');
        expect($header->getByText('To do', ['exact' => true]))->toBeVisible();
        $mo = $this->visit('/p/PHEM', as: 'mo@example.com');

        try {
            $mo->getByRole('button', ['name' => 'Actions of PHEM-10'])->click();
            $mo->getByRole('menuitem', ['name' => 'Move to'])->click();
            $mo->getByRole('menuitem', ['name' => 'Review'])->click();
            expect($mo->locator('[data-phem-toast]'))->toContainText('PHEM-10 moved');

            $this->deliver($ana);

            expect($header->getByText('Review', ['exact' => true]))->toBeVisible();
            self::assertSame(0, $header->getByText('To do', ['exact' => true])->count());
        } finally {
            // The card goes back to the end of To do, for the tests that follow.
            $this->move('PHEM-10', 'To do', 'mo@example.com');
        }
    }

    /** Counts the questions of the guard (window.confirm()) in window.questions. */
    private function countQuestions(PageInterface $page): void
    {
        expect($this->modal($page))->toBeVisible();
        $page->evaluate('() => { window.questions = 0; window.confirm = () => { window.questions++; return true } }');
    }
}
