<?php

declare(strict_types=1);

namespace App\Tests\E2e;

use Playwright\Locator\LocatorInterface;
use Playwright\Page\PageInterface;

use function Playwright\Testing\expect;

final class NewProjectTest extends E2eTestCase
{
    public function testTheMenuItemCreatesAProjectAndOpensItsBoard(): void
    {
        $page = $this->visit('/projects', as: 'mo@example.com');
        $dialog = $this->openDialog($page);

        $dialog->getByLabel('Name')->fill('Mobile app');
        $dialog->getByLabel('Key')->fill('app');
        $dialog->getByLabel('Description')->fill('The app for the phones.');
        $dialog->getByRole('button', ['name' => 'Create project'])->click();

        expect($page->getByRole('heading', ['name' => 'Mobile app', 'level' => 1]))->toBeVisible();
        expect($page->locator('[data-phem-toast]'))->toContainText('Mobile app created');
        self::assertStringEndsWith('/p/APP', $page->url());

        foreach (['To do', 'In progress', 'Review', 'Done'] as $column) {
            expect($page->getByRole('list', ['name' => $column, 'exact' => true]))->toHaveCount(1);
        }

        // The user who creates a project is its admin.
        $settings = $this->visit('/p/APP/settings', as: 'mo@example.com');
        expect($settings->getByRole('button', ['name' => 'Save roles']))->toBeVisible();
        self::assertSame('true', $settings->getByRole('radiogroup', ['name' => 'Mo Haddad'])->getByRole('radio', ['name' => 'Admin'])->getAttribute('aria-checked'));

        // A project with no tasks has its insights.
        $insights = $this->visit('/p/APP/insights', as: 'mo@example.com');
        expect($insights->getByRole('heading', ['name' => 'Insights', 'level' => 1]))->toBeVisible();

        $projects = $this->visit('/projects', as: 'mo@example.com');
        expect($projects->getByRole('link', ['name' => 'Mobile app']))->toBeVisible();
    }

    public function testTheKeyOfAnotherProjectShowsAnErrorAndTheDialogStaysOpen(): void
    {
        $page = $this->visit('/projects', as: 'mo@example.com');
        $dialog = $this->openDialog($page);

        $dialog->getByLabel('Name')->fill('Phem again');
        $dialog->getByLabel('Key')->fill('phem');
        $dialog->getByRole('button', ['name' => 'Create project'])->click();

        expect($dialog->getByText('Another project has this key.'))->toBeVisible();
        expect($dialog->getByRole('textbox', ['name' => 'Key']))->toHaveAttribute('aria-invalid', 'true');
        self::assertStringEndsWith('/projects', $page->url());
        self::assertSame('Phem again', $dialog->getByLabel('Name')->inputValue());
    }

    public function testAProjectNeedsANameAndAKeyOfLettersAndDigits(): void
    {
        $page = $this->visit('/p/PHEM', as: 'mo@example.com');
        $dialog = $this->openDialog($page);

        $dialog->getByLabel('Key')->fill('my app');
        $dialog->getByRole('button', ['name' => 'Create project'])->click();

        expect($dialog->getByText('Give the project a name.'))->toBeVisible();
        expect($dialog->getByText('Use 2 to 10 letters and digits, with a letter first.'))->toBeVisible();
        self::assertStringEndsWith('/p/PHEM', $page->url());
    }

    public function testCancelClosesTheDialog(): void
    {
        $page = $this->visit('/projects', as: 'mo@example.com');
        $dialog = $this->openDialog($page);

        $dialog->getByLabel('Name')->fill('A project that nobody creates');
        $dialog->getByRole('button', ['name' => 'Cancel'])->click();

        expect($dialog)->toBeHidden();
        self::assertStringEndsWith('/projects', $page->url());
    }

    private function openDialog(PageInterface $page): LocatorInterface
    {
        $page->getByRole('menuitem', ['name' => 'Projects'])->click();
        $page->getByRole('menuitem', ['name' => 'New project'])->click();

        $dialog = $page->getByRole('dialog', ['name' => 'New project']);
        expect($dialog)->toBeVisible();

        return $dialog;
    }
}
