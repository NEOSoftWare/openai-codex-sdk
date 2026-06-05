<?php

declare(strict_types=1);

namespace OpenAI\Codex\Types;

readonly class Turn
{
    /**
     * @param object[] $items All completed thread items
     */
    public function __construct(
        public array $items,
        public string $finalResponse,
        public ?Usage $usage,
    ) {
    }
}

/** @internal alias kept for parity with TS RunResult */
class_alias(Turn::class, 'OpenAI\Codex\Types\RunResult');
