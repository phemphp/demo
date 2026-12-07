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

    public function testTheSignInPageHasItsOwnLinks(): void
    {
        $page = $this->visit('/login');

        $page->getByRole('button', ['name' => 'How this works'])->click();

        $popup = $page->locator('[data-slot="popover-popup"]');
        expect($popup->getByRole('link', ['name' => 'The limit on the sign-in tries']))->toHaveAttribute('href', 'https://phem.dev/security/#rate-limit-events');
        self::assertSame(0, $popup->getByRole('link', ['name' => 'A task in a modal'])->count());
    }
}
