<?php

declare(strict_types=1);

namespace App\Tests\E2e;

use Symfony\Component\RateLimiter\LimiterInterface;

use function Playwright\Testing\expect;

final class LoginTest extends E2eTestCase
{
    public function testADemoUserSignsInWithThePassword(): void
    {
        $page = $this->visit('/login');
        self::assertResponseIsSuccessful();

        $page->getByRole('button', ['name' => 'Mo Haddad'])->click();
        expect($page->getByLabel('Email'))->toHaveValue('mo@example.com');

        // The password of the demo users is in the field.
        $page->getByRole('button', ['name' => 'Sign in'])->click();

        expect($page->getByRole('heading', ['name' => 'Projects', 'level' => 1]))->toBeVisible();
        self::assertStringEndsWith('/projects', $page->url());
        expect($page->getByRole('heading', ['name' => 'Phem Demo']))->toBeVisible();
    }

    public function testAWrongPasswordShowsAnError(): void
    {
        $page = $this->visit('/login');

        $page->getByLabel('Password')->fill('not-the-password');
        $page->getByRole('button', ['name' => 'Sign in'])->click();

        expect($page->getByRole('alert'))->toHaveText('The email or the password is not correct.');
        self::assertStringEndsWith('/login', $page->url());
    }

    public function testAPrivatePageSendsAGuestToSignIn(): void
    {
        $page = $this->visit('/p/PHEM');

        expect($page->getByRole('heading', ['name' => 'Sign in']))->toBeVisible();
        self::assertStringEndsWith('/login', $page->url());
    }

    public function testTheSixthTryInAMinuteWaits(): void
    {
        $page = $this->visit('/login');
        $tries = $this->loginLimiter();
        $tries->consume(5);

        try {
            $page->getByRole('button', ['name' => 'Sign in'])->click();

            expect($page->locator('[data-phem-toast]'))->toContainText('Too many sign-in tries. Wait a minute and try again.');
            self::assertStringEndsWith('/login', $page->url());
        } finally {
            $tries->reset();
        }
    }

    public function testTheFormChecksThePasswordOfTheEmailThatTheLimitCounts(): void
    {
        $page = $this->visit('/login');

        // A crafted request: the bound email counts the tries, a second field sends another email.
        $page->getByLabel('Email')->fill('nobody@example.com');
        $page->evaluate(<<<'JS'
            const email = document.querySelector('input[type=email]');
            email.name = 'not-email';
            const other = document.createElement('input');
            Object.assign(other, {type: 'hidden', name: 'email', value: 'ana@example.com'});
            email.form.append(other);
            JS);
        $page->getByRole('button', ['name' => 'Sign in'])->click();

        expect($page->getByRole('alert'))->toHaveText('The email or the password is not correct.');
        self::assertStringEndsWith('/login', $page->url());
    }

    /** The limiter of the sign-in tries for Ana, the first demo user (see #[RateLimit] on LoginPage::logIn()). */
    private function loginLimiter(): LimiterInterface
    {
        return static::getContainer()->get('limiter.login')->create('login~ana@example.com');
    }
}
