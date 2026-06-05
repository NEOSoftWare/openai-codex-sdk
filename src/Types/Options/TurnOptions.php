<?php

declare(strict_types=1);

namespace OpenAI\Codex\Types\Options;

readonly class TurnOptions
{
    /**
     * @param array<string, mixed>|null $outputSchema  JSON schema for structured output
     * @param int|null                  $timeoutSeconds Process timeout in seconds (null = no timeout)
     */
    public function __construct(
        public ?array $outputSchema = null,
        public ?int $timeoutSeconds = null,
    ) {
    }
}
