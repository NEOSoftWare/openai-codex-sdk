<?php

declare(strict_types=1);

namespace OpenAI\Codex\Types\Items;

readonly class AgentMessageItem
{
    public string $type;

    public function __construct(
        public string $id,
        public string $text,
    ) {
        $this->type = 'agent_message';
    }
}
