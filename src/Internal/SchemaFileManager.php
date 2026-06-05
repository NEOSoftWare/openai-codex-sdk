<?php

declare(strict_types=1);

namespace OpenAI\Codex\Internal;

use OpenAI\Codex\Exceptions\CodexException;

/**
 * Writes outputSchema to a temporary file for --output-schema flag,
 * and cleans up the file when done. Mirrors the JS createOutputSchemaFile().
 *
 * @internal
 */
final class SchemaFileManager
{
    private ?string $dir = null;
    public readonly ?string $schemaPath;

    public function __construct(?array $outputSchema)
    {
        if ($outputSchema === null) {
            $this->schemaPath = null;
            return;
        }

        $tmpDir = sys_get_temp_dir();
        $this->dir = $tmpDir . DIRECTORY_SEPARATOR . 'codex-output-schema-' . bin2hex(random_bytes(8));

        if (! mkdir($this->dir, 0700, true)) {
            throw new CodexException("Failed to create temp directory for outputSchema.");
        }

        $path = $this->dir . DIRECTORY_SEPARATOR . 'schema.json';
        $encoded = json_encode($outputSchema, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

        if (file_put_contents($path, $encoded) === false) {
            $this->cleanup();
            throw new CodexException("Failed to write outputSchema to temp file.");
        }

        $this->schemaPath = $path;
    }

    public function cleanup(): void
    {
        if ($this->dir === null || ! is_dir($this->dir)) {
            return;
        }

        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($files as $file) {
            /** @var \SplFileInfo $file */
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }

        rmdir($this->dir);
        $this->dir = null;
    }
}
