<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: '`user`')]
#[ORM\UniqueConstraint(name: 'uniq_user_email', fields: ['email'])]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    private string $email;

    #[ORM\Column(length: 80)]
    private string $name;

    #[ORM\Column]
    private string $password = '';

    /** @var list<string> */
    #[ORM\Column(type: Types::JSON)]
    private array $roles = [];

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $avatarUrl = null;

    /** The base32 secret of the authenticator app, for the code of the second step of the sign-in. */
    #[ORM\Column(length: 64, nullable: true)]
    private ?string $totpSecret = null;

    /** The time step of the last code that signed the user in: a code works one time only. */
    #[ORM\Column(nullable: true)]
    private ?int $totpLastStep = null;

    public function __construct(
        string $email,
        string $name,
    ) {
        $this->email = mb_strtolower(trim($email));
        $this->name = $name;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getName(): string
    {
        return $this->name;
    }

    /**
     * The initials for the Avatar fallback: "Ana Novak" gives "AN".
     */
    public function getInitials(): string
    {
        $words = preg_split('/\s+/', trim($this->name)) ?: [];
        $initials = array_map(static fn (string $word): string => mb_substr($word, 0, 1), \array_slice($words, 0, 2));

        return mb_strtoupper(implode('', $initials));
    }

    public function getAvatarUrl(): ?string
    {
        return $this->avatarUrl;
    }

    public function setAvatarUrl(?string $avatarUrl): void
    {
        $this->avatarUrl = $avatarUrl;
    }

    public function getTotpSecret(): ?string
    {
        return $this->totpSecret;
    }

    public function setTotpSecret(?string $totpSecret): void
    {
        $this->totpSecret = $totpSecret;
    }

    /**
     * Uses the code of a time step to sign in.
     *
     * @return bool false when a code of this step or of a later step signed the user in already
     */
    public function useTotpStep(int $step): bool
    {
        if (null !== $this->totpLastStep && $step <= $this->totpLastStep) {
            return false;
        }

        $this->totpLastStep = $step;

        return true;
    }

    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    public function getRoles(): array
    {
        return array_values(array_unique([...$this->roles, 'ROLE_USER']));
    }

    /**
     * @param list<string> $roles
     */
    public function setRoles(array $roles): void
    {
        $this->roles = $roles;
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $password): void
    {
        $this->password = $password;
    }

    public function __serialize(): array
    {
        $data = (array) $this;
        $data["\0".self::class."\0password"] = hash('crc32c', $this->password);
        // The session keeps no secret: the user provider loads the user again.
        $data["\0".self::class."\0totpSecret"] = null;

        return $data;
    }
}
