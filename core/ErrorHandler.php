<?php

declare(strict_types=1);

namespace Core;

use ErrorException;
use Throwable;

/**
 * Penanganan error dan exception global agar error internal dicatat aman ke log
 * dan tidak membocorkan detail sensitif ke pengguna.
 */
final class ErrorHandler
{
    private static bool $debug = false;

    public static function register(bool $debug): void
    {
        self::$debug = $debug;

        error_reporting(E_ALL);
        ini_set('display_errors', $debug ? '1' : '0');

        set_error_handler([self::class, 'handleError']);
        set_exception_handler([self::class, 'handleException']);
        register_shutdown_function([self::class, 'handleShutdown']);
    }

    public static function handleError(int $severity, string $message, string $file, int $line): bool
    {
        if (!(error_reporting() & $severity)) {
            return false;
        }

        throw new ErrorException($message, 0, $severity, $file, $line);
    }

    public static function handleException(Throwable $exception): void
    {
        Logger::error('Unhandled exception', [
            'type' => $exception::class,
            'message' => $exception->getMessage(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
        ]);

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        if (PHP_SAPI === 'cli') {
            $cliMessage = self::$debug
                ? sprintf("[%s] %s in %s:%d\n", $exception::class, $exception->getMessage(), $exception->getFile(), $exception->getLine())
                : "Internal error occurred. Check logs/app.log.\n";
            fwrite(STDERR, $cliMessage);
            exit(1);
        }

        http_response_code(500);

        $debugDetail = self::$debug
            ? sprintf(
                "%s: %s in %s:%d",
                $exception::class,
                $exception->getMessage(),
                $exception->getFile(),
                $exception->getLine()
            )
            : null;

        try {
            View::render('errors/500', [
                'pageTitle' => t('errors.500_title') . ' — ' . config('app.name', 'UndangKu'),
                'debugDetail' => $debugDetail,
            ]);
        } catch (Throwable) {
            echo '<h1>500 - Internal Server Error</h1>';
        }
    }

    public static function handleShutdown(): void
    {
        $error = error_get_last();
        if ($error === null) {
            return;
        }

        $fatalTypes = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR];
        if (!in_array($error['type'], $fatalTypes, true)) {
            return;
        }

        self::handleException(new ErrorException(
            $error['message'],
            0,
            $error['type'],
            $error['file'],
            $error['line']
        ));
    }
}
