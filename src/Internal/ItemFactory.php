<?php

declare(strict_types=1);

namespace OpenAI\Codex\Internal;

use OpenAI\Codex\Types\Enums\CommandExecutionStatus;
use OpenAI\Codex\Types\Enums\McpToolCallStatus;
use OpenAI\Codex\Types\Enums\PatchApplyStatus;
use OpenAI\Codex\Types\Enums\PatchChangeKind;
use OpenAI\Codex\Types\Items\AgentMessageItem;
use OpenAI\Codex\Types\Items\CommandExecutionItem;
use OpenAI\Codex\Types\Items\ErrorItem;
use OpenAI\Codex\Types\Items\FileChangeItem;
use OpenAI\Codex\Types\Items\FileUpdateChange;
use OpenAI\Codex\Types\Items\McpToolCallItem;
use OpenAI\Codex\Types\Items\ReasoningItem;
use OpenAI\Codex\Types\Items\TodoItem;
use OpenAI\Codex\Types\Items\TodoListItem;
use OpenAI\Codex\Types\Items\WebSearchItem;

/** @internal */
final class ItemFactory
{
    public static function parse(array $data): object
    {
        return match ($data['type'] ?? '') {
            'agent_message'    => new AgentMessageItem(id: $data['id'], text: $data['text'] ?? ''),
            'reasoning'        => new ReasoningItem(id: $data['id'], text: $data['text'] ?? ''),
            'command_execution' => new CommandExecutionItem(
                id: $data['id'],
                command: $data['command'] ?? '',
                aggregatedOutput: $data['aggregated_output'] ?? '',
                status: CommandExecutionStatus::from($data['status'] ?? 'completed'),
                exitCode: isset($data['exit_code']) ? (int) $data['exit_code'] : null,
            ),
            'file_change' => new FileChangeItem(
                id: $data['id'],
                changes: array_map(
                    static fn(array $c) => new FileUpdateChange(
                        path: $c['path'] ?? '',
                        kind: PatchChangeKind::from($c['kind'] ?? 'update'),
                        applyStatus: PatchApplyStatus::from($c['apply_status'] ?? 'completed'),
                    ),
                    $data['changes'] ?? [],
                ),
                status: PatchApplyStatus::from($data['status'] ?? 'completed'),
            ),
            'mcp_tool_call' => new McpToolCallItem(
                id: $data['id'],
                server: $data['server'] ?? '',
                tool: $data['tool'] ?? '',
                arguments: $data['arguments'] ?? null,
                status: McpToolCallStatus::from($data['status'] ?? 'completed'),
                result: $data['result'] ?? null,
                error: $data['error'] ?? null,
            ),
            'web_search' => new WebSearchItem(id: $data['id'], query: $data['query'] ?? ''),
            'todo_list'  => new TodoListItem(
                id: $data['id'],
                items: array_map(
                    static fn(array $t) => new TodoItem(
                        id: $t['id'] ?? '',
                        description: $t['description'] ?? '',
                        completed: (bool) ($t['completed'] ?? false),
                    ),
                    $data['items'] ?? [],
                ),
            ),
            'error'  => new ErrorItem(id: $data['id'], message: $data['message'] ?? ''),
            default  => (object) $data,
        };
    }
}
