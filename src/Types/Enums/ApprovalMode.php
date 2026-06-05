<?php

declare(strict_types=1);

namespace OpenAI\Codex\Types\Enums;

enum ApprovalMode: string
{
    case Never     = 'never';
    case OnRequest = 'on-request';
    case OnFailure = 'on-failure';
    case Untrusted = 'untrusted';
}
