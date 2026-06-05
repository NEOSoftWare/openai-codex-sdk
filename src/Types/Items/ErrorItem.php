<?php

declare(strict_types=1);

namespace OpenAI\Codex\Types\Items;

readonly class ErrorItem
{
    public string $type;

    public function __construct(
        public string $id,
        public string $message,
    ) {
        $this->type = 'error';
    }
}
