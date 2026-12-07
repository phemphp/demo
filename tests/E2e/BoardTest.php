<?php

declare(strict_types=1);

namespace App\Tests\E2e;

use Playwright\Locator\LocatorInterface;
use Playwright\Page\PageInterface;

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

        expect($mo->locator('[data-phem-toast]'))->toContainText('saved');
        $this->deliver($mo, $ana);
        expect($this->modal($mo)->getByRole('heading', ['name' => 'Open a task in a modal']))->toBeVisible();

        // The board of Ana shows the new title, and a toast says who changed it.
        expect($ana->getByRole('link', ['name' => 'Open a task in a modal']))->toBeVisible();
        expect($ana->locator('[data-phem-toast]'))->toContainText('Mo edited');
        self::assertStringEndsWith('/p/PHEM', $ana->url());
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

    private function modal(PageInterface $page): LocatorInterface
    {
        return $page->locator('dialog[data-phem-modal-route]');
    }
}
