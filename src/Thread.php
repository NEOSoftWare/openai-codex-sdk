<?php

declare(strict_types=1);

namespace OpenAI\Codex;

use OpenAI\Codex\Internal\CodexExec;
use OpenAI\Codex\Types\Events\ItemCompletedEvent;
use OpenAI\Codex\Types\Events\ThreadStartedEvent;
use OpenAI\Codex\Types\Events\TurnCompletedEvent;
use OpenAI\Codex\Types\Input\LocalImageInput;
use OpenAI\Codex\Types\Input\TextInput;
use OpenAI\Codex\Types\Items\AgentMessageItem;
use OpenAI\Codex\Types\Options\ThreadOptions;
use OpenAI\Codex\Types\Options\TurnOptions;
use OpenAI\Codex\Types\StreamedTurn;
use OpenAI\Codex\Types\Turn;
use OpenAI\Codex\Types\Usage;

/**
 * Represents a conversation thread with the Codex agent.
 *
 * Obtain an instance via {@see Codex::startThread()} or {@see Codex::resumeThread()}.
 */
class Thread
{
    private ?string $id;

    /**
     * @internal Use Codex::startThread() / Codex::resumeThread() instead.
     */
    public function __construct(
        private readonly CodexExec $exec,
        private readonly ThreadOptions $threadOptions,
        ?string $id = null,
    ) {
        $this->id = $id;
    }

    /**
     * The thread ID, available after the first turn has started.
     * null before any turn has been executed.
     */
    public function getId(): ?string
    {
        return $this->id;
    }

    /**
     * Runs a turn and streams events as they arrive from the Codex subprocess.
     *
     * @param string|array<TextInput|LocalImageInput> $input
     */
    public function runStreamed(string|array $input, ?TurnOptions $turnOptions = null): StreamedTurn
    {
        $turnOptions ??= new TurnOptions();
        [$prompt, $images] = $this->normalizeInput($input);

        $generator = $this->runStreamedInternal($prompt, $images, $turnOptions);

        return new StreamedTurn($generator);
    }

    /**
     * Runs a turn, buffers all events, and returns a completed Turn.
     *
     * @param string|array<TextInput|LocalImageInput> $input
     */
    public function run(string|array $input, ?TurnOptions $turnOptions = null): Turn
    {
        $turnOptions ??= new TurnOptions();
        [$prompt, $images] = $this->normalizeInput($input);

        $items         = [];
        $finalResponse = '';
        $usage         = null;

        foreach ($this->runStreamedInternal($prompt, $images, $turnOptions) as $event) {
            if ($event instanceof ItemCompletedEvent) {
                $items[] = $event->item;

                if ($event->item instanceof AgentMessageItem) {
                    $finalResponse = $event->item->text;
                }
            } elseif ($event instanceof TurnCompletedEvent) {
                $usage = $event->usage;
            }
        }

        return new Turn(items: $items, finalResponse: $finalResponse, usage: $usage);
    }

    /**
     * @return \Generator<int, object, mixed, void>
     */
    private function runStreamedInternal(string $prompt, array $images, TurnOptions $turnOptions): \Generator
    {
        foreach ($this->exec->run($prompt, $images, $this->threadOptions, $turnOptions, $this->id) as $event) {
            if ($event instanceof ThreadStartedEvent) {
                $this->id = $event->threadId;
            }

            yield $event;
        }
    }

    /**
     * Normalises string|UserInput[] to [$prompt, $images[]] — mirrors normalizeInput() in the TS SDK.
     *
     * @param string|array<TextInput|LocalImageInput> $input
     * @return array{string, string[]}
     */
    private function normalizeInput(string|array $input): array
    {
        if (is_string($input)) {
            return [$input, []];
        }

        $textParts = [];
        $images    = [];

        foreach ($input as $item) {
            if ($item instanceof TextInput) {
                $textParts[] = $item->text;
            } elseif ($item instanceof LocalImageInput) {
                $images[] = $item->path;
            }
        }

        return [implode("\n\n", $textParts), $images];
    }
}
