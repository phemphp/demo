<?php

namespace App\Board\Dto;

use App\Entity\{Column, Task};

/**
 * The columns of a board, with the tasks that a filter shows.
 */
final readonly class BoardView
{
    /**
     * @param list<Column>           $columns
     * @param array<int, list<Task>> $tasks   the shown tasks by column id
     * @param int                    $hidden  the number of the tasks that the filter hides
     */
    public function __construct(
        public array $columns = [],
        public array $tasks = [],
        public int $hidden = 0,
    ) {
    }
}
