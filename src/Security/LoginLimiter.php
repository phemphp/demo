<?php

namespace App\Security;

use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\RateLimiter\AbstractRequestRateLimiter;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Security\Http\SecurityRequestAttributes;

final class LoginLimiter extends AbstractRequestRateLimiter
{
    public function __construct(
        #[Target('login')]
        private readonly RateLimiterFactoryInterface $limiter,
    ) {
    }

    protected function getLimiters(Request $request): array
    {
        // The tries for one email, from any IP: a guess cannot change IPs. The code has its own
        // count: the firewall resets the count of a step that passes, and a right password must
        // not give more tries of the code.
        $step = '2fa_login_check' === $request->attributes->get('_route') ? 'code' : 'password';
        $email = mb_strtolower(trim((string) $request->attributes->get(SecurityRequestAttributes::LAST_USERNAME)));

        return [$this->limiter->create($step.'~'.$email)];
    }
}
