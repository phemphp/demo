<?php

declare(strict_types=1);

namespace App\Tests\Ui;

use App\Repository\UserRepository;
use Phem\Test\{ComponentTester, InteractsWithPhem};
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * The filters of the board, in the PHEM project of AppFixtures: each filter is a state of the
 * page and a parameter of the URL.
 *
 * The e2e tests move cards in their columns, so the tests do not check the order of the cards.
 */
final class BoardFiltersTest extends KernelTestCase
{
    use InteractsWithPhem;

    private const string SEARCH = 'input[type="search"]';
    private const string MINE = '[data-slot="toggle"][data-value="me"]';
    private const string NOBODY = '[data-slot="toggle"][data-value="nobody"]';
    private const string LABEL = '[data-slot="select"] input';
    private const string CLEAR = '[role="toolbar"] [data-slot="toolbar-button"]';

    public function testTheUrlSetsTheFilters(): void
    {
        $board = $this->board('/p/PHEM?q=pwa&who=nobody&label=UI')
            ->assertState('query', 'pwa')
            ->assertState('who', 'nobody')
            ->assertState('label', 'UI')
            ->assertSelectorExists(self::SEARCH.'[value="pwa"]')
            ->assertSelectorExists(self::NOBODY.'[aria-pressed="true"]')
            ->assertSelectorExists(self::MINE.'[aria-pressed="false"]')
            ->assertSelectorExists(self::LABEL.'[value="UI"]')
            ->assertSee('hidden by the filters');

        self::assertSame(['Offline page for the PWA'], $this->cards($board));
    }

    public function testAUrlWithNoParameterShowsAllTheCards(): void
    {
        $this->board('/p/PHEM')
            ->assertState('query', '')
            ->assertState('who', '')
            ->assertState('label', '')
            ->assertDontSee('hidden by the filters')
            ->assertSelectorNotExists(self::CLEAR);
    }

    public function testASearchGoesToTheQParameter(): void
    {
        $board = $this->board('/p/PHEM')
            ->change(self::SEARCH, 'pwa')
            ->assertState('query', 'pwa')
            ->assertQuery('q', 'pwa');

        self::assertSame('/p/PHEM?q=pwa', $board->url());
        self::assertEqualsCanonicalizing(['Offline page for the PWA', 'Install button for the PWA'], $this->cards($board));
    }

    public function testAnAssigneeToggleGoesToTheWhoParameterAndASecondPressRemovesIt(): void
    {
        $board = $this->board('/p/PHEM')
            ->click(self::MINE)
            ->assertState('who', 'me')
            ->assertQuery('who', 'me')
            ->click(self::NOBODY)
            ->assertQuery('who', 'nobody')
            ->click(self::NOBODY)
            ->assertState('who', '')
            ->assertQuery('who', null);

        self::assertSame('/p/PHEM', $board->url());
    }

    public function testALabelGoesToTheLabelParameter(): void
    {
        $board = $this->board('/p/PHEM')
            ->change(self::LABEL, 'Cache')
            ->assertState('label', 'Cache')
            ->assertQuery('label', 'Cache');

        self::assertSame(['Cached public page'], $this->cards($board));

        // The "Any" option has no value.
        $board->change(self::LABEL, '')->assertQuery('label', null);
    }

    public function testAFilterKeepsTheOtherFiltersInTheUrl(): void
    {
        $board = $this->board('/p/PHEM?who=me')
            ->change(self::LABEL, 'UI')
            ->assertQuery('who', 'me')
            ->assertQuery('label', 'UI');

        self::assertEqualsCanonicalizing(['Keyboard shortcuts: / and c', 'Filters in the URL', 'Dark theme'], $this->cards($board));
    }

    public function testClearFiltersRemovesTheParameters(): void
    {
        $board = $this->board('/p/PHEM?q=pwa&who=nobody&label=UI')
            ->click(self::CLEAR)
            ->assertState('query', '')
            ->assertState('who', '')
            ->assertState('label', '')
            ->assertQuery('q', null)
            ->assertQuery('who', null)
            ->assertQuery('label', null)
            ->assertDontSee('hidden by the filters')
            ->assertSelectorNotExists(self::CLEAR);

        self::assertSame('/p/PHEM', $board->url());
    }

    private function board(string $url): ComponentTester
    {
        return $this->visit($url, user: static::getContainer()->get(UserRepository::class)->findOneByEmail('ana@example.com'));
    }

    /**
     * @return list<string> the titles of the shown cards
     */
    private function cards(ComponentTester $board): array
    {
        $titles = [];
        foreach ($board->document()->querySelectorAll('section ul > li') as $card) {
            $titles[] = $card->getAttribute('aria-label');
        }

        return $titles;
    }
}
