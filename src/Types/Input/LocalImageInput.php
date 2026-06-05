<?php

declare(strict_types=1);

namespace OpenAI\Codex\Types\Input;

readonly class LocalImageInput
{
    public string $type;

    public function __construct(
        public string $path,
    ) {
        $this->type = 'local_image';
    }
}
