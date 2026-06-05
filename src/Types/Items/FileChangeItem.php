<?php

declare(strict_types=1);

namespace OpenAI\Codex\Types\Items;

use OpenAI\Codex\Types\Enums\PatchApplyStatus;

readonly class FileChangeItem
{
    public string $type;

    /** @param FileUpdateChange[] $changes */
    public function __construct(
        public string $id,
        public array $changes,
        public PatchApplyStatus $status,
    ) {
        $this->type = 'file_change';
    }
}
