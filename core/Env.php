<?php
// core/env.php

/**
 * Minimal .env loader. Each hospital installation configures its own
 * environment in the project root .env file.
 */
class Env
{
    private static $loaded = false;
    private static $vars = [];

    public static function load(string $path): void
    {
        if (self::$loaded) {
            return;
        }
        self::$loaded = true;

        if (!is_readable($path)) {
            return;
        }

        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);

            if ($line === '' || $line[0] === '#') {
                continue;
            }

            if (strpos($line, 'export ') === 0) {
                $line = substr($line, 7);
            }

            $pos = strpos($line, '=');
            if ($pos === false) {
                continue;
            }

            $key = trim(substr($line, 0, $pos));
            $value = trim(substr($line, $pos + 1));

            if (strlen($value) >= 2) {
                $first = $value[0];
                $last = $value[strlen($value) - 1];
                if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                    $value = substr($value, 1, -1);
                }
            }

            // Real environment variables take precedence over .env values.
            $existing = getenv($key);
            if ($existing !== false) {
                self::$vars[$key] = $existing;
                $_ENV[$key] = $existing;
                continue;
            }

            self::$vars[$key] = $value;
            $_ENV[$key] = $value;
            putenv("$key=$value");
        }
    }

    /** Set an env value at runtime (overrides .env). */
    public static function set(string $key, string $value): void
    {
        self::$vars[$key] = $value;
        $_ENV[$key] = $value;
        putenv("$key=$value");
    }

    public static function get(string $key, $default = null)
    {
        $value = self::$vars[$key] ?? $_ENV[$key] ?? getenv($key);
        return ($value === false || $value === null || $value === '') ? $default : $value;
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $value = self::get($key);
        if ($value === null) {
            return $default;
        }
        return in_array(strtolower((string)$value), ['1', 'true', 'yes', 'on'], true);
    }

    public static function int(string $key, int $default = 0): int
    {
        $value = self::get($key);
        return ($value === null || !is_numeric($value)) ? $default : (int)$value;
    }
}
