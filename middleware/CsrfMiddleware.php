<?php

declare(strict_types=1);

namespace Middleware;

use Core\Csrf;
use Core\View;

/**
 * Memvalidasi token CSRF pada permintaan POST.
 */
final class CsrfMiddleware
{
    public function handle(): bool
    {
        $submitted = $_POST['_csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
        if (Csrf::validate(is_string($submitted) ? $submitted : null)) {
            return true;
        }

        http_response_code(403);
        View::render('errors/403', [
            'pageTitle' => '403 — ' . config('app.name', 'UndangKu'),
            'title' => current_lang() === 'en' ? 'Invalid Security Token' : 'Token Keamanan Tidak Valid',
            'message' => current_lang() === 'en'
                ? 'Your CSRF security token is missing, invalid, or expired. Please reload the page and try again.'
                : 'Token keamanan CSRF tidak ditemukan, tidak valid, atau telah kedaluwarsa. Silakan muat ulang halaman dan coba lagi.',
        ]);
        return false;
    }
}
