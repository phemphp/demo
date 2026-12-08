<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Entity\{Project, Role, User};
use App\Security\ProjectVoter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

final class ProjectVoterTest extends TestCase
{
    /**
     * @param list<string> $granted the attributes that the role gives
     */
    #[DataProvider('roles')]
    public function testARoleGivesItsRights(?Role $role, array $granted): void
    {
        $user = new User('user@example.com', 'User');
        $project = new Project('WEB', 'Website');

        if (null !== $role) {
            $project->addMember($user, $role);
        }

        $token = new UsernamePasswordToken($user, 'main');
        $voter = new ProjectVoter();

        foreach ([ProjectVoter::VIEW, ProjectVoter::EDIT, ProjectVoter::ADMIN] as $attribute) {
            $expected = \in_array($attribute, $granted, true) ? VoterInterface::ACCESS_GRANTED : VoterInterface::ACCESS_DENIED;

            self::assertSame($expected, $voter->vote($token, $project, [$attribute]), $attribute);
        }
    }

    /**
     * @return iterable<string, array{?Role, list<string>}>
     */
    public static function roles(): iterable
    {
        yield 'an admin' => [Role::Admin, [ProjectVoter::VIEW, ProjectVoter::EDIT, ProjectVoter::ADMIN]];
        yield 'a member' => [Role::Member, [ProjectVoter::VIEW, ProjectVoter::EDIT]];
        yield 'a viewer' => [Role::Viewer, [ProjectVoter::VIEW]];
        yield 'a user who is not in the project' => [null, []];
    }
}
