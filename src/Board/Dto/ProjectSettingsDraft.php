<?php

namespace App\Board\Dto;

use App\Entity\Project;
use Symfony\Component\Validator\Constraints as Assert;

final class ProjectSettingsDraft
{
    #[Assert\NotBlank(message: 'Give the project a name.', normalizer: 'trim')]
    #[Assert\Length(max: 80, maxMessage: 'Keep the name under {{ limit }} characters.')]
    public string $name = '';

    public bool $public = false;

    public static function of(Project $project): self
    {
        $draft = new self();
        $draft->name = $project->getName();
        $draft->public = $project->isPublic();

        return $draft;
    }
}
