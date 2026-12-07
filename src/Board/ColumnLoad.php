<?php

namespace App\Board;

use App\Entity\Column;

final readonly class ColumnLoad
{
    public function __construct(
        public Column $column,
        public int $count,
    ) {
    }
}
