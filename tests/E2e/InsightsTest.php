<?php

declare(strict_types=1);

namespace App\Tests\E2e;

use function Playwright\Testing\expect;

final class InsightsTest extends E2eTestCase
{
    public function testTheMetersShowTheLoadOfEachColumnAgainstItsLimit(): void
    {
        $page = $this->visit('/p/PHEM/insights', as: 'ana@example.com');

        expect($page->getByRole('link', ['name' => 'Insights']))->toHaveAttribute('aria-current', 'page');

        // The last column holds the done tasks: it has no meter.
        $meters = $page->getByRole('meter');
        expect($meters)->toHaveCount(3);
        expect($page->getByRole('meter', ['name' => 'Done']))->toHaveCount(0);

        // In progress has a limit of 4 tasks: the text says it, and the value stays in the range
        // of the meter, also over the limit.
        $inProgress = $page->getByRole('meter', ['name' => 'In progress']);
        self::assertMatchesRegularExpression('/^\d+ tasks? of 4/', (string) $inProgress->getAttribute('aria-valuetext'));
        self::assertLessThanOrEqual((int) $inProgress->getAttribute('aria-valuemax'), (int) $inProgress->getAttribute('aria-valuenow'));
    }

    public function testTheMetersFollowAMoveOfAnotherMemberAtTheNextPoll(): void
    {
        $ana = $this->visit('/p/PHEM/insights', as: 'ana@example.com');
        $ana->clock()->install();
        $ana->reload();

        $review = $ana->getByRole('meter', ['name' => 'Review']);
        $before = (int) $review->getAttribute('aria-valuenow');

        // Another member moves a card: no push reaches the meters, only the next poll.
        $this->move('PHEM-2', 'Review', 'mo@example.com');

        $ana->clock()->runFor(10000);

        expect($review)->toHaveAttribute('aria-valuenow', (string) ($before + 1));
        self::assertStringContainsString(($before + 1).' tasks', $this->text($review));
    }

    public function testTheWorkloadListsTheTasksOfEachMember(): void
    {
        $page = $this->visit('/p/PHEM/insights', as: 'ana@example.com');

        // The Suspense renders the report after the page: its fallback goes away.
        expect($page->getByText('Counting the tasks of each member…'))->toHaveCount(0);
        expect($page->getByRole('progressbar', ['name' => 'Done']))->toBeVisible();

        $trigger = $page->getByRole('button', ['name' => 'Mo Haddad ·']);
        $trigger->click();
        expect($trigger)->toHaveAttribute('aria-expanded', 'true');

        $page->getByRole('link', ['name' => 'Assignee combobox with server results'])->click();
        $modal = $this->modal($page);
        expect($modal->getByLabel('Title'))->toHaveValue('Assignee combobox with server results');
        self::assertStringEndsWith('/p/PHEM/t/2', $page->url());
    }
}
