<?php

declare(strict_types=1);

namespace App\Tests\E2e;

use App\DataFixtures\AppFixtures;
use OTPHP\TOTP;
use Playwright\Page\PageInterface;

use function Playwright\Testing\expect;

final class TwoFactorTest extends E2eTestCase
{
    protected function tearDown(): void
    {
        // The wrong codes and the used codes of a test do not count in the next test.
        static::getContainer()->get('cache.rate_limiter')->clear();
        static::getContainer()->get('cache.app')->clear();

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

    public function testTheSixthCodeInAMinuteWaits(): void
    {
        $page = $this->signInAsSam(newBrowser: true);

        for ($try = 1; $try <= 5; ++$try) {
            $this->enterCode($page, $this->wrongCode());
            expect($page->getByRole('alert'))->toHaveText('The code is not correct. Enter the code that the app shows now.');
        }

        // The right code waits too.
        $this->enterCode($page, $this->code());

        expect($page->getByRole('alert'))->toHaveText('Too many tries. Wait a minute and try again.');
        self::assertStringEndsWith('/login/2fa', $page->url());
    }

    public function testANewSignInDoesNotGiveMoreCodesInTheSameMinute(): void
    {
        $page = $this->signInAsSam(newBrowser: true);

        for ($try = 1; $try <= 4; ++$try) {
            $this->enterCode($page, $this->wrongCode());
        }

        // The right password again, in a new session: the tries of the code stay counted.
        $page = $this->signInAsSam(newBrowser: true);
        $this->enterCode($page, $this->wrongCode());
        expect($page->getByRole('alert'))->toHaveText('The code is not correct. Enter the code that the app shows now.');

        $this->enterCode($page, $this->code());

        expect($page->getByRole('alert'))->toHaveText('Too many tries. Wait a minute and try again.');
        self::assertStringEndsWith('/login/2fa', $page->url());
    }

    public function testThePageOfTheCodeNeedsThePasswordFirst(): void
    {
        $page = $this->visit('/login/2fa');

        expect($page->getByRole('heading', ['name' => 'Sign in']))->toBeVisible();
        self::assertStringEndsWith('/login', $page->url());
    }

    public function testAUserWhoWaitsForTheCodeOpensNoPrivatePage(): void
    {
        $page = $this->signInAsSam(newBrowser: true);

        $page->goto('http://localhost:8000/projects');

        expect($page->getByRole('heading', ['name' => 'Enter the code']))->toBeVisible();
        self::assertStringEndsWith('/login/2fa', $page->url());

        // The login page stays open, to sign in as another user.
        $page->getByRole('link', ['name' => 'Sign in as another user'])->click();

        expect($page->getByRole('heading', ['name' => 'Sign in']))->toBeVisible();
        self::assertStringEndsWith('/login', $page->url());
    }

    public function testTheNameOfTheAppTakesAUserWhoWaitsForTheCodeToTheHomePage(): void
    {
        $page = $this->signInAsSam(newBrowser: true);

        $page->getByRole('link', ['name' => 'TASKS', 'exact' => true])->click();

        expect($page->getByRole('heading', ['name' => 'What the demo shows']))->toBeVisible();
        self::assertStringEndsWith('/', $page->url());
    }

    public function testACodeSignsInOneTimeOnly(): void
    {
        $code = $this->code();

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

        // The next page, before the next step: Turbo puts a new body in the page after the answer.
        $page->evaluate("document.body.dataset.sent = '1'");
        $page->getByRole('button', ['name' => 'Verify'])->click();
        $page->waitForSelector('body:not([data-sent])');
    }

    /**
     * @param int $offset 0 for the code of now, -1 for the code of the 30 seconds before
     */
    private function code(int $offset = 0): string
    {
        return TOTP::createFromSecret(AppFixtures::SAM_TOTP_SECRET)->at(time() + 30 * $offset);
    }

    /** A code that is not the code of the 30 seconds before, of now or of the 30 seconds after. */
    private function wrongCode(): string
    {
        $codes = array_map($this->code(...), [-1, 0, 1, 2]);

        // The code of two steps ahead, unless it is the same as a right code.
        return \in_array($codes[3], \array_slice($codes, 0, 3), true) ? '000000' : $codes[3];
    }
}
