<?php

declare(strict_types=1);

namespace Core;

/**
 * Bootstrap inti aplikasi PHP Native.
 */
final class App
{
    private static string $rootPath = '';

    /** @var array<string, array<string, mixed>> */
    private static array $configs = [];

    private static bool $booted = false;

    public static function boot(string $rootPath): void
    {
        if (self::$booted) {
            return;
        }

        self::$booted = true;
        self::$rootPath = rtrim($rootPath, '/\\');

        self::registerAutoloader();
        require_once self::$rootPath . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'Helpers.php';

        Env::load(self::$rootPath . DIRECTORY_SEPARATOR . '.env');

        self::loadConfigs();

        $timezone = (string) self::config('app.timezone', 'Asia/Jakarta');
        date_default_timezone_set($timezone);

        Logger::init(self::$rootPath . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR . 'app.log');
        View::init(self::$rootPath . DIRECTORY_SEPARATOR . 'views');

        ErrorHandler::register((bool) self::config('app.debug', false));

        self::startSession();

        Translator::init(
            self::$rootPath . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'lang',
            (string) self::config('app.default_lang', 'id'),
            (array) self::config('app.supported_langs', ['id', 'en'])
        );

        Database::configure((array) (self::$configs['database'] ?? []));
    }

    public static function rootPath(): string
    {
        return self::$rootPath;
    }

    public static function config(string $key, mixed $default = null): mixed
    {
        $segments = explode('.', $key);
        $group = array_shift($segments);
        if ($group === null || !isset(self::$configs[$group])) {
            return $default;
        }

        $value = self::$configs[$group];
        foreach ($segments as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value;
    }

    private static function registerAutoloader(): void
    {
        spl_autoload_register(static function (string $class): void {
            $prefixes = [
                'Core\\' => 'core/',
                'Controllers\\' => 'controllers/',
                'Models\\' => 'models/',
                'Middleware\\' => 'middleware/',
                'Services\\' => 'services/',
            ];

            foreach ($prefixes as $prefix => $dir) {
                if (!str_starts_with($class, $prefix)) {
                    continue;
                }

                $relative = substr($class, strlen($prefix));
                $file = self::$rootPath . DIRECTORY_SEPARATOR . $dir . str_replace('\\', DIRECTORY_SEPARATOR, $relative) . '.php';
                if (is_file($file)) {
                    require_once $file;
                }
                return;
            }
        });
    }

    private static function loadConfigs(): void
    {
        $configDir = self::$rootPath . DIRECTORY_SEPARATOR . 'config';
        foreach (['app', 'database', 'services'] as $name) {
            $file = $configDir . DIRECTORY_SEPARATOR . $name . '.php';
            if (is_file($file)) {
                $data = require $file;
                self::$configs[$name] = is_array($data) ? $data : [];
            }
        }
    }

    private static function startSession(): void
    {
        if (PHP_SAPI === 'cli' || session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $sessionName = (string) self::config('app.session.name', 'undangku_session');
        $lifetime = (int) self::config('app.session.lifetime', 7200);
        $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

        $sessionSavePath = self::$rootPath . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'sessions';
        if (is_dir($sessionSavePath) && is_writable($sessionSavePath)) {
            session_save_path($sessionSavePath);
        }

        session_name($sessionName);
        session_set_cookie_params([
            'lifetime' => $lifetime,
            'path' => '/',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        ini_set('session.use_strict_mode', '1');
        session_start();
    }
}
