<?php

declare(strict_types=1);

namespace OpenAI\Codex\Types;

/**
 * Wraps a Generator that yields ThreadEvent objects as they arrive from the Codex subprocess.
 *
 * Usage:
 *   foreach ($streamedTurn->events() as $event) { ... }
 */
class StreamedTurn
{
    /** @var \Generator<int, object, mixed, void> */
    private \Generator $generator;

    /** @param \Generator<int, object, mixed, void> $generator */
    public function __construct(\Generator $generator)
    {
        $this->generator = $generator;
    }

    /**
     * Returns a generator that yields typed ThreadEvent objects.
     *
     * @return \Generator<int, object, mixed, void>
     */
    public function events(): \Generator
    {
        return $this->generator;
    }
}

/** @internal alias kept for parity with TS RunStreamedResult */
class_alias(StreamedTurn::class, 'OpenAI\Codex\Types\RunStreamedResult');
