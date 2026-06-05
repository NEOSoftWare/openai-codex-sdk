<?php

declare(strict_types=1);

namespace OpenAI\Codex\Internal;

use OpenAI\Codex\Exceptions\CodexException;

/**
 * Serializes PHP values to TOML inline format for --config flags.
 * Mirrors the JS tomlSerialize() logic in @openai/codex-sdk exactly.
 *
 * @internal
 */
final class TomlSerializer
{
    public static function serialize(mixed $value): string
    {
        if (is_string($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if (is_int($value)) {
            return (string) $value;
        }

        if (is_float($value)) {
            if (is_nan($value) || is_infinite($value)) {
                throw new CodexException('TOML config values must be finite numbers.');
            }
            return (string) $value;
        }

        if (is_null($value)) {
            throw new CodexException('null is not a valid TOML config value.');
        }

        if (is_array($value)) {
            if (array_is_list($value)) {
                $parts = array_map(static fn($v) => self::serialize($v), $value);
                return '[' . implode(', ', $parts) . ']';
            }

            // Associative array → inline TOML table {key = val, ...}
            $parts = [];
            foreach ($value as $k => $v) {
                $parts[] = self::formatKey((string) $k) . ' = ' . self::serialize($v);
            }
            return '{' . implode(', ', $parts) . '}';
        }

        throw new CodexException('Unsupported TOML config value type: ' . gettype($value));
    }

    private static function formatKey(string $key): string
    {
        if (preg_match('/^[A-Za-z0-9_-]+$/', $key)) {
            return $key;
        }
        return json_encode($key, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
