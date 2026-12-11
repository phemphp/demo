<?php

declare(strict_types=1);

namespace App\Tests\E2e;

use Playwright\Page\PageInterface;

use function Playwright\Testing\expect;

final class FiltersTest extends E2eTestCase
{
    public function testAFilteredLinkOpensTheSameView(): void
    {
        $page = $this->visit('/p/PHEM?who=me&label=UI', as: 'ana@example.com');

        self::assertSame(['Keyboard shortcuts: / and c', 'Filters in the URL', 'Dark theme'], $this->cards($page));
        expect($page->getByRole('button', ['name' => 'Mine']))->toHaveAttribute('aria-pressed', 'true');
        expect($page->getByRole('combobox', ['name' => 'Label']))->toContainText('UI');
        expect($page->getByText('hidden by the filters'))->toBeVisible();
    }

    public function testTheAssigneeTogglesFilterAndASecondPressShowsAnyoneAgain(): void
    {
        $page = $this->visit('/p/PHEM', as: 'ana@example.com');
        $toolbar = $page->getByRole('toolbar', ['name' => 'Filters']);
        $mine = $toolbar->getByRole('button', ['name' => 'Mine']);
        $nobody = $toolbar->getByRole('button', ['name' => 'Nobody']);
        $all = \count($this->cards($page));

        $mine->click();
        $page->waitForURL('**/p/PHEM?who=me');
        expect($mine)->toHaveAttribute('aria-pressed', 'true');
        expect($page->getByText('hidden by the filters'))->toBeVisible();

        // The arrow keys move the focus in the toolbar, and Space presses the toggle with the focus.
        $mine->press('ArrowRight');
        expect($nobody)->toBeFocused();
        $page->keyboard()->press('Space');
        $page->waitForURL('**/p/PHEM?who=nobody');
        expect($nobody)->toHaveAttribute('aria-pressed', 'true');
        expect($mine)->toHaveAttribute('aria-pressed', 'false');

        $nobody->click();
        $page->waitForURL('**/p/PHEM');
        expect($nobody)->toHaveAttribute('aria-pressed', 'false');
        expect($page->getByText('hidden by the filters'))->toHaveCount(0);
        self::assertCount($all, $this->cards($page));
    }

    public function testTheLabelSelectFiltersAtOnce(): void
    {
        $page = $this->visit('/p/PHEM', as: 'mo@example.com');

        $page->getByRole('combobox', ['name' => 'Label'])->click();
        $page->getByRole('option', ['name' => 'Cache'])->click();

        $page->waitForURL('**/p/PHEM?label=Cache');
        self::assertSame(['Cached public page'], $this->cards($page));
    }

    public function testTheAnyOptionOfTheLabelSelectShowsAllTheCardsAgain(): void
    {
        $page = $this->visit('/p/PHEM', as: 'mo@example.com');
        $all = $this->cards($page);
        $select = $page->getByRole('combobox', ['name' => 'Label']);

        $select->click();
        $page->getByRole('option', ['name' => 'Cache'])->click();
        $page->waitForURL('**/p/PHEM?label=Cache');

        $select->click();
        $page->getByRole('option', ['name' => 'Any'])->click();

        $page->waitForURL('**/p/PHEM');
        expect($page->getByText('hidden by the filters'))->toHaveCount(0);
        self::assertSame($all, $this->cards($page));
    }

    public function testTheSlashKeySearchesAndTheUrlKeepsTheSearch(): void
    {
        $page = $this->visit('/p/PHEM', as: 'mo@example.com');

        $this->shortcut($page, '/');
        $search = $page->getByRole('searchbox', ['name' => 'Search the tasks']);
        expect($search)->toBeFocused();
        $page->keyboard()->type('pwa');

        $page->waitForURL('**/p/PHEM?q=pwa');
        expect($page->getByRole('list', ['name' => 'To do', 'exact' => true])->getByRole('listitem'))->toHaveCount(2);
        self::assertSame(['Offline page for the PWA', 'Install button for the PWA'], $this->cards($page));

        $page->getByRole('button', ['name' => 'Clear filters'])->click();

        $page->waitForURL('**/p/PHEM');
        expect($search)->toHaveValue('');
    }

    public function testADropBetweenFilteredCardsLandsBetweenThemInTheWholeColumn(): void
    {
        $page = $this->visit('/p/PHEM', as: 'sam@example.com');
        $before = $this->cards($page, 'To do');
        $page->getByRole('searchbox', ['name' => 'Search the tasks'])->fill('pwa');
        $page->waitForURL('**/p/PHEM?q=pwa');
        // The URL changes before the morph: read the boxes of the cards in the filtered board.
        expect($page->getByRole('list', ['name' => 'To do', 'exact' => true])->getByRole('listitem'))->toHaveCount(2);
        $install = $page->getByRole('listitem', ['name' => 'Install button for the PWA']);
        $offline = $page->getByRole('listitem', ['name' => 'Offline page for the PWA']);

        // Install goes above Offline: the drop index is 0 in the shown cards.
        $from = $install->boundingBox();
        $to = $offline->boundingBox();
        $mouse = $page->mouse();
        $mouse->move($from['x'] + 30, $from['y'] + 20);
        $mouse->down();
        $mouse->move($to['x'] + $to['width'] / 2, $to['y'] + $to['height'] * 0.2, ['steps' => 10]);
        expect($offline)->toHaveAttribute('data-sortable-gap', 'start');
        $mouse->up();

        expect($page->getByRole('list', ['name' => 'To do', 'exact' => true])->getByRole('listitem')->first())->toHaveAttribute('aria-label', 'Install button for the PWA');

        // With no filter, Install is right above Offline, and the other cards keep their order.
        $page->getByRole('button', ['name' => 'Clear filters'])->click();
        $page->waitForURL('**/p/PHEM');
        expect($page->getByRole('list', ['name' => 'To do', 'exact' => true])->getByRole('listitem'))->toHaveCount(\count($before));
        $todo = $this->cards($page, 'To do');
        self::assertSame(array_search('Offline page for the PWA', $todo, true) - 1, array_search('Install button for the PWA', $todo, true));
        $others = static fn (array $titles): array => array_values(array_diff($titles, ['Install button for the PWA']));
        self::assertSame($others($before), $others($todo));
    }

    /**
     * @return list<string> the titles of the shown cards, in one column or in all of them
     */
    private function cards(PageInterface $page, ?string $column = null): array
    {
        $lists = null === $column ? $page->locator('section ul') : $page->getByRole('list', ['name' => $column, 'exact' => true]);

        return $lists->locator('> li')->evaluateAll('(items) => items.map((li) => li.getAttribute("aria-label"))');
    }
}
