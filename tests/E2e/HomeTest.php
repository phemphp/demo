<?php

declare(strict_types=1);

namespace App\Tests\E2e;

use function Playwright\Testing\expect;

final class HomeTest extends E2eTestCase
{
    public function testAGuestGoesFromTheHomePageToTheSignInAndBack(): void
    {
        $page = $this->visit('/');

        $page->getByRole('banner')->getByRole('link', ['name' => 'Sign in'])->click();

        expect($page->getByRole('heading', ['name' => 'Sign in']))->toBeVisible();
        self::assertStringEndsWith('/login', $page->url());

        $page->getByRole('link', ['name' => 'TASKS', 'exact' => true])->click();

        expect($page->getByRole('heading', ['name' => 'What the demo shows']))->toBeVisible();
        self::assertStringEndsWith('/', $page->url());
    }

    public function testTheDemoLinkAsksAGuestToSignIn(): void
    {
        $page = $this->visit('/');

        $page->getByRole('link', ['name' => 'Open the demo'])->click();

        expect($page->getByRole('heading', ['name' => 'Sign in']))->toBeVisible();
        self::assertStringEndsWith('/login', $page->url());
    }

    public function testTheDemoLinkOpensTheProjectsOfAUser(): void
    {
        $page = $this->visit('/', as: 'ana@example.com');

        $page->getByRole('link', ['name' => 'Open the demo'])->click();

        expect($page->getByRole('heading', ['name' => 'Projects', 'level' => 1]))->toBeVisible();
        self::assertStringEndsWith('/projects', $page->url());

        $page->getByRole('menuitem', ['name' => 'Help'])->click();
        $page->getByRole('menuitem', ['name' => 'About this demo'])->click();

        expect($page->getByRole('heading', ['name' => 'What the demo shows']))->toBeVisible();
    }

    public function testTheHomePageLinksThePublicBoards(): void
    {
        $page = $this->visit('/');
        $boards = $page->getByRole('region', ['name' => 'Public boards']);

        // WEB is a private project.
        self::assertSame(0, $boards->getByRole('link', ['name' => 'Website'])->count());
        $boards->getByRole('link', ['name' => 'Phem Demo'])->click();

        expect($page->getByRole('heading', ['name' => 'Phem Demo', 'level' => 1]))->toBeVisible();
        self::assertStringEndsWith('/public/PHEM', $page->url());
    }

    public function testTheMenuOfTheHeaderOpensAPublicBoard(): void
    {
        $page = $this->visit('/');
        $demo = $page->getByRole('navigation', ['name' => 'Site'])->getByRole('button', ['name' => 'Demo']);
        $link = $page->getByRole('link', ['name' => 'Public board of Phem Demo']);
        expect($link)->toBeHidden();

        $demo->click();
        expect($link)->toBeVisible();

        // Escape closes the menu and gives the focus back to its trigger.
        $page->keyboard()->press('Escape');
        expect($link)->toBeHidden();
        expect($demo)->toBeFocused();

        $demo->click();
        $link->click();

        expect($page->getByRole('heading', ['name' => 'Phem Demo', 'level' => 1]))->toBeVisible();
        self::assertStringEndsWith('/public/PHEM', $page->url());
    }

    public function testTheSharedCacheKeepsTheHomePage(): void
    {
        $response = $this->get('/');

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('public, s-maxage=1800', $response->headers->get('Cache-Control'));
        self::assertSame([], $response->headers->getCookies());
    }

    public function testThePhemMenuOfTheHeaderLinksTheDocs(): void
    {
        $page = $this->visit('/');
        $link = $page->getByRole('link', ['name' => 'Tutorial']);
        expect($link)->toBeHidden();

        $page->getByRole('navigation', ['name' => 'Site'])->getByRole('button', ['name' => 'Phem'])->click();

        expect($link)->toBeVisible();
        expect($link)->toHaveAttribute('href', 'https://phem.dev/tutorial/');
        expect($link)->toHaveAttribute('target', '_blank');
        self::assertSame('https://github.com/phemphp/demo', $page->getByRole('navigation', ['name' => 'Site'])->getByRole('link', ['name' => 'Source of this demo'])->getAttribute('href'));
    }

    public function testTheThemeControlGoesFromLightToDarkToAutoAndTheThemeStays(): void
    {
        $page = $this->visit('/');
        $html = $page->locator('html');
        $theme = $page->getByRole('radiogroup', ['name' => 'Theme']);
        expect($theme)->toHaveAttribute('data-preference', 'system');
        expect($html)->toHaveAttribute('data-theme', 'light');

        // Each press picks the next theme.
        $theme->click();
        expect($theme)->toHaveAttribute('data-preference', 'light');
        $theme->click();
        expect($theme)->toHaveAttribute('data-preference', 'dark');
        expect($html)->toHaveAttribute('data-theme', 'dark');

        // The sign-in page has the theme too, after a full load.
        $login = $this->visit('/login');
        expect($login->locator('html'))->toHaveAttribute('data-theme', 'dark');
        $theme = $login->getByRole('radiogroup', ['name' => 'Theme']);
        expect($theme)->toHaveAttribute('data-preference', 'dark');

        $theme->click();
        expect($theme)->toHaveAttribute('data-preference', 'system');
        self::assertSame('light', $login->locator('html')->getAttribute('data-theme'));
    }

    public function testTheHomePageShowsWhatTheDemoDoes(): void
    {
        $page = $this->visit('/');
        $features = $page->getByRole('region', ['name' => 'What the demo shows'])->getByRole('heading', ['level' => 3]);

        expect($features)->toHaveCount(6);
        expect($page->getByRole('link', ['name' => 'Read the Phem docs']))->toHaveAttribute('href', 'https://phem.dev/');
        self::assertSame('Home · Tasks', $page->title());
    }
}
