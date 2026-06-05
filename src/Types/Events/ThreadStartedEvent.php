<?php

declare(strict_types=1);

namespace OpenAI\Codex\Types\Events;

readonly class ThreadStartedEvent
{
    public string $type;

    public function __construct(
        public string $threadId,
    ) {
        $this->type = 'thread.started';
    }
}
