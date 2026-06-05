# OpenAI Codex SDK for PHP

PHP 8.2 SDK для работы с [OpenAI Codex](https://openai.com/codex) CLI-агентом.
Точный порт пакета [`@openai/codex-sdk`](https://www.npmjs.com/package/@openai/codex-sdk) (TypeScript).

## Требования

- PHP **8.2+**
- Composer

## Установка

```bash
composer require neosoftware/openai-codex-sdk
```

## Бинарник Codex

SDK запускает `codex` (Codex CLI) как подпроцесс. Укажите путь к нему одним из способов:

**Через `CodexOptions`** — явно для конкретного экземпляра:
```php
new CodexOptions(codexPathOverride: '/usr/local/bin/codex')
```

**Установка в `vendor/bin`** — удобно для контейнеров и серверов, где Codex CLI не установлен глобально.
Команда скачивает бинарник для вашей платформы из npm и добавляет симлинк `vendor/bin/codex`:

```bash
vendor/bin/install-codex
```

Разрешения `allow-plugins` не требуются.

## Быстрый старт

```php
<?php
require 'vendor/autoload.php';

use OpenAI\Codex\Codex;
use OpenAI\Codex\Types\Options\CodexOptions;
use OpenAI\Codex\Types\Options\ThreadOptions;

$codex = new Codex(new CodexOptions(
    apiKey: $_ENV['OPENAI_API_KEY'],
));

$thread = $codex->startThread(new ThreadOptions(
    model: 'codex-mini-latest',
    skipGitRepoCheck: true,
));

$turn = $thread->run('Объясни что делает функция array_chunk в PHP.');

echo $turn->finalResponse;
```

---

## Инициализация

### `new Codex(CodexOptions $options = null)`

Создаёт главный объект SDK.

```php
$codex = new Codex(new CodexOptions(
    apiKey:            'sk-...',             // OpenAI API ключ (или через OPENAI_API_KEY env)
    baseUrl:           'https://...',        // кастомный API endpoint (опционально)
    codexPathOverride: '/usr/local/bin/codex', // свой бинарник (опционально)
    config: [                                // дополнительные --config флаги
        'disable_response_storage' => true,
    ],
    env: [                                   // если задан — process env НЕ наследуется
        'OPENAI_API_KEY' => 'sk-...',
        'HOME' => '/home/user',
    ],
));
```

### `CodexOptions`

| Свойство | Тип | По умолчанию | Описание |
|---|---|---|---|
| `apiKey` | `?string` | `null` | API-ключ OpenAI. Передаётся в бинарник как `CODEX_API_KEY` |
| `baseUrl` | `?string` | `null` | Кастомный URL API (`--config openai_base_url=...`) |
| `codexPathOverride` | `?string` | `null` | Абсолютный путь к своему бинарнику `codex` |
| `config` | `?array` | `null` | Произвольные пары `key => value` для флагов `--config` |
| `env` | `?array` | `null` | Переменные окружения для подпроцесса. Если `null` — подпроцесс наследует всё окружение PHP-процесса. Если задан явно — подпроцесс получит **только** указанные переменные |

---

## Треды (потоки разговора)

Codex работает в рамках тредов — каждый тред хранит историю диалога.

```php
// Новый тред
$thread = $codex->startThread(new ThreadOptions(...));

// Возобновить существующий тред по ID
$thread = $codex->resumeThread('019dc15c-a8aa-...', new ThreadOptions(...));

// Получить ID после первого запроса
echo $thread->getId(); // string|null
```

### `ThreadOptions`

| Свойство | Тип | По умолчанию | Описание |
|---|---|---|---|
| `model` | `?string` | `null` | Имя модели (`codex-mini-latest`, `gpt-4o`, …) |
| `sandboxMode` | `?SandboxMode` | `null` | Режим песочницы для выполнения команд |
| `workingDirectory` | `?string` | `null` | Рабочая директория агента (`--cd`) |
| `skipGitRepoCheck` | `bool` | `false` | Не требовать Git-репозиторий |
| `modelReasoningEffort` | `?ModelReasoningEffort` | `null` | Глубина "размышлений" модели |
| `networkAccessEnabled` | `?bool` | `null` | Доступ к сети из sandbox |
| `webSearchMode` | `?WebSearchMode` | `null` | Режим веб-поиска |
| `webSearchEnabled` | `?bool` | `null` | Включить/выключить веб-поиск (legacy) |
| `approvalPolicy` | `?ApprovalMode` | `null` | Политика подтверждения действий |
| `additionalDirectories` | `?string[]` | `null` | Дополнительные директории (`--add-dir`) |

---

## Запуск запросов

### `run()` — блокирующий

Выполняет запрос, ждёт полного ответа и возвращает `Turn`.

```php
$turn = $thread->run('Найди баг в src/Payment.php');

echo $turn->finalResponse;           // итоговый текстовый ответ агента
echo $turn->usage->outputTokens;     // потреблённые токены
foreach ($turn->items as $item) {   // все завершённые items
    // AgentMessageItem | CommandExecutionItem | FileChangeItem | ...
}
```

#### `Turn`

| Свойство | Тип | Описание |
|---|---|---|
| `finalResponse` | `string` | Последнее сообщение агента (или JSON при `outputSchema`) |
| `items` | `object[]` | Список всех завершённых [`ThreadItem`](#threaditems) |
| `usage` | `?Usage` | Информация о токенах |

---

### `runStreamed()` — стриминг

Возвращает `StreamedTurn` немедленно. События читаются по мере поступления через генератор.

```php
$streamed = $thread->runStreamed('Проверь все тесты и исправь ошибки');

foreach ($streamed->events() as $event) {
    match (true) {
        $event instanceof ThreadStartedEvent  => print("Thread: {$event->threadId}\n"),
        $event instanceof TurnCompletedEvent  => print("Токены: {$event->usage?->outputTokens}\n"),
        $event instanceof ItemStartedEvent    => print("Начало: {$event->item->type}\n"),
        $event instanceof ItemCompletedEvent  => match (true) {
            $event->item instanceof AgentMessageItem     => print($event->item->text . "\n"),
            $event->item instanceof CommandExecutionItem => print("$ {$event->item->command}\n"),
            $event->item instanceof FileChangeItem       => print("Файлов изменено: " . count($event->item->changes) . "\n"),
            default => null,
        },
        default => null,
    };
}
```

#### `StreamedTurn::events()` → `Generator<ThreadEvent>`

Генератор, последовательно выдающий события:

| Событие | Поля | Описание |
|---|---|---|
| `ThreadStartedEvent` | `threadId` | Тред создан, ID теперь доступен |
| `TurnStartedEvent` | — | Начало обработки запроса |
| `ItemStartedEvent` | `item` | Item начал выполняться |
| `ItemUpdatedEvent` | `item` | Промежуточное обновление item (вывод команды и т.п.) |
| `ItemCompletedEvent` | `item` | Item завершён |
| `TurnCompletedEvent` | `usage` | Запрос выполнен, статистика токенов |
| `TurnFailedEvent` | `error` | Агент вернул ошибку (бросает `TurnFailedException`) |
| `ThreadErrorEvent` | `message` | Нефатальная ошибка |

---

## Типы входных данных (Input)

Методы `run()` и `runStreamed()` принимают либо строку, либо массив объектов:

```php
// Простая строка
$thread->run('Объясни этот код');

// Текст + изображения
use OpenAI\Codex\Types\Input\TextInput;
use OpenAI\Codex\Types\Input\LocalImageInput;

$thread->run([
    new TextInput('Что не так на этом скриншоте?'),
    new LocalImageInput('/path/to/screenshot.png'),
    new TextInput('Обрати внимание на правый верхний угол.'),
]);
```

Несколько `TextInput` склеиваются через `\n\n`. Изображения передаются как `--image` флаги.

---

## ThreadItems

Каждый завершённый шаг агента — это item одного из типов:

### `AgentMessageItem`
Текстовый ответ агента.

```php
$item->id;    // string
$item->text;  // string — сообщение агента
```

### `ReasoningItem`
Внутренние "размышления" модели (если включены).

```php
$item->id;    // string
$item->text;  // string
```

### `CommandExecutionItem`
Выполненная shell-команда.

```php
$item->id;               // string
$item->command;          // string — команда, например "/bin/zsh -c 'php artisan test'"
$item->aggregatedOutput; // string — полный вывод команды
$item->exitCode;         // ?int — код возврата
$item->status;           // CommandExecutionStatus::InProgress|Completed|Failed
```

### `FileChangeItem`
Изменения файлов в рабочей директории.

```php
$item->id;      // string
$item->status;  // PatchApplyStatus::Completed|Failed
foreach ($item->changes as $change) {
    $change->path;        // string — путь к файлу
    $change->kind;        // PatchChangeKind::Add|Delete|Update
    $change->applyStatus; // PatchApplyStatus::Completed|Failed
}
```

### `McpToolCallItem`
Вызов инструмента через Model Context Protocol.

```php
$item->id;        // string
$item->server;    // string — имя MCP-сервера
$item->tool;      // string — имя инструмента
$item->arguments; // mixed — аргументы
$item->result;    // mixed — результат (после завершения)
$item->error;     // ?string — ошибка (если есть)
$item->status;    // McpToolCallStatus::InProgress|Completed|Failed
```

### `WebSearchItem`
Запрос веб-поиска.

```php
$item->id;     // string
$item->query;  // string — поисковый запрос
```

### `TodoListItem`
Список задач агента.

```php
$item->id;  // string
foreach ($item->items as $todo) {
    $todo->id;          // string
    $todo->description; // string
    $todo->completed;   // bool
}
```

### `ErrorItem`
Нефатальная ошибка в ходе выполнения.

```php
$item->id;      // string
$item->message; // string
```

---

## TurnOptions

Опции для конкретного запроса (передаются вторым аргументом в `run()` / `runStreamed()`):

```php
use OpenAI\Codex\Types\Options\TurnOptions;

$turn = $thread->run('Задача', new TurnOptions(
    outputSchema:   [...],   // JSON Schema для структурированного ответа
    timeoutSeconds: 120,     // таймаут ожидания ответа в секундах
));
```

| Свойство | Тип | Описание |
|---|---|---|
| `outputSchema` | `?array` | JSON Schema — агент вернёт JSON, совместимый со схемой |
| `timeoutSeconds` | `?int` | Максимальное время ожидания ответа |

### Структурированный вывод

OpenAI API требует `"additionalProperties": false` в схеме:

```php
$turn = $thread->run(
    'Верни данные о проекте',
    new TurnOptions(
        outputSchema: [
            'type'                 => 'object',
            'additionalProperties' => false,
            'properties' => [
                'name'    => ['type' => 'string'],
                'version' => ['type' => 'string'],
                'license' => ['type' => 'string'],
            ],
            'required' => ['name', 'version'],
        ],
    ),
);

$data = json_decode($turn->finalResponse, true);
echo $data['name'];
```

---

## Перечисления (Enums)

### `SandboxMode`

```php
use OpenAI\Codex\Types\Enums\SandboxMode;

SandboxMode::ReadOnly        // только чтение файловой системы
SandboxMode::WorkspaceWrite  // чтение + запись в рабочую директорию
SandboxMode::DangerFullAccess // полный доступ (без ограничений)
```

### `ModelReasoningEffort`

```php
use OpenAI\Codex\Types\Enums\ModelReasoningEffort;

ModelReasoningEffort::Minimal
ModelReasoningEffort::Low
ModelReasoningEffort::Medium
ModelReasoningEffort::High
ModelReasoningEffort::Xhigh
```

### `WebSearchMode`

```php
use OpenAI\Codex\Types\Enums\WebSearchMode;

WebSearchMode::Disabled  // веб-поиск отключён
WebSearchMode::Cached    // только кешированные результаты
WebSearchMode::Live      // живой поиск
```

### `ApprovalMode`

```php
use OpenAI\Codex\Types\Enums\ApprovalMode;

ApprovalMode::Never      // выполнять всё без подтверждения
ApprovalMode::OnRequest  // спрашивать разрешение у пользователя
ApprovalMode::OnFailure  // спрашивать только при ошибке
ApprovalMode::Untrusted  // строгий режим
```

---

## Обработка ошибок

```php
use OpenAI\Codex\Exceptions\CodexException;
use OpenAI\Codex\Exceptions\SpawnException;
use OpenAI\Codex\Exceptions\TurnFailedException;
use OpenAI\Codex\Exceptions\ParseException;

try {
    $turn = $thread->run('...');
} catch (TurnFailedException $e) {
    // Агент вернул ошибку (API error, невалидная схема и т.п.)
    echo "Ошибка агента: " . $e->getMessage();
} catch (SpawnException $e) {
    // Ошибка запуска или таймаут подпроцесса
    echo "Ошибка процесса: " . $e->getMessage();
} catch (ParseException $e) {
    // Агент вернул невалидный JSONL
    echo "Ошибка парсинга: " . $e->getMessage();
} catch (CodexException $e) {
    // Любая другая ошибка SDK
    echo "Ошибка SDK: " . $e->getMessage();
}
```

| Исключение | Когда |
|---|---|
| `TurnFailedException` | Агент вернул `turn.failed` (ошибка API, невалидная схема, …) |
| `SpawnException` | Бинарник не найден, не запустился, завис или завершился с ненулевым кодом |
| `ParseException` | Бинарник вернул невалидный JSON в JSONL-потоке |
| `CodexException` | Базовый класс всех исключений SDK |

---

## Полный пример

```php
<?php
require 'vendor/autoload.php';

use OpenAI\Codex\Codex;
use OpenAI\Codex\Types\Enums\ApprovalMode;
use OpenAI\Codex\Types\Enums\ModelReasoningEffort;
use OpenAI\Codex\Types\Enums\SandboxMode;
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

$codex = new Codex(new CodexOptions(
    apiKey: $_ENV['OPENAI_API_KEY'],
));

$thread = $codex->startThread(new ThreadOptions(
    model:                 'codex-mini-latest',
    sandboxMode:           SandboxMode::WorkspaceWrite,
    workingDirectory:      '/path/to/project',
    modelReasoningEffort:  ModelReasoningEffort::High,
    approvalPolicy:        ApprovalMode::Never,
));

// Стриминг с изображением
$streamed = $thread->runStreamed(
    [
        new TextInput('Что не так с этим кодом?'),
        new LocalImageInput('/tmp/screenshot.png'),
    ],
    new TurnOptions(timeoutSeconds: 180),
);

foreach ($streamed->events() as $event) {
    match (true) {
        $event instanceof ThreadStartedEvent  => printf("Thread: %s\n", $event->threadId),
        $event instanceof TurnCompletedEvent  => printf("Токены: %d\n", $event->usage?->outputTokens ?? 0),
        $event instanceof ItemCompletedEvent  => match (true) {
            $event->item instanceof AgentMessageItem     => printf("%s\n", $event->item->text),
            $event->item instanceof CommandExecutionItem => printf("$ %s\n", $event->item->command),
            $event->item instanceof FileChangeItem       => printf("Файлов: %d\n", count($event->item->changes)),
            default                                      => null,
        },
        default => null,
    };
}

// Продолжить разговор в том же треде
$turn = $thread->run('Теперь напиши тест для исправленного кода.');
echo $turn->finalResponse;

// Возобновить тред в новой сессии
$resumed = $codex->resumeThread($thread->getId());
$turn = $resumed->run('Что ты делал в прошлый раз?');
echo $turn->finalResponse;
```

---

## Лицензия

MIT
