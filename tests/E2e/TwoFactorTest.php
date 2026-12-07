<?php

declare(strict_types=1);

namespace App\Tests\E2e;

use App\DataFixtures\AppFixtures;
use App\Repository\UserRepository;
use App\Security\Totp;
use Playwright\Page\PageInterface;

use function Playwright\Testing\expect;

final class TwoFactorTest extends E2eTestCase
{
    protected function tearDown(): void
    {
        // Sam signs in and enters codes more often than the limits of a minute allow.
        $limiter = static::getContainer()->get('limiter.login');
        $limiter->create('login~sam@example.com')->reset();
        $limiter->create('code~'.static::getContainer()->get(UserRepository::class)->findOneBy(['email' => 'sam@example.com'])->getId())->reset();

        parent::tearDown();
    }

    public function testAUserWithAnAppSignsInWithTheCodeOfTheApp(): void
    {
        $page = $this->signInAsSam();

        $this->enterCode($page, $this->code());

        expect($page->getByRole('heading', ['name' => 'Projects', 'level' => 1]))->toBeVisible();
        self::assertStringEndsWith('/projects', $page->url());
    }

    public function testAWrongCodeShowsAnError(): void
    {
        $page = $this->signInAsSam();

        $this->enterCode($page, $this->wrongCode());

        expect($page->getByRole('alert'))->toHaveText('The code is not correct. Enter the code that the app shows now.');
        expect($page->getByText('Sam Rivera, open your authenticator app'))->toBeVisible();
        self::assertMatchesRegularExpression('/the app of Sam Rivera shows \d{6} now/', $this->text($page->getByText('This is a demo')));
    }

    public function testFiveWrongCodesNeedThePasswordAgain(): void
    {
        $page = $this->signInAsSam(newBrowser: true);

        for ($try = 1; $try <= 5; ++$try) {
            $this->enterCode($page, $this->wrongCode());
        }

        expect($page->getByRole('heading', ['name' => 'Sign in']))->toBeVisible();
        expect($page->getByRole('alert'))->toHaveText('Too many wrong codes. Sign in with your password again.');
        self::assertStringEndsWith('/login', $page->url());

        // The page of the code does not come back: the user gives the password again.
        $page->goto(preg_replace('#/login$#', '/login/2fa', $page->url()));
        expect($page->getByRole('heading', ['name' => 'Sign in']))->toBeVisible();
        expect($page->getByRole('alert'))->toHaveCount(0);
        self::assertStringEndsWith('/login', $page->url());
    }

    public function testANewSignInDoesNotGiveMoreCodesInTheSameMinute(): void
    {
        $page = $this->signInAsSam(newBrowser: true);

        for ($try = 1; $try <= 5; ++$try) {
            $this->enterCode($page, $this->wrongCode());
        }

        // The password again, in a new session: the code tries are counted for the user.
        $page = $this->signInAsSam(newBrowser: true);
        $this->enterCode($page, $this->code());

        expect($page->locator('[data-phem-toast]'))->toContainText('Too many tries. Wait a minute and try again.');
        self::assertStringEndsWith('/login/2fa', $page->url());
    }

    public function testThePageOfTheCodeNeedsThePasswordFirst(): void
    {
        $page = $this->visit('/login/2fa');

        expect($page->getByRole('heading', ['name' => 'Sign in']))->toBeVisible();
        self::assertStringEndsWith('/login', $page->url());
    }

    public function testACodeSignsInOneTimeOnly(): void
    {
        // The code of the next step: no other test used it.
        $code = $this->code(1);

        $page = $this->signInAsSam(newBrowser: true);
        $this->enterCode($page, $code);
        expect($page->getByRole('heading', ['name' => 'Projects', 'level' => 1]))->toBeVisible();

        $page = $this->signInAsSam(newBrowser: true);
        $this->enterCode($page, $code);

        expect($page->getByRole('alert'))->toHaveText('The code is not correct. Enter the code that the app shows now.');
        self::assertStringEndsWith('/login/2fa', $page->url());
    }

    private function signInAsSam(bool $newBrowser = false): PageInterface
    {
        $page = $newBrowser ? $this->visitInNewBrowser('/login') : $this->visit('/login');
        $page->getByRole('button', ['name' => 'Sam Rivera'])->click();
        expect($page->getByLabel('Email'))->toHaveValue('sam@example.com');
        $page->getByRole('button', ['name' => 'Sign in'])->click();

        expect($page->getByRole('heading', ['name' => 'Enter the code']))->toBeVisible();
        self::assertStringEndsWith('/login/2fa', $page->url());

        return $page;
    }

    private function enterCode(PageInterface $page, string $code): void
    {
        // The first input: after a wrong code, the group of the inputs has the label too.
        $page->locator('#code-1')->click();
        $page->keyboard()->type($code);

        // The answer of each try, before the next try: the error of a wrong code does not change.
        $page->waitForResponse('**/login/2fa**', ['action' => "document.querySelector('button[type=submit]').click()"]);
    }

    private function code(int $offset = 0): string
    {
        return static::getContainer()->get(Totp::class)->code(AppFixtures::SAM_TOTP_SECRET, $offset);
    }

    /** A code that is not the code of the step before, of now or of the step after. */
    private function wrongCode(): string
    {
        $codes = array_map($this->code(...), [-1, 0, 1, 2]);

        // The code of two steps ahead, unless it is the same as a right code.
        return \in_array($codes[3], \array_slice($codes, 0, 3), true) ? '000000' : $codes[3];
    }
}
