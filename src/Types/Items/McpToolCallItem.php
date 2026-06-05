<?php

declare(strict_types=1);

namespace OpenAI\Codex\Types\Items;

use OpenAI\Codex\Types\Enums\McpToolCallStatus;

readonly class McpToolCallItem
{
    public string $type;

    public function __construct(
        public string $id,
        public string $server,
        public string $tool,
        public mixed $arguments,
        public McpToolCallStatus $status,
        public mixed $result = null,
        public ?string $error = null,
    ) {
        $this->type = 'mcp_tool_call';
    }
}
