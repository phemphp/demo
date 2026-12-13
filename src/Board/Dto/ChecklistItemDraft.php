<?php

namespace App\Board\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class ChecklistItemDraft
{
    #[Assert\NotBlank(message: 'Write the item, or remove it.', normalizer: 'trim')]
    #[Assert\Length(max: 120, maxMessage: 'Keep the item under {{ limit }} characters.')]
    public string $text = '';

    public bool $done = false;

    public static function of(string $text, bool $done): self
    {
        $item = new self();
        $item->text = $text;
        $item->done = $done;

        return $item;
    }
}
