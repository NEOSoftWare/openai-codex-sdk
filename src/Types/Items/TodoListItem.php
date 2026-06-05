<?php

declare(strict_types=1);

namespace OpenAI\Codex\Types\Items;

readonly class TodoListItem
{
    public string $type;

    /** @param TodoItem[] $items */
    public function __construct(
        public string $id,
        public array $items,
    ) {
        $this->type = 'todo_list';
    }
}
