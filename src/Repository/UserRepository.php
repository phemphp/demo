<?php

namespace App\Repository;

use App\Entity\{Membership, Project, User};
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;

/**
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository implements PasswordUpgraderInterface
{
    public function __construct(
        ManagerRegistry $registry,
    ) {
        parent::__construct($registry, User::class);
    }

    public function findOneByEmail(string $email): ?User
    {
        return $this->findOneBy(['email' => mb_strtolower(trim($email))]);
    }

    /**
     * The members of a project whose name or email contains the query, by name.
     *
     * @return list<User>
     */
    public function searchMembers(Project $project, string $query, int $limit = 10): array
    {
        $words = addcslashes(mb_strtolower(trim($query)), '%_\\');

        return $this->createQueryBuilder('u')
            ->innerJoin(Membership::class, 'm', 'ON', 'm.user = u')
            ->andWhere('m.project = :project')
            ->andWhere('LOWER(u.name) LIKE :query OR LOWER(u.email) LIKE :query')
            ->setParameter('project', $project)
            ->setParameter('query', '%'.$words.'%')
            ->orderBy('u.name', \SortDirection::Ascending)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException(\sprintf('Instances of "%s" are not supported.', $user::class));
        }

        $user->setPassword($newHashedPassword);
        $this->getEntityManager()->flush();
    }
}
