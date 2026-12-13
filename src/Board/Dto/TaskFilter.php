<?php

namespace App\Board\Dto;

use App\Entity\{Label, Task, User};

final readonly class TaskFilter
{
    public const ANYONE = '';
    public const MINE = 'me';
    public const NOBODY = 'nobody';

    /**
     * @param string $query a part of the title or the key of the task
     * @param string $who   self::ANYONE, self::MINE or self::NOBODY
     * @param string $label the name of a label of the task, or '' for any label
     */
    public function __construct(
        public string $query = '',
        public string $who = self::ANYONE,
        public string $label = '',
    ) {
    }

    /**
     * A value of the assignee filter: self::MINE, self::NOBODY, or else self::ANYONE.
     */
    public static function who(string $who): string
    {
        return \in_array($who, [self::MINE, self::NOBODY], true) ? $who : self::ANYONE;
    }

    public function isEmpty(): bool
    {
        return '' === trim($this->query) && self::ANYONE === $this->who && '' === $this->label;
    }

    public function matches(Task $task, User $user): bool
    {
        $query = trim($this->query);

        if ('' !== $query && false === mb_stripos($task->getTitle(), $query) && false === mb_stripos($task->getKey(), $query)) {
            return false;
        }

        if (self::MINE === $this->who && $task->getAssignee() !== $user) {
            return false;
        }

        if (self::NOBODY === $this->who && null !== $task->getAssignee()) {
            return false;
        }

        $names = array_map(static fn (Label $label): string => $label->getName(), $task->getLabels());

        return '' === $this->label || \in_array($this->label, $names, true);
    }
}
