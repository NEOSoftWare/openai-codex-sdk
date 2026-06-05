<?php

declare(strict_types=1);

namespace OpenAI\Codex;

use OpenAI\Codex\Internal\CodexExec;
use OpenAI\Codex\Types\Options\CodexOptions;
use OpenAI\Codex\Types\Options\ThreadOptions;

/**
 * Main entry point for the OpenAI Codex PHP SDK.
 *
 * Mirrors the TypeScript @openai/codex-sdk public API:
 *   new Codex(options?)
 *   startThread(threadOptions?)
 *   resumeThread(id, threadOptions?)
 *
 * Example:
 *   $codex  = new Codex(new CodexOptions(apiKey: 'sk-...'));
 *   $thread = $codex->startThread(new ThreadOptions(model: 'codex-mini'));
 *   $turn   = $thread->run('Explain src/Codex.php');
 *   echo $turn->finalResponse;
 */
class Codex
{
    private CodexExec $exec;

    public function __construct(?CodexOptions $options = null)
    {
        $this->exec = new CodexExec($options ?? new CodexOptions());
    }

    /**
     * Creates a new conversation thread.
     */
    public function startThread(?ThreadOptions $options = null): Thread
    {
        return new Thread($this->exec, $options ?? new ThreadOptions());
    }

    /**
     * Resumes an existing conversation thread by its ID.
     */
    public function resumeThread(string $id, ?ThreadOptions $options = null): Thread
    {
        return new Thread($this->exec, $options ?? new ThreadOptions(), $id);
    }
}
