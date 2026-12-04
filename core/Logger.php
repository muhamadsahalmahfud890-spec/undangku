<?php

declare(strict_types=1);

namespace Core;

/**
 * Logger sederhana berbasis file di direktori logs/.
 */
final class Logger
{
    private static string $logFile = '';

    public static function init(string $logFile): void
    {
        self::$logFile = $logFile;
    }

    /**
     * @param array<string, mixed> $context
     */
    public static function error(string $message, array $context = []): void
    {
        self::write('ERROR', $message, $context);
    }

    /**
     * @param array<string, mixed> $context
     */
    public static function info(string $message, array $context = []): void
    {
        self::write('INFO', $message, $context);
    }

    /**
     * @param array<string, mixed> $context
     */
    private static function write(string $level, string $message, array $context = []): void
    {
        if (self::$logFile === '') {
            return;
        }

        $dir = dirname(self::$logFile);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $timestamp = date('Y-m-d H:i:s');
        $contextJson = $context !== [] ? ' ' . json_encode($context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : '';
        $entry = sprintf("[%s] [%s] %s%s%s", $timestamp, $level, $message, $contextJson, PHP_EOL);

        @file_put_contents(self::$logFile, $entry, FILE_APPEND | LOCK_EX);
    }
}
