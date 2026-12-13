<?php

namespace App\Board\Dto;

use Symfony\Component\Serializer\Attribute\SerializedPath;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * The detail of the Undo button of the archive toast: the toast sends back the data that
 * Board::archive() gave it.
 */
final class ArchiveUndo
{
    /**
     * @param int $task the id of the archived task
     */
    public function __construct(
        #[SerializedPath('[data][task]'), Assert\Positive]
        public readonly int $task,
    ) {
    }
}
