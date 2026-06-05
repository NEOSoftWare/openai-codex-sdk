<?php

declare(strict_types=1);

namespace OpenAI\Codex\Types\Items;

readonly class WebSearchItem
{
    public string $type;

    public function __construct(
        public string $id,
        public string $query,
    ) {
        $this->type = 'web_search';
    }
}
