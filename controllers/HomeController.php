<?php

declare(strict_types=1);

namespace Controllers;

use Core\Database;
use Core\Translator;
use Core\View;

/**
 * Controller halaman utama sementara dan pengecekan kesehatan sistem.
 */
final class HomeController
{
    public function index(): void
    {
        $dbStatus = Database::checkConnection();

        View::render('home/index', [
            'pageTitle' => (string) t('meta.title'),
            'pageDescription' => (string) t('meta.description'),
            'dbConnected' => $dbStatus['connected'],
            'phpVersion' => PHP_VERSION,
            'appEnv' => (string) config('app.env', 'local'),
            'activeLang' => current_lang(),
        ]);
    }

    public function health(): void
    {
        $dbStatus = Database::checkConnection();
        $statusCode = $dbStatus['connected'] ? 200 : 503;

        json_response([
            'status' => $dbStatus['connected'] ? 'ok' : 'degraded',
            'app' => (string) config('app.name', 'UndangKu'),
            'environment' => (string) config('app.env', 'local'),
            'database' => $dbStatus['message'],
            'timestamp' => date(DATE_ATOM),
        ], $statusCode);
    }

    /**
     * @param array<string, string> $params
     */
    public function switchLanguage(array $params): void
    {
        $lang = strtolower(trim($params['code'] ?? 'id'));
        Translator::setLang($lang);

        header('Location: ' . url('/'));
        exit;
    }
}
