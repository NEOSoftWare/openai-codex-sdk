<?php

declare(strict_types=1);

namespace OpenAI\Codex\Types\Items;

use OpenAI\Codex\Types\Enums\CommandExecutionStatus;

readonly class CommandExecutionItem
{
    public string $type;

    public function __construct(
        public string $id,
        public string $command,
        public string $aggregatedOutput,
        public CommandExecutionStatus $status,
        public ?int $exitCode = null,
    ) {
        $this->type = 'command_execution';
    }
}
