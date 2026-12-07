<?php

declare(strict_types=1);

namespace App\Tests\E2e;

use Playwright\Page\PageInterface;

use function Playwright\Testing\expect;

final class ProfileTest extends E2eTestCase
{
    public function testTheAccountMenuOpensTheProfileOfTheUser(): void
    {
        $page = $this->visit('/projects', as: 'ana@example.com');

        $page->getByRole('menuitem', ['name' => 'Account of Ana Novak'])->click();
        $page->getByRole('menuitem', ['name' => 'Profile'])->click();

        expect($page->getByRole('heading', ['name' => 'Ana Novak', 'level' => 1]))->toBeVisible();
        expect($page->getByRole('main')->getByText('ana@example.com'))->toBeVisible();
        self::assertStringEndsWith('/me', $page->url());
    }

    public function testTheSwitchTurnsTheDarkThemeOnAndTheThemeStaysAfterAReload(): void
    {
        $page = $this->visit('/me', as: 'ana@example.com');
        $html = $page->locator('html');
        $switch = $page->getByRole('switch', ['name' => 'Dark mode']);

        expect($html)->toHaveAttribute('data-theme', 'light');
        expect($switch)->toHaveAttribute('aria-checked', 'false');

        $switch->click();

        expect($html)->toHaveAttribute('data-theme', 'dark');
        // The theme control of the header follows the switch.
        expect($page->getByRole('radiogroup', ['name' => 'Theme']))->toHaveAttribute('data-preference', 'dark');

        $page->reload();

        expect($html)->toHaveAttribute('data-theme', 'dark');
        expect($switch)->toHaveAttribute('aria-checked', 'true');
        self::assertSame('#141414', $this->color($page, 'paper'));
    }

    public function testAPaletteStaysAfterAReloadAndOnTheOtherPages(): void
    {
        $page = $this->visit('/me', as: 'ana@example.com');
        $html = $page->locator('html');
        $palettes = $page->getByRole('radiogroup', ['name' => 'Palette']);

        expect($html)->toHaveAttribute('data-palette', 'classic');
        expect($palettes->getByRole('radio', ['name' => 'Classic']))->toBeChecked();

        $palettes->getByRole('radio', ['name' => 'Candy'])->check();

        expect($html)->toHaveAttribute('data-palette', 'candy');

        $page->reload();

        expect($html)->toHaveAttribute('data-palette', 'candy');
        expect($palettes->getByRole('radio', ['name' => 'Candy']))->toBeChecked();

        $projects = $this->visit('/projects', as: 'ana@example.com');
        expect($projects->locator('html'))->toHaveAttribute('data-palette', 'candy');
        self::assertSame('#ff8fab', $this->color($projects, 'signal'));
    }

    public function testTheProfileSendsAGuestToSignIn(): void
    {
        $page = $this->visit('/me');

        expect($page->getByRole('heading', ['name' => 'Sign in']))->toBeVisible();
        self::assertStringEndsWith('/login', $page->url());
    }

    /** The value of a color of the design system (app.css) on the page. */
    private function color(PageInterface $page, string $name): string
    {
        return $page->evaluate(\sprintf('getComputedStyle(document.documentElement).getPropertyValue("--color-%s").trim()', $name));
    }
}
