<?php

declare(strict_types=1);

namespace OpenAI\Codex\Types\Items;

use OpenAI\Codex\Types\Enums\PatchChangeKind;
use OpenAI\Codex\Types\Enums\PatchApplyStatus;

readonly class FileUpdateChange
{
    public function __construct(
        public string $path,
        public PatchChangeKind $kind,
        public PatchApplyStatus $applyStatus,
    ) {
    }
}
