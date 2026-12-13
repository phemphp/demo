<?php

declare(strict_types=1);

namespace App\Tests\E2e;

use function Playwright\Testing\expect;

final class SettingsTest extends E2eTestCase
{
    public function testAMemberSeesTheSettingsButCannotChangeThem(): void
    {
        $page = $this->visit('/p/PHEM/settings', as: 'mo@example.com');

        expect($page->getByRole('link', ['name' => 'Settings']))->toHaveAttribute('aria-current', 'page');

        expect($page->getByText('Only the admins of Phem Demo can change these settings.'))->toBeVisible();
        expect($page->getByRole('main')->getByLabel('Name'))->toBeDisabled();
        expect($page->getByRole('button', ['name' => 'Save']))->toHaveCount(0);
        expect($page->getByRole('heading', ['name' => 'Danger zone']))->toHaveCount(0);
        self::assertSame('Phem Demo', $page->getByRole('main')->getByLabel('Name')->inputValue());
    }

    public function testASecondSaveOfTheRolesUpdatesTheToastOfTheFirstSave(): void
    {
        $page = $this->visit('/p/WEB/settings', as: 'sam@example.com');
        $toasts = $page->locator('[data-phem-toast]');

        $page->getByRole('button', ['name' => 'Save roles'])->click();
        expect($toasts)->toContainText('Roles saved');
        expect($toasts)->not()->toHaveAttribute('data-updated', '');

        // The toast of the first save is still on the screen: it pulses, and no second toast shows.
        $page->getByRole('button', ['name' => 'Save roles'])->click();
        expect($toasts)->toHaveAttribute('data-updated', '');
        expect($toasts)->toHaveCount(1);
        self::assertStringContainsString('toast-pulse', $toasts->evaluate('(toast) => getComputedStyle(toast).animationName'));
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

    public function testAnAdminMakesTheBoardPublicAndPrivateAgain(): void
    {
        $page = $this->visit('/p/WEB/settings', as: 'sam@example.com');
        $public = $page->getByRole('switch', ['name' => 'Public board']);
        $link = $page->getByRole('link', ['name' => 'Open the public page']);
        expect($public)->toHaveAttribute('aria-checked', 'false');
        expect($link)->toHaveCount(0);

        $public->click();
        $page->getByRole('button', ['name' => 'Save', 'exact' => true])->click();

        expect($page->locator('[data-phem-toast]')->filter(['hasText' => 'Anyone with the link can see the board.']))->toBeVisible();
        expect($link)->toBeVisible();
        self::assertSame(200, $this->get('/public/WEB')->getStatusCode());

        $public->click();
        $page->getByRole('button', ['name' => 'Save', 'exact' => true])->click();

        expect($page->locator('[data-phem-toast]')->filter(['hasText' => 'Only the members can see the board.']))->toBeVisible();
        expect($link)->toHaveCount(0);
        self::assertSame(404, $this->get('/public/WEB')->getStatusCode());
    }

    public function testAProjectNeedsAName(): void
    {
        $page = $this->visit('/p/PHEM/settings', as: 'ana@example.com');
        $name = $page->getByRole('main')->getByLabel('Name', ['exact' => true]);

        $name->fill('   ');
        $page->getByRole('button', ['name' => 'Save', 'exact' => true])->click();

        expect($page->getByText('Give the project a name.'))->toBeVisible();
        expect($page->locator('[data-phem-toast]'))->toHaveCount(0);

        $page->reload();
        self::assertSame('Phem Demo', $name->inputValue());
    }

    public function testARenameShowsTheNewNameOnThePage(): void
    {
        $page = $this->visit('/p/WEB/settings', as: 'sam@example.com');

        $page->getByRole('main')->getByLabel('Name', ['exact' => true])->fill('Website and docs');
        $page->getByRole('button', ['name' => 'Save', 'exact' => true])->click();

        expect($page->locator('[data-phem-toast]'))->toContainText('Website and docs saved');
        expect($page->getByRole('link', ['name' => '← Website and docs']))->toBeVisible();
        self::assertSame('Settings · Website and docs · Tasks', $page->title());
    }
}
