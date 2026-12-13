<?php

namespace App\Board\Dto;

use App\Entity\Column;

final readonly class ColumnLoad
{
    public function __construct(
        public Column $column,
        public int $count,
    ) {
    }
}
