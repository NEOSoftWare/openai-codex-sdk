<?php

declare(strict_types=1);

namespace OpenAI\Codex\Internal;

/**
 * Composer post-install script that downloads the platform-specific Codex
 * binary from the npm registry and installs it into vendor/bin.
 *
 * Registered in composer.json under scripts.post-install-cmd / post-update-cmd.
 *
 * @internal
 */
final class BinaryInstaller
{
    /** Fallback version used when npm registry is unreachable. */
    private const FALLBACK_VERSION = '0.125.0';

    /** Maps our platform triple to the npm package suffix. */
    private const TRIPLE_TO_NPM = [
        'x86_64-apple-darwin'        => 'darwin-x64',
        'aarch64-apple-darwin'       => 'darwin-arm64',
        'x86_64-unknown-linux-musl'  => 'linux-x64',
        'aarch64-unknown-linux-musl' => 'linux-arm64',
        'x86_64-pc-windows-msvc'     => 'win32-x64',
        'aarch64-pc-windows-msvc'    => 'win32-arm64',
    ];

    /**
     * Entry point called by Composer (post-install-cmd / post-update-cmd).
     *
     * @param \Composer\Script\Event $event
     */
    public static function install(object $event): void
    {
        try {
            $binDir = (string) $event->getComposer()->getConfig()->get('bin-dir');
        } catch (\Throwable) {
            $binDir = '';
        }
        self::installWithBinDir($binDir, $event->getIO());
    }

    /**
     * Entry point for the Composer Plugin (POST_PACKAGE_INSTALL / POST_PACKAGE_UPDATE).
     */
    public static function installWithBinDir(string $binDir, object $io): void
    {
        try {
            $triple = PlatformDetector::detectTriple();
        } catch (\Throwable $e) {
            $io->writeError('  <warning>Codex installer: ' . $e->getMessage() . '</warning>');
            return;
        }

        $npmPlatform = self::TRIPLE_TO_NPM[$triple] ?? null;
        if ($npmPlatform === null) {
            $io->writeError("  <warning>Codex installer: no npm package known for triple '{$triple}'</warning>");
            return;
        }

        $binaryName  = PHP_OS_FAMILY === 'Windows' ? 'codex.exe' : 'codex';
        $packageRoot = PlatformDetector::projectRoot();
        $binDest     = $packageRoot . '/bin/' . $triple . '/' . $binaryName;

        // Already present and executable — just ensure vendor/bin link.
        if (file_exists($binDest) && is_executable($binDest)) {
            $io->write('  - Codex binary already present, skipping download.');
            self::linkBin($binDir, $binDest, $binaryName, $io);
            return;
        }

        $version = self::resolveVersion($io);
        $io->write("  - Downloading Codex binary <info>{$npmPlatform}</info> v<info>{$version}</info> …");

        $tarball = self::downloadTarball($npmPlatform, $version, $io);
        if ($tarball === null) {
            return;
        }

        try {
            self::extractAndInstall($tarball, $triple, $binaryName, $binDest, $io);
        } catch (\Throwable $e) {
            $io->writeError('  <error>Codex installer: ' . $e->getMessage() . '</error>');
            return;
        } finally {
            if (is_file($tarball)) {
                unlink($tarball);
            }
        }

        self::linkBin($binDir, $binDest, $binaryName, $io);
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    private static function resolveVersion(object $io): string
    {
        // Allow pinning via env var (useful in CI)
        $envVersion = getenv('CODEX_BINARY_VERSION');
        if ($envVersion !== false && $envVersion !== '') {
            return $envVersion;
        }

        $url  = 'https://registry.npmjs.org/@openai/codex/latest';
        $json = self::httpGet($url, 15);

        if ($json !== null) {
            $data = json_decode($json, true);
            if (isset($data['version']) && is_string($data['version'])) {
                return $data['version'];
            }
        }

        $io->write('  <comment>Could not fetch latest version from npm; using ' . self::FALLBACK_VERSION . '</comment>');
        return self::FALLBACK_VERSION;
    }

    private static function downloadTarball(string $npmPlatform, string $version, object $io): ?string
    {
        // Platform packages are published as @openai/codex with version {version}-{platform}
        // e.g. https://registry.npmjs.org/@openai/codex/-/codex-0.125.0-darwin-x64.tgz
        $url    = "https://registry.npmjs.org/@openai/codex/-/codex-{$version}-{$npmPlatform}.tgz";
        $tmpTgz = tempnam(sys_get_temp_dir(), 'codex-dl-') . '.tgz';

        $data = self::httpGet($url, 120);
        if ($data === null) {
            $io->writeError("  <error>Codex installer: failed to download from {$url}</error>");
            return null;
        }

        file_put_contents($tmpTgz, $data);
        return $tmpTgz;
    }

    private static function extractAndInstall(
        string $tarball,
        string $triple,
        string $binaryName,
        string $dest,
        object $io,
    ): void {
        $tmpDir = sys_get_temp_dir() . '/codex-extract-' . uniqid('', true);
        mkdir($tmpDir, 0755, true);

        try {
            self::extractTarball($tarball, $tmpDir);

            // Expected path inside the npm tarball
            $innerPath = $tmpDir . '/package/vendor/' . $triple . '/codex/' . $binaryName;

            if (!file_exists($innerPath)) {
                // Fallback: search the entire extracted tree
                $innerPath = self::findBinary($tmpDir, $binaryName);
            }

            if ($innerPath === null || !file_exists($innerPath)) {
                throw new \RuntimeException(
                    "Binary '{$binaryName}' not found in tarball. "
                    . "Expected path: package/vendor/{$triple}/codex/{$binaryName}"
                );
            }

            $destDir = dirname($dest);
            if (!is_dir($destDir)) {
                mkdir($destDir, 0755, true);
            }

            if (!copy($innerPath, $dest)) {
                throw new \RuntimeException("Failed to copy binary to {$dest}");
            }
            chmod($dest, 0755);
        } finally {
            self::removeDirectory($tmpDir);
        }

        $io->write("  - Codex binary installed → <info>{$dest}</info>");
    }

    private static function extractTarball(string $tarball, string $destDir): void
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            $cmd  = 'tar -xzf ' . escapeshellarg($tarball) . ' -C ' . escapeshellarg($destDir) . ' 2>&1';
            $out  = [];
            $code = 0;
            exec($cmd, $out, $code);

            if ($code !== 0) {
                throw new \RuntimeException('tar extraction failed: ' . implode("\n", $out));
            }
            return;
        }

        // Windows: decompress .tgz → .tar, then extract
        $tarFile = substr($tarball, 0, -4); // remove .tgz
        $gz = new \PharData($tarball);
        $gz->decompress();                   // produces .tar file

        $tar = new \PharData($tarFile);
        $tar->extractTo($destDir);

        if (is_file($tarFile)) {
            unlink($tarFile);
        }
    }

    private static function findBinary(string $dir, string $binaryName): ?string
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            $out  = [];
            $code = 0;
            exec('find ' . escapeshellarg($dir) . ' -name ' . escapeshellarg($binaryName) . ' -type f 2>/dev/null', $out, $code);
            return $out[0] ?? null;
        }

        // Pure PHP fallback
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir));
        foreach ($it as $file) {
            if ($file->isFile() && $file->getFilename() === $binaryName) {
                return $file->getPathname();
            }
        }
        return null;
    }

    private static function linkBin(string $binDir, string $binPath, string $binaryName, object $io): void
    {
        if ($binDir === '') {
            return;
        }

        if (!is_dir($binDir)) {
            mkdir($binDir, 0755, true);
        }

        $link = $binDir . DIRECTORY_SEPARATOR . $binaryName;

        // Remove stale symlink/file
        if (is_link($link) || file_exists($link)) {
            unlink($link);
        }

        if (PHP_OS_FAMILY !== 'Windows') {
            if (!symlink($binPath, $link)) {
                // Symlink failed (e.g. cross-filesystem) — copy instead
                copy($binPath, $link);
                chmod($link, 0755);
            }
        } else {
            copy($binPath, $link);
        }

        $io->write("  - Codex binary linked → <info>{$link}</info>");
    }

    /**
     * Minimal HTTP GET using cURL → file_get_contents fallback.
     * Returns response body string on success, null on failure.
     */
    private static function httpGet(string $url, int $timeoutSeconds): ?string
    {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_TIMEOUT        => $timeoutSeconds,
                CURLOPT_USERAGENT      => 'neosoftware/openai-codex-sdk (composer-installer)',
            ]);
            $body = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($body !== false && $code === 200) {
                return (string) $body;
            }
            return null;
        }

        // Fallback: file_get_contents
        $ctx  = stream_context_create(['http' => [
            'timeout'     => $timeoutSeconds,
            'user_agent'  => 'neosoftware/openai-codex-sdk (composer-installer)',
            'ignore_errors' => false,
        ]]);
        $body = @file_get_contents($url, false, $ctx);
        return $body !== false ? $body : null;
    }

    private static function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $items = array_diff((array) scandir($dir), ['.', '..']);
        foreach ($items as $item) {
            $path = $dir . '/' . $item;
            is_dir($path) ? self::removeDirectory($path) : unlink($path);
        }
        rmdir($dir);
    }
}
