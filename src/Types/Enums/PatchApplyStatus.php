<?php

declare(strict_types=1);

namespace OpenAI\Codex\Types\Enums;

enum PatchApplyStatus: string
{
    case Completed = 'completed';
    case Failed    = 'failed';
}
