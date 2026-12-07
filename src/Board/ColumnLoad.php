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

    public function limit(): ?int
    {
        return $this->column->getWipLimit();
    }

    public function isOverLimit(): bool
    {
        return null !== $this->limit() && $this->count > $this->limit();
    }
}
