<?php

declare(strict_types=1);

namespace App\Tests\E2e;

use Playwright\Network\RequestInterface;

use function Playwright\Testing\expect;

final class PrefetchTest extends E2eTestCase
{
    public function testTheBoardLoadsThePagesOfTheMenuBeforeAClick(): void
    {
        $page = $this->visit('/p/PHEM', as: 'ana@example.com');

        $page->waitForFunction(<<<'JS'
            () => ['activity', 'insights', 'settings'].every((name) => performance.getEntriesByType('resource').some((entry) => entry.name.endsWith('/p/PHEM/' + name)))
            JS);

        // The cards load nothing: a phem:modal link does not show a prefetched page.
        $preloads = array_filter($page->requests(), static fn (RequestInterface $request): bool => '1' === $request->headerValue('x-phem-preload'));
        $paths = array_map(static fn (RequestInterface $request): string => (string) parse_url($request->url(), \PHP_URL_PATH), $preloads);
        sort($paths);
        self::assertSame(['/p/PHEM/activity', '/p/PHEM/insights', '/p/PHEM/settings'], $paths);

        $page->getByRole('link', ['name' => 'Activity', 'exact' => true])->click();

        expect($page->getByRole('heading', ['name' => 'Activity', 'level' => 1]))->toBeVisible();
        expect($page->getByRole('list', ['name' => 'Activity'])->getByRole('listitem'))->toHaveCount(20);
    }
}
