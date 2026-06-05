<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use OpenAI\Codex\Codex;
use OpenAI\Codex\Types\Enums\ApprovalMode;
use OpenAI\Codex\Types\Enums\ModelReasoningEffort;
use OpenAI\Codex\Types\Enums\SandboxMode;
use OpenAI\Codex\Types\Enums\WebSearchMode;
use OpenAI\Codex\Types\Events\ItemCompletedEvent;
use OpenAI\Codex\Types\Events\ThreadStartedEvent;
use OpenAI\Codex\Types\Events\TurnCompletedEvent;
use OpenAI\Codex\Types\Input\LocalImageInput;
use OpenAI\Codex\Types\Input\TextInput;
use OpenAI\Codex\Types\Items\AgentMessageItem;
use OpenAI\Codex\Types\Items\CommandExecutionItem;
use OpenAI\Codex\Types\Items\FileChangeItem;
use OpenAI\Codex\Types\Options\CodexOptions;
use OpenAI\Codex\Types\Options\ThreadOptions;
use OpenAI\Codex\Types\Options\TurnOptions;

$codex = new Codex(
    new CodexOptions(
        apiKey: getenv('OPENAI_API_KEY') ?: null,
        config: [
            'disable_response_storage' => true,
        ],
    )
);

// Полный набор ThreadOptions
$threadOptions = new ThreadOptions(
    model: 'gpt-5.5',
    sandboxMode: SandboxMode::ReadOnly,
    skipGitRepoCheck: true,
    modelReasoningEffort: ModelReasoningEffort::Medium,
    webSearchMode: WebSearchMode::Disabled,
    approvalPolicy: ApprovalMode::Never,
);

$thread = $codex->startThread($threadOptions);

// Смешанный ввод: текст + изображение
$input = [
    new TextInput('Что ты видишь на этом скриншоте?'),
    // new LocalImageInput('/path/to/screenshot.png'),
];

// Стриминг с детальной обработкой событий
$streamed = $thread->runStreamed($input, new TurnOptions(timeoutSeconds: 120));

foreach ($streamed->events() as $event) {
    match (true) {
        $event instanceof ThreadStartedEvent  => printf("Thread started: %s\n", $event->threadId),
        $event instanceof TurnCompletedEvent  => printf("Tokens used: %d\n", $event->usage?->outputTokens ?? 0),
        $event instanceof ItemCompletedEvent  => match (true) {
            $event->item instanceof AgentMessageItem     => printf("Agent: %s\n", $event->item->text),
            $event->item instanceof CommandExecutionItem => printf("Command: %s\n", $event->item->command),
            $event->item instanceof FileChangeItem       => printf("Files changed: %d\n", count($event->item->changes)),
            default => null,
        },
        default => null,
    };
}

// Продолжение существующего треда
$threadId = $thread->getId();
if ($threadId !== null) {
    echo "\nResuming thread {$threadId}...\n";
    $resumed = $codex->resumeThread($threadId, $threadOptions);
    $turn    = $resumed->run('Напомни, что ты сказал в предыдущем сообщении.');
    echo "Resumed response: " . $turn->finalResponse . "\n";
}

// Структурированный вывод
$jsonThread = $codex->startThread(new ThreadOptions(skipGitRepoCheck: true));
$jsonTurn   = $jsonThread->run(
    'Верни JSON с полями name и version для PHP 8.2',
    new TurnOptions(
        outputSchema: [
            'type'                 => 'object',
            'additionalProperties' => false,   // required by OpenAI structured output API
            'properties'           => [
                'name'    => ['type' => 'string'],
                'version' => ['type' => 'string'],
            ],
            'required' => ['name', 'version'],
        ],
    ),
);

var_export($jsonTurn);

$parsed = json_decode($jsonTurn->finalResponse, true);
echo "\nStructured output: " . print_r($parsed, true) . "\n";
