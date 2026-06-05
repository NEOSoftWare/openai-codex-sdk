<?php

declare(strict_types=1);

namespace OpenAI\Codex\Types\Enums;

enum ModelReasoningEffort: string
{
    case Minimal = 'minimal';
    case Low     = 'low';
    case Medium  = 'medium';
    case High    = 'high';
    case Xhigh   = 'xhigh';
}
