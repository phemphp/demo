<?php

declare(strict_types=1);

namespace App\Tests\E2e;

use Symfony\Component\HttpFoundation\Request;

use function Playwright\Testing\expect;

final class PwaTest extends E2eTestCase
{
    public function testTheManifestHasTheNameAndTheIconsOfTheApp(): void
    {
        $response = static::getContainer()->get('kernel')->handle(Request::create('/manifest.webmanifest'));
        $manifest = json_decode((string) $response->getContent(), true, flags: \JSON_THROW_ON_ERROR);

        self::assertSame('Tasks', $manifest['name']);
        self::assertSame('/projects', $manifest['start_url']);
        self::assertSame(['192x192', '512x512', '512x512'], array_column($manifest['icons'], 'sizes'));
    }

    public function testEachPageLinksTheManifest(): void
    {
        $page = $this->visit('/');

        expect($page->locator('link[rel=manifest]'))->toHaveAttribute('href', '/manifest.webmanifest');
        expect($page->locator('meta[name=theme-color]'))->toHaveAttribute('content', '#ffcb2f');
        self::assertSame(1, $page->locator('link[rel=manifest]')->count());
    }

    public function testTheOfflinePageLoadsWithoutASignIn(): void
    {
        $page = $this->visit('/offline');

        expect($page->getByRole('heading', ['name' => 'You are offline']))->toBeVisible();
        expect($page->getByRole('button', ['name' => 'Reload']))->toBeVisible();
        self::assertStringEndsWith('/offline', $page->url());
    }

    public function testTheOfflinePageLinksTheHomePage(): void
    {
        $page = $this->visit('/offline');

        $page->getByRole('link', ['name' => 'TASKS', 'exact' => true])->click();

        expect($page->getByRole('heading', ['name' => 'What the demo shows']))->toBeVisible();
        self::assertStringEndsWith('/', $page->url());
    }

    public function testTheOfflinePageShowsWhenTheBrowserIsOffline(): void
    {
        $page = $this->visitOnServer('/');
        // The service worker keeps the offline page when it installs.
        $page->waitForFunction('() => null !== navigator.serviceWorker.controller');

        $page->context()->setOffline(true);
        $page->getByRole('link', ['name' => 'Open the demo'])->click();

        expect($page->getByRole('heading', ['name' => 'You are offline']))->toBeVisible();
        self::assertStringEndsWith('/projects', $page->url());

        // The Reload button loads the page that the user asked for.
        $page->context()->setOffline(false);
        $page->getByRole('button', ['name' => 'Reload'])->click();

        expect($page->getByRole('heading', ['name' => 'Sign in']))->toBeVisible();
    }

    public function testTheHomePageOpensFromItsCopyWhenTheBrowserIsOffline(): void
    {
        $page = $this->visitOnServer('/');
        $page->waitForFunction('() => null !== navigator.serviceWorker.controller');

        $page->context()->setOffline(true);
        $page->reload();

        expect($page->getByRole('heading', ['name' => 'What the demo shows']))->toBeVisible();
        self::assertSame(0, $page->getByRole('heading', ['name' => 'You are offline'])->count());
    }

    public function testTheInstallButtonWaitsForTheBrowser(): void
    {
        $page = $this->visit('/projects', as: 'ana@example.com');

        // The browser of the tests does not offer to install the app: the button stays hidden.
        expect($page->getByRole('heading', ['name' => 'Projects', 'level' => 1]))->toBeVisible();
        expect($page->locator('[data-controller=phem-install]'))->toBeHidden();
        self::assertSame('', $page->locator('[data-controller=phem-install]')->getAttribute('hidden'));
    }
}
