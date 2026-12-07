<?php

namespace App\Security;

use App\Entity\User;
use App\Repository\UserRepository;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\RequestStack;

final class PendingSignIn
{
    /** The session key of the user who must still give the code. */
    public const string KEY = 'pending_sign_in';

    // The user who gave the right password has 5 minutes and 5 tries to give the code.
    private const int TTL = 300;
    private const int TRIES = 5;

    public function __construct(
        private readonly RequestStack $requests,
        private readonly UserRepository $users,
        private readonly ClockInterface $clock,
    ) {
    }

    /**
     * Keeps the user who gave the right password until the code is right.
     */
    public function start(User $user): void
    {
        $this->requests->getSession()->set(self::KEY, ['id' => $user->getId(), 'at' => $this->clock->now()->getTimestamp(), 'misses' => 0]);
    }

    /**
     * The user who must still give the code, or null when no sign-in waits or it expired.
     */
    public function user(): ?User
    {
        $pending = $this->requests->getSession()->get(self::KEY);

        if (!\is_array($pending) || $this->clock->now()->getTimestamp() - $pending['at'] > self::TTL || $pending['misses'] >= self::TRIES) {
            $this->finish();

            return null;
        }

        return $this->users->find($pending['id']);
    }

    /**
     * Counts a wrong code. After the last try, the user gives the password again.
     */
    public function miss(): void
    {
        $session = $this->requests->getSession();
        $pending = $session->get(self::KEY);

        if (\is_array($pending)) {
            $session->set(self::KEY, ['misses' => $pending['misses'] + 1] + $pending);
        }
    }

    public function finish(): void
    {
        $this->requests->getSession()->remove(self::KEY);
    }
}
