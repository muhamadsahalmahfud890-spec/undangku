<?php

declare(strict_types=1);

namespace Controllers;

use Core\Database;
use Core\Translator;
use Core\View;
use Models\Package;
use Models\Template;
use Models\TemplateCategory;

/**
 * Controller halaman utama, pengecekan kesehatan sistem, dan pengalih bahasa.
 */
final class HomeController
{
    public function index(): void
    {
        $templateModel = new Template();
        $categoryModel = new TemplateCategory();
        $packageModel = new Package();

        $templates = $templateModel->searchCatalog('', '', 'newest', 6);
        $categories = $categoryModel->findAllActiveAlphabetical(current_lang());
        $packages = $packageModel->findAllActiveWithFeatures();

        View::render('home/index', [
            'pageTitle' => (string) t('meta.title'),
            'pageDescription' => (string) t('meta.description'),
            'templates' => $templates,
            'categories' => $categories,
            'packages' => $packages,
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
