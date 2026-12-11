<?php

declare(strict_types=1);

namespace App\Tests\E2e;

use App\Board\ProjectInsights;
use App\Repository\ProjectRepository;

use function Playwright\Testing\expect;

final class ProjectsTest extends E2eTestCase
{
    public function testEachProjectShowsItsDoneTasksInAMeter(): void
    {
        $page = $this->visit('/projects', as: 'ana@example.com');

        // The Suspense renders the numbers after the page: its fallback goes away.
        expect($page->getByText('Counting the tasks…'))->toHaveCount(0);
        expect($page->getByRole('meter'))->toHaveCount(2);

        $container = static::getContainer();
        $progress = $container->get(ProjectInsights::class)->progress($container->get(ProjectRepository::class)->findOneBy(['key' => 'PHEM']));

        $meter = $page->getByRole('meter', ['name' => 'Done in Phem Demo']);
        expect($meter)->toHaveAttribute('aria-valuenow', (string) $progress['done']);
        expect($meter)->toHaveAttribute('aria-valuemax', (string) $progress['total']);
        self::assertSame($progress['done'].' of '.$progress['total'].' tasks are done', $meter->getAttribute('aria-valuetext'));
    }

    public function testAnAvatarShowsTheNameAndTheRoleOfTheMemberInATooltip(): void
    {
        $page = $this->visit('/projects', as: 'ana@example.com');

        // Phem Demo is the first project of the list.
        $page->getByRole('button', ['name' => 'Mo Haddad, member'])->first()->hover();

        $tooltip = $page->locator('[data-slot="tooltip-popup"]:visible');
        expect($tooltip)->toBeVisible();
        self::assertSame('Mo Haddad · member', $this->text($tooltip));
    }

    public function testTheNameOfAProjectOpensItsBoard(): void
    {
        $page = $this->visit('/projects', as: 'ana@example.com');

        $page->getByRole('link', ['name' => 'Website'])->click();

        expect($page->getByRole('heading', ['name' => 'Website', 'level' => 1]))->toBeVisible();
        self::assertStringEndsWith('/p/WEB', $page->url());
    }

    public function testEachProjectShowsTheRoleOfTheUser(): void
    {
        $page = $this->visit('/projects', as: 'ana@example.com');
        $cards = $page->locator('main > ul > li');

        expect($cards)->toHaveCount(2);
        expect($cards->filter(['hasText' => 'Phem Demo'])->getByText('admin', ['exact' => true]))->toBeVisible();
        expect($cards->filter(['hasText' => 'Website'])->getByText('viewer', ['exact' => true]))->toBeVisible();
        self::assertSame(3, $cards->first()->getByRole('list', ['name' => 'Members'])->getByRole('listitem')->count());
    }

    public function testTheProjectsMenuAndTheBrandOpenTheProjects(): void
    {
        $page = $this->visit('/p/PHEM', as: 'ana@example.com');

        $page->getByRole('menuitem', ['name' => 'Projects'])->click();
        $page->getByRole('menuitem', ['name' => 'All projects'])->click();

        expect($page->getByRole('heading', ['name' => 'Projects', 'level' => 1]))->toBeVisible();
        self::assertStringEndsWith('/projects', $page->url());

        $page = $this->visit('/p/PHEM/insights', as: 'ana@example.com');
        $page->getByRole('banner')->getByRole('link', ['name' => 'TASKS', 'exact' => true])->click();

        expect($page->getByRole('heading', ['name' => 'Projects', 'level' => 1]))->toBeVisible();
        self::assertStringEndsWith('/projects', $page->url());
    }

    public function testOnlyTheKeyboardShowsTheFocusOutlineInAMenu(): void
    {
        $page = $this->visit('/projects', as: 'ana@example.com');

        // No click and no key before: the browser shows the focus that a script gives.
        $page->getByRole('menuitem', ['name' => 'Projects'])->hover();

        $popup = $page->locator('[data-slot="menu-popup"]:visible');
        expect($popup)->toBeFocused();
        expect($popup)->toHaveCSS('outline-style', 'none');

        // The pointer goes from the trigger to the popup through the gap of the side offset.
        $box = $popup->boundingBox();
        $page->mouse()->move($box['x'] + 10, $box['y'] - 4);

        expect($popup)->toBeFocused();
        expect($popup)->toHaveCSS('outline-style', 'none');

        $item =$page->getByRole('menuitem', ['name' => 'All projects']);
        $item->hover();

        expect($item)->toBeFocused();
        expect($item)->toHaveCSS('outline-style', 'none');

        $page->keyboard()->press('ArrowDown');

        $next = $page->getByRole('menuitem', ['name' => 'New project']);
        expect($next)->toBeFocused();
        self::assertSame('solid', $next->evaluate('(el) => getComputedStyle(el).outlineStyle'));
    }
}
