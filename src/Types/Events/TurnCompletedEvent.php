<?php

declare(strict_types=1);

namespace OpenAI\Codex\Types\Events;

use OpenAI\Codex\Types\Usage;

readonly class TurnCompletedEvent
{
    public string $type;

    public function __construct(
        public ?Usage $usage,
    ) {
        $this->type = 'turn.completed';
    }
}
