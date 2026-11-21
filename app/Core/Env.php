<?php

declare(strict_types=1);

/**
 * Lightweight .env file loader.
 * Reads KEY=VALUE pairs into $_ENV and putenv() without external dependencies.
 */
class Env
{
    public static function load(string $filePath): void
    {
        if (!is_file($filePath) || !is_readable($filePath)) {
            return;
        }

        $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || strpos($trimmed, '#') === 0 || strpos($trimmed, '=') === false) {
                continue;
            }

            list($name, $value) = explode('=', $trimmed, 2);
            $name = trim($name);
            $value = trim($value);

            // Strip surrounding quotes if present
            $len = strlen($value);
            if ($len >= 2 && (($value[0] === '"' && $value[$len - 1] === '"') || ($value[0] === "'" && $value[$len - 1] === "'"))) {
                $value = substr($value, 1, -1);
            }

            if ($name !== '' && !isset($_ENV[$name])) {
                $_ENV[$name] = $value;
                putenv("{$name}={$value}");
            }
        }
    }

    public static function get(string $key, string $default = ''): string
    {
        if (isset($_ENV[$key])) {
            return (string) $_ENV[$key];
        }

        $val = getenv($key);
        return $val !== false ? (string) $val : $default;
    }
}

