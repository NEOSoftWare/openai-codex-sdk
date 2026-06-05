<?php

declare(strict_types=1);

namespace OpenAI\Codex\Internal;

use OpenAI\Codex\Exceptions\ParseException;
use OpenAI\Codex\Types\Events\ItemCompletedEvent;
use OpenAI\Codex\Types\Events\ItemStartedEvent;
use OpenAI\Codex\Types\Events\ItemUpdatedEvent;
use OpenAI\Codex\Types\Events\ThreadErrorEvent;
use OpenAI\Codex\Types\Events\ThreadStartedEvent;
use OpenAI\Codex\Types\Events\TurnCompletedEvent;
use OpenAI\Codex\Types\Events\TurnFailedEvent;
use OpenAI\Codex\Types\Events\TurnStartedEvent;
use OpenAI\Codex\Types\Usage;

/** @internal */
final class EventFactory
{
    public static function fromJson(string $line): object
    {
        $data = json_decode($line, true);
        if (! is_array($data)) {
            throw new ParseException("Failed to parse event: {$line}");
        }

        return match ($data['type'] ?? '') {
            'thread.started'  => new ThreadStartedEvent(threadId: $data['thread_id'] ?? ''),
            'turn.started'    => new TurnStartedEvent(),
            'turn.completed'  => new TurnCompletedEvent(
                usage: isset($data['usage']) ? Usage::fromArray($data['usage']) : null,
            ),
            'turn.failed'     => new TurnFailedEvent(
                error: is_array($data['error'])
                    ? ($data['error']['message'] ?? json_encode($data['error']))
                    : (string) ($data['error'] ?? ''),
            ),
            'item.started'    => new ItemStartedEvent(item: ItemFactory::parse($data['item'] ?? [])),
            'item.updated'    => new ItemUpdatedEvent(item: ItemFactory::parse($data['item'] ?? [])),
            'item.completed'  => new ItemCompletedEvent(item: ItemFactory::parse($data['item'] ?? [])),
            'error'           => new ThreadErrorEvent(message: $data['message'] ?? ''),
            default           => (object) $data,
        };
    }
}
