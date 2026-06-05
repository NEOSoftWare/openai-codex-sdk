<?php

declare(strict_types=1);

namespace OpenAI\Codex\Types\Events;

readonly class ThreadErrorEvent
{
    public string $type;

    public function __construct(
        public string $message,
    ) {
        $this->type = 'error';
    }
}
