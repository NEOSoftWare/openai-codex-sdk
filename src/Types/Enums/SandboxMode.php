<?php

declare(strict_types=1);

namespace OpenAI\Codex\Types\Enums;

enum SandboxMode: string
{
    case ReadOnly        = 'read-only';
    case WorkspaceWrite  = 'workspace-write';
    case DangerFullAccess = 'danger-full-access';
}
