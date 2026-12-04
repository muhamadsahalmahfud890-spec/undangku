<?php

declare(strict_types=1);

namespace Core;

/**
 * Env Loader
 * Memuat variabel environment dari file .env tanpa ketergantungan pihak ketiga.
 */
final class Env
{
    private static bool $loaded = false;

    /** @var array<string, string> */
    private static array $variables = [];

    public static function load(string $filePath): void
    {
        if (self::$loaded) {
            return;
        }

        self::$loaded = true;

        if (!is_file($filePath) || !is_readable($filePath)) {
            return;
        }

        $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }

            $eqPos = strpos($trimmed, '=');
            if ($eqPos === false) {
                continue;
            }

            $key = trim(substr($trimmed, 0, $eqPos));
            $value = trim(substr($trimmed, $eqPos + 1));

            if ($key === '') {
                continue;
            }

            // Hapus tanda kutip pembungkus jika ada
            if (
                (str_starts_with($value, '"') && str_ends_with($value, '"')) ||
                (str_starts_with($value, "'") && str_ends_with($value, "'"))
            ) {
                $value = substr($value, 1, -1);
            }

            self::$variables[$key] = $value;
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, self::$variables)) {
            return self::castValue(self::$variables[$key]);
        }

        if (array_key_exists($key, $_ENV)) {
            return self::castValue((string) $_ENV[$key]);
        }

        $sys = getenv($key);
        if ($sys !== false) {
            return self::castValue($sys);
        }

        return $default;
    }

    private static function castValue(string $value): mixed
    {
        return match (strtolower($value)) {
            'true', '(true)' => true,
            'false', '(false)' => false,
            'null', '(null)' => null,
            default => $value,
        };
    }
}
