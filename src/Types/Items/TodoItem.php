<?php

declare(strict_types=1);

namespace OpenAI\Codex\Types\Items;

readonly class TodoItem
{
    public function __construct(
        public string $id,
        public string $description,
        public bool $completed,
    ) {
    }
}
