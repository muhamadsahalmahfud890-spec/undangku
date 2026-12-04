<?php

declare(strict_types=1);

use Core\App;
use Core\Csrf;
use Core\Flash;
use Core\Translator;

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('config')) {
    function config(string $key, mixed $default = null): mixed
    {
        return App::config($key, $default);
    }
}

if (!function_exists('t')) {
    function t(string $key, mixed $default = null): mixed
    {
        return Translator::get($key, $default);
    }
}

if (!function_exists('current_lang')) {
    function current_lang(): string
    {
        return Translator::current();
    }
}

if (!function_exists('base_path_url')) {
    function base_path_url(): string
    {
        $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $scriptDir = rtrim(dirname($scriptName), '/');
        if (str_ends_with($scriptDir, '/public')) {
            $scriptDir = substr($scriptDir, 0, -7);
        }

        if ($scriptDir !== '' && $scriptDir !== '/') {
            return $scriptDir;
        }

        $configured = (string) config('app.url', '');
        $path = $configured !== '' ? (string) parse_url($configured, PHP_URL_PATH) : '';
        return rtrim($path, '/');
    }
}

if (!function_exists('url')) {
    function url(string $path = '/'): string
    {
        $base = base_path_url();
        $clean = '/' . ltrim($path, '/');
        if ($clean === '//') {
            $clean = '/';
        }

        return ($base === '' ? '' : $base) . $clean;
    }
}

if (!function_exists('asset_url')) {
    function asset_url(string $path): string
    {
        return url('assets/' . ltrim($path, '/'));
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return Csrf::token();
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="_csrf_token" value="' . e(Csrf::token()) . '">';
    }
}

if (!function_exists('old')) {
    function old(string $key, string $default = ''): string
    {
        return Flash::old($key, $default);
    }
}

if (!function_exists('redirect')) {
    function redirect(string $path): never
    {
        $target = str_starts_with($path, 'http://') || str_starts_with($path, 'https://')
            ? $path
            : url($path);
        header('Location: ' . $target);
        exit;
    }
}

if (!function_exists('client_ip')) {
    function client_ip(): string
    {
        $remote = (string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
        return filter_var($remote, FILTER_VALIDATE_IP) !== false ? $remote : '127.0.0.1';
    }
}

if (!function_exists('is_customer_logged_in')) {
    function is_customer_logged_in(): bool
    {
        return session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['auth_user_id']);
    }
}

if (!function_exists('is_admin_logged_in')) {
    function is_admin_logged_in(): bool
    {
        return session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['auth_admin_id']);
    }
}

if (!function_exists('json_response')) {
    /**
     * @param array<string, mixed> $payload
     */
    function json_response(array $payload, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }
}
