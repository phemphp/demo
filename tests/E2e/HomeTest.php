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

        $page->getByRole('link', ['name' => 'Tasks Manager'])->click();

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
}
