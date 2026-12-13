<?php

namespace App\Board\Dto;

use App\Entity\Project;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[UniqueEntity(fields: 'key', message: 'Another project has this key.', entityClass: Project::class, repositoryMethod: 'findByKeyIgnoringCase')]
final class ProjectDraft
{
    #[Assert\NotBlank(message: 'Give the project a name.', normalizer: 'trim')]
    #[Assert\Length(max: 80, maxMessage: 'Keep the name under {{ limit }} characters.')]
    public string $name = '';

    #[Assert\NotBlank(message: 'Give the project a key.', normalizer: 'trim')]
    #[Assert\Regex(pattern: '/^[A-Za-z][A-Za-z0-9]{1,9}$/', message: 'Use 2 to 10 letters and digits, with a letter first.', normalizer: 'trim')]
    public string $key = '';

    #[Assert\Length(max: 500, maxMessage: 'Keep the description under {{ limit }} characters.')]
    public string $description = '';
}
