<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use OpenAI\Codex\Codex;
use OpenAI\Codex\Types\Options\CodexOptions;
use OpenAI\Codex\Types\Options\ThreadOptions;

$codex = new Codex(
    new CodexOptions(
        apiKey: getenv('OPENAI_API_KEY') ?: null,
    )
);

$thread = $codex->startThread(
    new ThreadOptions(
        model: 'gpt-5.5',
        skipGitRepoCheck: true,
    )
);

echo "=== run() — blocking ===" . PHP_EOL;
$turn = $thread->run('Скажи "привет" на русском языке одним словом.');
echo "Thread ID: " . ($thread->getId() ?? 'unknown') . PHP_EOL;
echo "Response: " . $turn->finalResponse . PHP_EOL;
echo "Tokens: " . ($turn->usage?->outputTokens ?? 0) . PHP_EOL;

echo PHP_EOL . "=== runStreamed() — streaming ===" . PHP_EOL;
$thread2  = $codex->startThread(new ThreadOptions(skipGitRepoCheck: true));
$streamed = $thread2->runStreamed('Перечисли 3 языка программирования.');

foreach ($streamed->events() as $event) {
    $type = $event->type ?? get_class($event);
    echo "[{$type}]" . PHP_EOL;
}
