<?php

declare(strict_types=1);

namespace Controllers;

use Core\View;

/**
 * Controller untuk menampilkan halaman error HTTP 404 dan 500.
 */
final class ErrorController
{
    public function notFound(): void
    {
        http_response_code(404);
        View::render('errors/404', [
            'pageTitle' => t('errors.404_title') . ' — ' . config('app.name', 'UndangKu'),
        ]);
    }

    public function serverError(?string $debugDetail = null): void
    {
        http_response_code(500);
        View::render('errors/500', [
            'pageTitle' => t('errors.500_title') . ' — ' . config('app.name', 'UndangKu'),
            'debugDetail' => $debugDetail,
        ]);
    }
}
