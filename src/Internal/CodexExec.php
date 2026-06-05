<?php

declare(strict_types=1);

namespace OpenAI\Codex\Internal;

use OpenAI\Codex\Exceptions\SpawnException;
use OpenAI\Codex\Exceptions\TurnFailedException;
use OpenAI\Codex\Types\Enums\WebSearchMode;
use OpenAI\Codex\Types\Events\TurnFailedEvent;
use OpenAI\Codex\Types\Options\CodexOptions;
use OpenAI\Codex\Types\Options\ThreadOptions;
use OpenAI\Codex\Types\Options\TurnOptions;

/**
 * Spawns the Codex CLI binary, writes the prompt to stdin, and reads
 * JSONL-encoded ThreadEvents from stdout line by line.
 *
 * @internal
 */
final class CodexExec
{
    private string $binaryPath;
    private CodexOptions $codexOptions;

    public function __construct(CodexOptions $codexOptions)
    {
        $this->codexOptions = $codexOptions;
        $this->binaryPath   = PlatformDetector::resolveBinaryPath($codexOptions->codexPathOverride);
    }

    /**
     * Runs a single turn and yields typed ThreadEvent objects from stdout.
     *
     * @param string        $prompt
     * @param string[]      $images
     * @param ThreadOptions $threadOptions
     * @param TurnOptions   $turnOptions
     * @param string|null   $threadId
     *
     * @return \Generator<int, object, mixed, void>
     *
     * @throws SpawnException
     * @throws TurnFailedException
     */
    public function run(
        string $prompt,
        array $images,
        ThreadOptions $threadOptions,
        TurnOptions $turnOptions,
        ?string $threadId,
    ): \Generator {
        $schemaManager = new SchemaFileManager($turnOptions->outputSchema);

        // Redirect stderr to a temp file to prevent pipe-buffer deadlock
        // (binary may write to stderr while we're reading stdout).
        $stderrFile = tempnam(sys_get_temp_dir(), 'codex-stderr-');

        $process = null;
        $stdin   = null;
        $stdout  = null;

        try {
            $args = $this->buildArgs($threadOptions, $turnOptions, $threadId, $schemaManager, $images);
            $env  = $this->buildEnv();

            $descriptors = [
                0 => ['pipe', 'r'],  // stdin:  child reads,  PHP writes
                1 => ['pipe', 'w'],  // stdout: child writes, PHP reads  ← key fix
                2 => ['file', $stderrFile, 'w'],
            ];

            $process = proc_open(
                array_merge([$this->binaryPath], $args),
                $descriptors,
                $pipes,
                $threadOptions->workingDirectory ?? getcwd() ?: null,
                $env,
            );

            if (! is_resource($process)) {
                throw new SpawnException("Failed to spawn codex process: {$this->binaryPath}");
            }

            [$stdin, $stdout] = $pipes;

            fwrite($stdin, $prompt);
            fclose($stdin);
            $stdin = null;

            // stream_set_timeout() returns false on pipes and corrupts stream state.
            // Use stream_select() for per-read deadline instead.
            $deadline = $turnOptions->timeoutSeconds !== null
                ? time() + $turnOptions->timeoutSeconds
                : null;

            // Read JSONL events line-by-line until stdout closes.
            // fgets() return value is the reliable EOF signal for pipes.
            while (true) {
                if ($deadline !== null) {
                    $remaining = $deadline - time();
                    if ($remaining <= 0) {
                        throw new SpawnException(
                            "Codex process timed out after {$turnOptions->timeoutSeconds}s."
                        );
                    }
                    $read = [$stdout];
                    $write = $except = [];
                    $ready = stream_select($read, $write, $except, $remaining);
                    if ($ready === false || $ready === 0) {
                        throw new SpawnException(
                            "Codex process timed out after {$turnOptions->timeoutSeconds}s."
                        );
                    }
                }

                $line = fgets($stdout);
                if ($line === false) {
                    break;
                }

                $line = trim($line);
                if ($line === '') {
                    continue;
                }

                $event = EventFactory::fromJson($line);

                if ($event instanceof TurnFailedEvent) {
                    // Throw immediately; finally block handles cleanup.
                    throw new TurnFailedException($event->error);
                }

                yield $event;
            }

            fclose($stdout);
            $stdout = null;

            $exitCode = proc_close($process);
            $process  = null;

            if ($exitCode !== 0) {
                $stderr = is_file($stderrFile) ? trim((string) file_get_contents($stderrFile)) : '';
                throw new SpawnException(
                    "Codex Exec exited with code {$exitCode}"
                    . ($stderr !== '' ? ": {$stderr}" : '')
                );
            }
        } finally {
            if ($stdin !== null && is_resource($stdin)) {
                fclose($stdin);
            }
            if ($stdout !== null && is_resource($stdout)) {
                fclose($stdout);
            }
            if ($process !== null && is_resource($process)) {
                proc_terminate($process);
                proc_close($process);
            }
            if (is_file($stderrFile)) {
                unlink($stderrFile);
            }
            $schemaManager->cleanup();
        }
    }

    /** @return string[] */
    private function buildArgs(
        ThreadOptions $threadOptions,
        TurnOptions $turnOptions,
        ?string $threadId,
        SchemaFileManager $schemaManager,
        array $images,
    ): array {
        $args = ['exec', '--json'];

        // Global config overrides from CodexOptions
        if ($this->codexOptions->baseUrl !== null) {
            $args[] = '--config';
            $args[] = 'openai_base_url=' . TomlSerializer::serialize($this->codexOptions->baseUrl);
        }

        if ($this->codexOptions->config !== null) {
            foreach ($this->codexOptions->config as $key => $value) {
                $args[] = '--config';
                $args[] = $key . '=' . TomlSerializer::serialize($value);
            }
        }

        // Thread-level options
        if ($threadOptions->model !== null) {
            $args[] = '--model';
            $args[] = $threadOptions->model;
        }

        if ($threadOptions->sandboxMode !== null) {
            $args[] = '--sandbox';
            $args[] = $threadOptions->sandboxMode->value;
        }

        if ($threadOptions->workingDirectory !== null) {
            $args[] = '--cd';
            $args[] = $threadOptions->workingDirectory;
        }

        if ($threadOptions->additionalDirectories !== null) {
            foreach ($threadOptions->additionalDirectories as $dir) {
                $args[] = '--add-dir';
                $args[] = $dir;
            }
        }

        if ($threadOptions->skipGitRepoCheck) {
            $args[] = '--skip-git-repo-check';
        }

        if ($threadOptions->modelReasoningEffort !== null) {
            $args[] = '--config';
            $args[] = 'model_reasoning_effort=' . TomlSerializer::serialize($threadOptions->modelReasoningEffort->value);
        }

        if ($threadOptions->networkAccessEnabled !== null) {
            $args[] = '--config';
            $args[] = 'sandbox_workspace_write.network_access=' . TomlSerializer::serialize($threadOptions->networkAccessEnabled);
        }

        // webSearchEnabled (legacy bool) takes precedence over webSearchMode
        if ($threadOptions->webSearchEnabled !== null) {
            $mode = $threadOptions->webSearchEnabled ? WebSearchMode::Live->value : WebSearchMode::Disabled->value;
            $args[] = '--config';
            $args[] = 'web_search=' . TomlSerializer::serialize($mode);
        } elseif ($threadOptions->webSearchMode !== null) {
            $args[] = '--config';
            $args[] = 'web_search=' . TomlSerializer::serialize($threadOptions->webSearchMode->value);
        }

        if ($threadOptions->approvalPolicy !== null) {
            $args[] = '--config';
            $args[] = 'approval_policy=' . TomlSerializer::serialize($threadOptions->approvalPolicy->value);
        }

        // Thread resumption
        if ($threadId !== null) {
            $args[] = 'resume';
            $args[] = $threadId;
        }

        // Images
        foreach ($images as $imagePath) {
            $args[] = '--image';
            $args[] = $imagePath;
        }

        // Structured output schema
        if ($schemaManager->schemaPath !== null) {
            $args[] = '--output-schema';
            $args[] = $schemaManager->schemaPath;
        }

        return $args;
    }

    /** @return array<string, string> */
    private function buildEnv(): array
    {
        $env = $this->codexOptions->env !== null
            ? $this->codexOptions->env
            : array_filter(getenv(), static fn($v) => $v !== false);

        $env['CODEX_INTERNAL_ORIGINATOR_OVERRIDE'] = 'codex_sdk_php';

        if ($this->codexOptions->apiKey !== null) {
            $env['CODEX_API_KEY'] = $this->codexOptions->apiKey;
        }

        return $env;
    }
}
