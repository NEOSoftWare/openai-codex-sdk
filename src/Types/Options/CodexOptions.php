<?php

declare(strict_types=1);

namespace OpenAI\Codex\Types\Options;

readonly class CodexOptions
{
    /**
     * @param array<string, mixed>|null  $config  Flattened config overrides passed as --config flags
     * @param array<string, string>|null $env     Environment variables (if set, process.env is NOT inherited)
     */
    public function __construct(
        public ?string $apiKey = null,
        public ?string $baseUrl = null,
        public ?array $config = null,
        public ?array $env = null,
        public ?string $codexPathOverride = null,
    ) {
    }
}
