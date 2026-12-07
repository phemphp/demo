<?php

declare(strict_types=1);

namespace App\Tests\E2e;

use App\Repository\ProjectRepository;
use Doctrine\ORM\EntityManagerInterface;
use Phem\Cache\MemoryCachePurger;
use Symfony\Component\HttpFoundation\{Request, Response};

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
        self::assertSame('Phem Demo · Tasks Manager', $page->title());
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
        $page->getByLabel('Name', ['exact' => true])->fill('Phem Demo Board');
        $page->getByRole('button', ['name' => 'Save', 'exact' => true])->click();
        expect($page->locator('[data-phem-toast]'))->toContainText('Phem Demo Board saved');

        $purger = static::getContainer()->get('phem.test.cache_purger');
        self::assertInstanceOf(MemoryCachePurger::class, $purger);
        self::assertNotSame([], array_intersect($tags, $purger->tags()));

        $public = $this->visitInNewBrowser('/public/PHEM');
        expect($public->getByRole('heading', ['name' => 'Phem Demo Board', 'level' => 1]))->toBeVisible();
    }

    protected function tearDown(): void
    {
        // The other tests show the name of AppFixtures.
        $container = static::getContainer();
        $container->get(ProjectRepository::class)->findOneBy(['key' => 'PHEM'])?->rename('Phem Demo');
        $container->get(EntityManagerInterface::class)->flush();

        parent::tearDown();
    }

    /** A request without the browser: its headers are the headers that the HTTP cache reads. */
    private function get(string $path): Response
    {
        return static::getContainer()->get('kernel')->handle(Request::create($path));
    }
}
