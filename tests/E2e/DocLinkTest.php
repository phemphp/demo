<?php

declare(strict_types=1);

namespace App\Tests\E2e;

use function Playwright\Testing\expect;

final class DocLinkTest extends E2eTestCase
{
    public function testTheBoardLinksToTheDocsOfWhatItDoes(): void
    {
        $page = $this->visit('/p/PHEM', as: 'ana@example.com');

        $page->getByRole('button', ['name' => 'How this works'])->click();

        $popup = $page->locator('[data-slot="popover-popup"]');
        expect($popup)->toBeVisible();
        expect($popup->getByRole('link', ['name' => 'A task in a modal']))->toHaveAttribute('href', 'https://phem.dev/pages/#open-a-page-in-a-modal');
        self::assertSame(7, $popup->getByRole('link')->count());
    }

    public function testTheOpenTriggerShowsItsMarkWhenThePointerLeavesIt(): void
    {
        $page = $this->visit('/p/PHEM', as: 'ana@example.com');
        $trigger = $page->getByRole('button', ['name' => 'How this works']);

        $trigger->click();
        expect($page->locator('[data-slot="popover-popup"]'))->toBeVisible();
        $page->getByRole('heading', ['name' => 'Phem Demo', 'level' => 1])->hover();

        // The open trigger is ink with a paper mark, with or without the pointer on it.
        expect($trigger)->toHaveCSS('background-color', 'rgb(20, 20, 20)');
        expect($trigger)->toHaveCSS('color', 'rgb(244, 234, 215)');
        self::assertSame('true', $trigger->getAttribute('aria-expanded'));
    }

    public function testTheSignInPageHasItsOwnLinks(): void
    {
        $page = $this->visit('/login');

        $page->getByRole('button', ['name' => 'How this works'])->click();

        $popup = $page->locator('[data-slot="popover-popup"]');
        expect($popup->getByRole('link', ['name' => 'A redirect before the page renders']))->toHaveAttribute('href', 'https://phem.dev/pages/#redirect-before-a-page-renders');
        self::assertSame(0, $popup->getByRole('link', ['name' => 'A task in a modal'])->count());
    }
}
