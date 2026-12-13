<?php

declare(strict_types=1);

namespace App\Tests\E2e;

use Playwright\Page\PageInterface;

use function Playwright\Testing\expect;

final class CommentsTest extends E2eTestCase
{
    public function testACommentShowsUpForAnotherMemberAndItsAuthorDeletesIt(): void
    {
        $sam = $this->visitInNewBrowser('/p/PHEM/t/14', as: 'sam@example.com');
        $mo = $this->visit('/p/PHEM/t/14', as: 'mo@example.com');
        $this->comments($sam);
        $comments = $this->comments($mo);
        expect($comments->getByRole('listitem'))->toHaveCount(2);

        $mo->getByLabel('Add a comment')->fill('The feed loads the older comments too.');
        $mo->getByRole('button', ['name' => 'Comment', 'exact' => true])->click();

        expect($comments->getByRole('listitem'))->toHaveCount(3);
        expect($comments->getByRole('listitem')->last())->toContainText('The feed loads the older comments too.');
        expect($mo->getByLabel('Add a comment'))->toHaveValue('');

        // The comment shows at the end in the browser of Sam, with no Delete button. The push
        // refreshes the count of the two pages.
        $this->deliver($sam, $mo);
        expect($mo->getByRole('tab', ['name' => 'Comments']))->toContainText('3');
        $last = $this->comments($sam)->getByRole('listitem')->last();
        expect($last)->toContainText('The feed loads the older comments too.');
        expect($last->getByRole('button', ['name' => 'Delete your comment']))->toHaveCount(0);
        expect($sam->getByRole('tab', ['name' => 'Comments']))->toContainText('3');

        $comments->getByRole('listitem')->last()->getByRole('button', ['name' => 'Delete your comment'])->click();

        expect($comments->getByRole('listitem'))->toHaveCount(2);
        $this->deliver($sam, $mo);
        expect($mo->getByRole('tab', ['name' => 'Comments']))->toContainText('2');
        expect($this->comments($sam)->getByRole('listitem'))->toHaveCount(2);
        self::assertStringNotContainsString('The feed loads the older comments too.', $this->text($this->comments($sam)));
    }

    public function testAnEmptyCommentShowsAnError(): void
    {
        $page = $this->visit('/p/PHEM/t/13', as: 'ana@example.com');
        $this->comments($page);

        $page->getByRole('button', ['name' => 'Comment', 'exact' => true])->click();

        expect($page->getByText('Write a comment first.'))->toBeVisible();

        // The task keeps its one comment.
        self::assertSame(1, $page->locator('ol[aria-label="Comments"] > li')->count());
    }

    public function testACommentShowsInTheActivityOfTheProject(): void
    {
        $page = $this->visit('/p/PHEM/t/13', as: 'mo@example.com');
        $comments = $this->comments($page);
        $page->getByLabel('Add a comment')->fill('A link with ?who=mine opens my tasks.');
        $page->getByRole('button', ['name' => 'Comment', 'exact' => true])->click();
        expect($comments->getByRole('listitem'))->toHaveCount(2);

        $page->getByRole('link', ['name' => 'Activity'])->click();

        $first = $page->getByRole('list', ['name' => 'Activity'])->getByRole('listitem')->first();
        expect($first)->toContainText('commented on');
        self::assertStringContainsString('Mo Haddad commented on PHEM-13', $this->text($first));

        // The author deletes the comment: the other tests need the comments of AppFixtures.
        $first->getByRole('link')->click();
        $comments = $this->comments($page);
        $comments->getByRole('listitem')->last()->getByRole('button', ['name' => 'Delete your comment'])->click();

        expect($comments->getByRole('listitem'))->toHaveCount(1);
        self::assertStringNotContainsString('A link with ?who=mine opens my tasks.', $this->text($comments));
    }

    /** Opens the Comments tab of the task page, and gives its list. */
    private function comments(PageInterface $page): \Playwright\Locator\LocatorInterface
    {
        $page->getByRole('tab', ['name' => 'Comments'])->click();

        return $page->locator('ol[aria-label="Comments"]');
    }
}
