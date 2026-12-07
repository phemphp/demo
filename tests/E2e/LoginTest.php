<?php

declare(strict_types=1);

namespace App\Tests\E2e;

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
}
