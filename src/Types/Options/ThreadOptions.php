<?php

declare(strict_types=1);

namespace OpenAI\Codex\Types\Options;

use OpenAI\Codex\Types\Enums\ApprovalMode;
use OpenAI\Codex\Types\Enums\ModelReasoningEffort;
use OpenAI\Codex\Types\Enums\SandboxMode;
use OpenAI\Codex\Types\Enums\WebSearchMode;

readonly class ThreadOptions
{
    /** @param string[]|null $additionalDirectories */
    public function __construct(
        public ?string $model = null,
        public ?SandboxMode $sandboxMode = null,
        public ?string $workingDirectory = null,
        public bool $skipGitRepoCheck = false,
        public ?ModelReasoningEffort $modelReasoningEffort = null,
        public ?bool $networkAccessEnabled = null,
        public ?WebSearchMode $webSearchMode = null,
        public ?bool $webSearchEnabled = null,
        public ?ApprovalMode $approvalPolicy = null,
        public ?array $additionalDirectories = null,
    ) {
    }
}
