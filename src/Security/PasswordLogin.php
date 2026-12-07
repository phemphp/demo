<?php

namespace App\Security;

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
     * Signs the user of the email in when the password is correct.
     *
     * @return bool false for an unknown email or a wrong password
     */
    public function logIn(string $email, string $password): bool
    {
        $user = $this->users->findOneByEmail($email);

        if (null === $user || !$this->hasher->isPasswordValid($user, $password)) {
            return false;
        }

        $this->security->login($user);

        return true;
    }
}
