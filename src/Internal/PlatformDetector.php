<?php

declare(strict_types=1);

namespace OpenAI\Codex\Internal;

use OpenAI\Codex\Exceptions\SpawnException;

/**
 * Resolves the path to the bundled codex binary for the current platform.
 *
 * Search order in resolveBinaryPath():
 *  1. $override — explicit path via CodexOptions::$codexPathOverride
 *  2. bin/{triple}/codex[.exe]  — platform subdir inside the package
 *  3. vendor/bin/codex[.exe]    — Composer symlink (when installed as dependency)
 *
 * Supported triples:
 *   x86_64-apple-darwin          bin/x86_64-apple-darwin/codex
 *   aarch64-apple-darwin         bin/aarch64-apple-darwin/codex
 *   x86_64-unknown-linux-musl    bin/x86_64-unknown-linux-musl/codex
 *   aarch64-unknown-linux-musl   bin/aarch64-unknown-linux-musl/codex
 *   x86_64-pc-windows-msvc       bin/x86_64-pc-windows-msvc/codex.exe
 *   aarch64-pc-windows-msvc      bin/aarch64-pc-windows-msvc/codex.exe
 *
 * @internal
 */
final class PlatformDetector
{
    private static string $projectRoot = '';

    public static function resolveBinaryPath(?string $override): string
    {
        if ($override !== null) {
            if (! file_exists($override)) {
                throw new SpawnException("codexPathOverride points to a non-existent file: {$override}");
            }
            return $override;
        }

        $bundled = self::bundledBinaryPath();
        if ($bundled !== null) {
            return $bundled;
        }

        $triple = self::detectTriple();
        throw new SpawnException(
            "Codex binary not found for platform '{$triple}'.\n" .
            "Run: composer install  (downloads the binary automatically)\n" .
            "Or place the binary at: bin/{$triple}/codex"
        );
    }

    /**
     * Returns the path to the installed codex binary, or null if not found.
     *
     * Checks two locations:
     *  1. bin/{triple}/codex[.exe]  — platform subdir inside the package
     *  2. ../../bin/codex[.exe]     — vendor/bin/ (when installed as dependency)
     */
    public static function bundledBinaryPath(): ?string
    {
        $binaryName = PHP_OS_FAMILY === 'Windows' ? 'codex.exe' : 'codex';

        // 1. Platform-specific subdir inside the package: bin/{triple}/codex
        try {
            $triple = self::detectTriple();
            $path   = self::projectRoot() . DIRECTORY_SEPARATOR . 'bin'
                . DIRECTORY_SEPARATOR . $triple
                . DIRECTORY_SEPARATOR . $binaryName;

            if (file_exists($path) && is_executable($path)) {
                return $path;
            }
        } catch (\Throwable) {
            // unknown platform — skip
        }

        // 2. vendor/bin/codex — Composer symlink created by BinaryInstaller
        // projectRoot() = vendor/neosoftware/openai-codex-sdk → two levels up = vendor/
        $vendorBin = dirname(self::projectRoot(), 2)
            . DIRECTORY_SEPARATOR . 'bin'
            . DIRECTORY_SEPARATOR . $binaryName;

        if (file_exists($vendorBin) && is_executable($vendorBin)) {
            return $vendorBin;
        }

        return null;
    }

    public static function detectTriple(): string
    {
        $os   = strtolower(PHP_OS_FAMILY);
        $arch = strtolower(php_uname('m'));

        $normalizedArch = match (true) {
            in_array($arch, ['x86_64', 'amd64'], true)  => 'x86_64',
            in_array($arch, ['aarch64', 'arm64'], true) => 'aarch64',
            default => throw new SpawnException("Unsupported CPU architecture: {$arch}"),
        };

        return match ($os) {
            'linux'   => "{$normalizedArch}-unknown-linux-musl",
            'darwin'  => "{$normalizedArch}-apple-darwin",
            'windows' => "{$normalizedArch}-pc-windows-msvc",
            default   => throw new SpawnException("Unsupported OS family: {$os}"),
        };
    }

    /** Returns the absolute path to the project root (directory containing composer.json). */
    public static function projectRoot(): string
    {
        if (self::$projectRoot === '') {
            // src/Internal/PlatformDetector.php → go up 2 levels
            self::$projectRoot = dirname(__DIR__, 2);
        }
        return self::$projectRoot;
    }
}
