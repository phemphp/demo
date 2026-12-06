<?php

namespace App\DataFixtures;

use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * The demo users. The login page lists them, with their shared password.
 */
final class AppFixtures extends Fixture
{
    public const PASSWORD = 'phem-demo';

    private const USERS = [
        ['ana@example.com', 'Ana Novak'],
        ['mo@example.com', 'Mo Haddad'],
        ['yonel@example.com', 'Yonel Ceruto'],
    ];

    public function __construct(private readonly UserPasswordHasherInterface $hasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        foreach (self::USERS as [$email, $name]) {
            $user = new User($email, $name);
            $user->setPassword($this->hasher->hashPassword($user, self::PASSWORD));

            $manager->persist($user);
        }

        $manager->flush();
    }
}
