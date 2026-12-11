<?php

declare(strict_types=1);

namespace App\Tests\E2e;

use App\Repository\ProjectRepository;
use Doctrine\ORM\EntityManagerInterface;
use Phem\Cache\MemoryCachePurger;

use function Playwright\Testing\expect;

final class PublicPageTest extends E2eTestCase
{
    public function testAGuestSeesThePublicBoard(): void
    {
        $page = $this->visit('/public/PHEM');

        expect($page->getByRole('heading', ['name' => 'Phem Demo', 'level' => 1]))->toBeVisible();
        expect($page->getByRole('button', ['name' => 'In progress ·']))->toHaveAttribute('aria-expanded', 'true');
        expect($page->getByRole('list', ['name' => 'In progress'])->getByRole('listitem')->first())->toBeVisible();
        expect($page->getByRole('link', ['name' => 'Sign in']))->toBeVisible();
        self::assertSame('Phem Demo · Tasks', $page->title());
    }

    public function testTheSettingsOfAPublicProjectLinkThePublicPage(): void
    {
        $page = $this->visit('/p/PHEM/settings', as: 'mo@example.com');

        $page->getByRole('link', ['name' => 'Open the public page'])->click();

        expect($page->getByRole('heading', ['name' => 'Phem Demo', 'level' => 1]))->toBeVisible();
        self::assertStringEndsWith('/public/PHEM', $page->url());
    }

    public function testTheSharedCacheKeepsThePage(): void
    {
        $response = $this->get('/public/PHEM');

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('public, s-maxage=1800', $response->headers->get('Cache-Control'));
        self::assertMatchesRegularExpression('/^phem:\S+, phem:\S+$/', (string) $response->headers->get('Surrogate-Key'));
        self::assertSame([], $response->headers->getCookies());
    }

    public function testAPrivateProjectHasNoPublicPage(): void
    {
        self::assertSame(404, $this->get('/public/WEB')->getStatusCode());
    }

    public function testAChangeOfTheProjectPurgesThePage(): void
    {
        $tags = explode(', ', (string) $this->get('/public/PHEM')->headers->get('Surrogate-Key'));

        $page = $this->visit('/p/PHEM/settings', as: 'ana@example.com');
        $page->getByRole('main')->getByLabel('Name', ['exact' => true])->fill('Phem Demo Board');
        $page->getByRole('button', ['name' => 'Save', 'exact' => true])->click();
        expect($page->locator('[data-phem-toast]'))->toContainText('Phem Demo Board saved');

        $purger = static::getContainer()->get('phem.test.cache_purger');
        self::assertInstanceOf(MemoryCachePurger::class, $purger);
        self::assertNotSame([], array_intersect($tags, $purger->tags()));

        $public = $this->visitInNewBrowser('/public/PHEM');
        expect($public->getByRole('heading', ['name' => 'Phem Demo Board', 'level' => 1]))->toBeVisible();
    }

    public function testAColumnClosesAndTheNoteAboutTheCacheOpens(): void
    {
        $page = $this->visit('/public/PHEM');
        $note = $page->getByText('The HTTP cache keeps this page, so it opens without PHP.');
        $done = $page->getByRole('button', ['name' => 'Done ·']);
        expect($note)->toBeHidden();
        expect($page->getByRole('list', ['name' => 'Done'])->getByRole('listitem')->first())->toBeVisible();

        $page->getByRole('button', ['name' => 'How this page is fast'])->click();
        expect($note)->toBeVisible();

        $done->click();

        expect($done)->toHaveAttribute('aria-expanded', 'false');
        expect($page->getByRole('list', ['name' => 'Done']))->toBeHidden();
        // The other columns stay open.
        expect($page->getByRole('list', ['name' => 'In progress'])->getByRole('listitem')->first())->toBeVisible();
        self::assertSame('true', $page->getByRole('button', ['name' => 'In progress ·'])->getAttribute('aria-expanded'));
    }

    public function testASignInLinkTakesAGuestToTheSignInPage(): void
    {
        $page = $this->visit('/public/PHEM');

        $page->getByRole('link', ['name' => 'Sign in'])->click();

        expect($page->getByRole('heading', ['name' => 'Sign in']))->toBeVisible();
        self::assertStringEndsWith('/login', $page->url());
    }

    public function testTheNameOfTheAppTakesAGuestToTheHomePage(): void
    {
        $page = $this->visit('/public/PHEM');

        $page->getByRole('banner')->getByRole('link', ['name' => 'TASKS', 'exact' => true])->click();

        expect($page->getByRole('heading', ['name' => 'What the demo shows']))->toBeVisible();
        self::assertStringEndsWith('/', $page->url());
    }

    protected function tearDown(): void
    {
        // The other tests show the name of AppFixtures.
        $container = static::getContainer();
        $container->get(ProjectRepository::class)->findOneBy(['key' => 'PHEM'])?->rename('Phem Demo');
        $container->get(EntityManagerInterface::class)->flush();

        parent::tearDown();
    }
}
