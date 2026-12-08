<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Security\LoginLimiter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\RateLimiter\Storage\InMemoryStorage;
use Symfony\Component\Security\Http\SecurityRequestAttributes;

final class LoginLimiterTest extends TestCase
{
    private LoginLimiter $limiter;

    protected function setUp(): void
    {
        $this->limiter = new LoginLimiter(new RateLimiterFactory(['id' => 'login', 'policy' => 'sliding_window', 'limit' => 5, 'interval' => '1 minute'], new InMemoryStorage()));
    }

    public function testTheTriesForOneEmailCountFromAnyIp(): void
    {
        for ($try = 1; $try <= 5; ++$try) {
            self::assertTrue($this->limiter->consume($this->request('login_check', 'sam@example.com', '10.0.0.'.$try))->isAccepted());
        }

        self::assertFalse($this->limiter->consume($this->request('login_check', ' Sam@Example.com', '10.0.0.6'))->isAccepted());
        self::assertTrue($this->limiter->consume($this->request('login_check', 'ana@example.com', '10.0.0.6'))->isAccepted());
    }

    public function testARightPasswordDoesNotResetTheTriesOfTheCode(): void
    {
        for ($try = 1; $try <= 5; ++$try) {
            $this->limiter->consume($this->request('2fa_login_check', 'sam@example.com'));
        }

        // The firewall resets the limiter of a request that signs the user in.
        $this->limiter->reset($this->request('login_check', 'sam@example.com'));

        self::assertFalse($this->limiter->consume($this->request('2fa_login_check', 'sam@example.com'))->isAccepted());
        self::assertTrue($this->limiter->consume($this->request('login_check', 'sam@example.com'))->isAccepted());
    }

    private function request(string $route, string $email, string $ip = '10.0.0.1'): Request
    {
        $request = Request::create('/', 'POST', server: ['REMOTE_ADDR' => $ip]);
        $request->attributes->set('_route', $route);
        $request->attributes->set(SecurityRequestAttributes::LAST_USERNAME, $email);

        return $request;
    }
}
