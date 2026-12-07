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
}
