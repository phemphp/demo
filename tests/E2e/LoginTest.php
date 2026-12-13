<?php

declare(strict_types=1);

namespace App\Tests\E2e;

use function Playwright\Testing\expect;

final class LoginTest extends E2eTestCase
{
    protected function tearDown(): void
    {
        // The wrong passwords of a test do not count in the next test.
        static::getContainer()->get('cache.rate_limiter')->clear();

        parent::tearDown();
    }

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

    public function testAGuestGoesBackToThePrivatePageAfterTheSignIn(): void
    {
        $page = $this->visit('/p/PHEM/activity');
        expect($page->getByRole('heading', ['name' => 'Sign in']))->toBeVisible();

        $page->getByRole('button', ['name' => 'Sign in'])->click();

        expect($page->getByRole('heading', ['name' => 'Activity', 'level' => 1]))->toBeVisible();
        self::assertStringEndsWith('/p/PHEM/activity', $page->url());
    }

    public function testTheSixthTryInAMinuteWaits(): void
    {
        $page = $this->visit('/login');

        for ($try = 1; $try <= 5; ++$try) {
            $page->getByLabel('Password')->fill('not-the-password-'.$try);
            $page->getByRole('button', ['name' => 'Sign in'])->click();

            // The page of the answer has the demo password in the field again.
            expect($page->getByLabel('Password'))->toHaveValue('phem-demo');
            expect($page->getByRole('alert'))->toHaveText('The email or the password is not correct.');
        }

        // The right password waits too.
        $page->getByRole('button', ['name' => 'Sign in'])->click();

        expect($page->getByRole('alert'))->toHaveText('Too many sign-in tries. Wait a minute and try again.');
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
        // The flash of the logout listener is a toast.
        expect($page->locator('[data-phem-toast]'))->toContainText('You are signed out.');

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
}
