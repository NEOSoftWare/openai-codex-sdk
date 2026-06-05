<?php

declare(strict_types=1);

namespace OpenAI\Codex\Types\Enums;

enum PatchChangeKind: string
{
    case Add    = 'add';
    case Delete = 'delete';
    case Update = 'update';
}
