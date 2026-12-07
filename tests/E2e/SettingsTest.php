<?php

declare(strict_types=1);

namespace App\Tests\E2e;

use function Playwright\Testing\expect;

final class SettingsTest extends E2eTestCase
{
    public function testAnAdminChangesTheWipLimitOfAColumn(): void
    {
        $page = $this->visit('/p/PHEM/settings', as: 'ana@example.com');

        expect($page->getByRole('link', ['name' => 'Settings']))->toHaveAttribute('aria-current', 'page');

        $page->getByRole('button', ['name' => 'Raise the limit of To do'])->click();
        expect($page->getByLabel('To do', ['exact' => true]))->toHaveValue('1');
        $page->getByRole('button', ['name' => 'Save limits'])->click();
        expect($page->locator('[data-phem-toast]'))->toContainText('WIP limits saved');

        $page->reload();
        self::assertSame('1', $page->getByLabel('To do', ['exact' => true])->inputValue());
    }

    public function testAMemberSeesTheSettingsButCannotChangeThem(): void
    {
        $page = $this->visit('/p/PHEM/settings', as: 'mo@example.com');

        expect($page->getByText('Only the admins of Phem Demo can change these settings.'))->toBeVisible();
        expect($page->getByLabel('Name'))->toBeDisabled();
        expect($page->getByRole('button', ['name' => 'Save']))->toHaveCount(0);
        expect($page->getByRole('heading', ['name' => 'Danger zone']))->toHaveCount(0);
        self::assertSame('Phem Demo', $page->getByLabel('Name')->inputValue());
    }

    public function testTheLastAdminCannotGiveUpTheRole(): void
    {
        $page = $this->visit('/p/WEB/settings', as: 'sam@example.com');

        $sam = $page->getByRole('radiogroup', ['name' => 'Sam Rivera']);
        $sam->getByRole('radio', ['name' => 'Member'])->click();
        $page->getByRole('button', ['name' => 'Save roles'])->click();

        expect($page->getByRole('alert'))->toHaveText('Keep at least one admin.');
        $page->reload();
        self::assertSame('true', $page->getByRole('radiogroup', ['name' => 'Sam Rivera'])->getByRole('radio', ['name' => 'Admin'])->getAttribute('aria-checked'));
    }

    public function testAnAdminArchivesTheDoneTasksAfterTheAlert(): void
    {
        $page = $this->visit('/p/WEB/settings', as: 'sam@example.com');

        $page->getByRole('button', ['name' => 'Archive the done tasks'])->click();
        $alert = $page->getByRole('alertdialog');
        expect($alert)->toBeVisible();
        $alert->getByRole('button', ['name' => 'Archive'])->click();

        expect($page->locator('[data-phem-toast]'))->toContainText('Done is empty');
        expect($page->getByRole('button', ['name' => 'Archive the done tasks']))->toBeDisabled();

        $board = $this->visit('/p/WEB', as: 'sam@example.com');
        expect($board->getByRole('heading', ['name' => 'Website', 'level' => 1]))->toBeVisible();
        self::assertSame(0, $board->getByRole('list', ['name' => 'Done'])->getByRole('listitem')->count());
    }

    public function testARenameShowsTheNewNameOnThePage(): void
    {
        $page = $this->visit('/p/WEB/settings', as: 'sam@example.com');

        $page->getByLabel('Name', ['exact' => true])->fill('Website and docs');
        $page->getByRole('button', ['name' => 'Save', 'exact' => true])->click();

        expect($page->locator('[data-phem-toast]'))->toContainText('Website and docs saved');
        expect($page->getByRole('link', ['name' => '← Website and docs']))->toBeVisible();
        self::assertSame('Settings · Website and docs · Tasks Manager', $page->title());
    }
}
