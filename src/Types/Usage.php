<?php

declare(strict_types=1);

namespace OpenAI\Codex\Types;

readonly class Usage
{
    public function __construct(
        public int $inputTokens,
        public int $cachedInputTokens,
        public int $outputTokens,
        public int $reasoningOutputTokens,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            inputTokens: (int) ($data['input_tokens'] ?? 0),
            cachedInputTokens: (int) ($data['cached_input_tokens'] ?? 0),
            outputTokens: (int) ($data['output_tokens'] ?? 0),
            reasoningOutputTokens: (int) ($data['reasoning_output_tokens'] ?? 0),
        );
    }
}
