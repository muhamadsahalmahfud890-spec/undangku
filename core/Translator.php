<?php

declare(strict_types=1);

namespace Core;

/**
 * Pengelola bahasa sederhana (default Bahasa Indonesia, mendukung Bahasa Inggris).
 */
final class Translator
{
    private static string $currentLang = 'id';

    /** @var array<int, string> */
    private static array $supportedLangs = ['id', 'en'];

    /** @var array<string, mixed> */
    private static array $messages = [];

    private static string $langDir = '';

    /**
     * @param array<int, string> $supportedLangs
     */
    public static function init(string $langDir, string $defaultLang = 'id', array $supportedLangs = ['id', 'en']): void
    {
        self::$langDir = rtrim($langDir, '/\\');
        self::$supportedLangs = $supportedLangs;

        $selected = $defaultLang;
        if (isset($_SESSION['app_lang']) && is_string($_SESSION['app_lang'])) {
            $selected = $_SESSION['app_lang'];
        }

        if (!in_array($selected, self::$supportedLangs, true)) {
            $selected = 'id';
        }

        self::setLang($selected);
    }

    public static function setLang(string $lang): bool
    {
        if (!in_array($lang, self::$supportedLangs, true)) {
            return false;
        }

        self::$currentLang = $lang;
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['app_lang'] = $lang;
        }

        $file = self::$langDir . DIRECTORY_SEPARATOR . $lang . '.php';
        if (is_file($file)) {
            $loaded = require $file;
            self::$messages = is_array($loaded) ? $loaded : [];
        }

        return true;
    }

    public static function current(): string
    {
        return self::$currentLang;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $segments = explode('.', $key);
        $value = self::$messages;

        foreach ($segments as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default ?? $key;
            }
            $value = $value[$segment];
        }

        return $value;
    }
}
