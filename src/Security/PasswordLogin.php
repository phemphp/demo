<?php

namespace App\Security;

use App\Entity\User;
use App\Repository\UserRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class PasswordLogin
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly Security $security,
    ) {
    }

    /**
     * The user of the email when the password is correct, or null for an unknown email or a wrong
     * password.
     */
    public function check(string $email, string $password): ?User
    {
        $user = $this->users->findOneByEmail($email);

        if (null === $user || !$this->hasher->isPasswordValid($user, $password)) {
            return null;
        }

        return $user;
    }

    public function logIn(User $user): void
    {
        $this->security->login($user);
    }
}
