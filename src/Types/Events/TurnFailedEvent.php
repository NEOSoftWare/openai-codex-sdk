<?php

declare(strict_types=1);

namespace OpenAI\Codex\Types\Events;

readonly class TurnFailedEvent
{
    public string $type;

    public function __construct(
        public string $error,
    ) {
        $this->type = 'turn.failed';
    }
}
