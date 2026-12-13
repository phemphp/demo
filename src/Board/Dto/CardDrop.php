<?php

namespace App\Board\Dto;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * The detail of a drop of a phem-sortable list of the board. The ids are strings: the browser
 * reads them from the attributes of the card and of the list.
 */
final class CardDrop
{
    /**
     * @param string $id    the id of the task
     * @param int    $index the new position in the shown cards of the column, from 0
     * @param string $list  the id of the column
     */
    public function __construct(
        #[Assert\Type('digit')]
        public readonly string $id,
        #[Assert\PositiveOrZero]
        public readonly int $index,
        #[Assert\Type('digit')]
        public readonly string $list,
    ) {
    }
}
