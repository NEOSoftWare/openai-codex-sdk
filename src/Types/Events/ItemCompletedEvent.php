<?php

declare(strict_types=1);

namespace OpenAI\Codex\Types\Events;

readonly class ItemCompletedEvent
{
    public string $type;

    public function __construct(
        public object $item,
    ) {
        $this->type = 'item.completed';
    }
}
