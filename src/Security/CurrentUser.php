<?php

namespace App\Security;

use App\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final class CurrentUser
{
    public function __construct(private readonly Security $security)
    {
    }

    /**
     * The signed-in user. The pages that use it need ROLE_USER.
     */
    public function get(): User
    {
        $user = $this->security->getUser();

        if (!$user instanceof User) {
            throw new AccessDeniedException('Sign in first.');
        }

        return $user;
    }

    public function isSignedIn(): bool
    {
        return $this->security->getUser() instanceof User;
    }
}
