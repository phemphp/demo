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

    public function testAUserSignsOutFromTheAccountMenu(): void
    {
        $page = $this->visit('/projects', as: 'ana@example.com');

        $page->getByRole('menuitem', ['name' => 'Account of Ana Novak'])->click();
        expect($page->getByRole('menuitem', ['name' => 'ana@example.com']))->toBeDisabled();
        $page->getByRole('menuitem', ['name' => 'Sign out'])->click();

        expect($page->getByRole('heading', ['name' => 'Sign in']))->toBeVisible();
        self::assertStringEndsWith('/login', $page->url());

        // The private pages ask for the sign-in again.
        $page->goto(preg_replace('#/login$#', '/projects', $page->url()));
        expect($page->getByRole('heading', ['name' => 'Sign in']))->toBeVisible();
        self::assertStringEndsWith('/login', $page->url());
    }

    public function testTheSignInPageSendsAUserToTheProjects(): void
    {
        $page = $this->visit('/login', as: 'mo@example.com');

        expect($page->getByRole('heading', ['name' => 'Projects', 'level' => 1]))->toBeVisible();
        self::assertStringEndsWith('/projects', $page->url());
    }

    public function testTheBrowserChecksTheFieldsBeforeTheServer(): void
    {
        $page = $this->visit('/login');

        $page->getByLabel('Email')->fill('');
        $page->getByLabel('Password')->fill('');
        $page->getByRole('button', ['name' => 'Sign in'])->click();

        expect($page->getByText('Enter your email.'))->toBeVisible();
        expect($page->getByText('Enter your password.'))->toBeVisible();

        $page->getByLabel('Email')->fill('ana');
        expect($page->getByText('Enter an email address.'))->toBeVisible();

        // The server got no sign-in try.
        expect($page->getByRole('alert'))->toHaveCount(0);
        self::assertStringEndsWith('/login', $page->url());
    }

    /** The limiter of the sign-in tries for Ana, the first demo user (see #[RateLimit] on LoginPage::logIn()). */
    private function loginLimiter(): LimiterInterface
    {
        return static::getContainer()->get('limiter.login')->create('login~ana@example.com');
    }
}
