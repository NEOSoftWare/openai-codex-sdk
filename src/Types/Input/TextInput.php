<?php

declare(strict_types=1);

namespace OpenAI\Codex\Types\Input;

readonly class TextInput
{
    public string $type;

    public function __construct(
        public string $text,
    ) {
        $this->type = 'text';
    }
}
