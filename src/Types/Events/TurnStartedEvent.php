<?php

declare(strict_types=1);

namespace OpenAI\Codex\Types\Events;

readonly class TurnStartedEvent
{
    public string $type;

    public function __construct()
    {
        $this->type = 'turn.started';
    }
}
