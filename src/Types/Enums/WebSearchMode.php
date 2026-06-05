<?php

declare(strict_types=1);

namespace OpenAI\Codex\Types\Enums;

enum WebSearchMode: string
{
    case Disabled = 'disabled';
    case Cached   = 'cached';
    case Live     = 'live';
}
