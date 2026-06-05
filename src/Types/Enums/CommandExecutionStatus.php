<?php

declare(strict_types=1);

namespace OpenAI\Codex\Types\Enums;

enum CommandExecutionStatus: string
{
    case InProgress = 'in_progress';
    case Completed  = 'completed';
    case Failed     = 'failed';
}
