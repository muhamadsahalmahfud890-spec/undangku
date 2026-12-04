<?php

declare(strict_types=1);

namespace Middleware;

use Core\Flash;
use Models\User;

/**
 * Middleware autentikasi pelanggan.
 * Memastikan sesi pelanggan valid, belum kedaluwarsa, dan tidak tertukar dengan sesi admin.
 */
final class AuthMiddleware
{
    public function handle(): bool
    {
        if (empty($_SESSION['auth_user_id'])) {
            Flash::set('warning', current_lang() === 'en'
                ? 'Please log in to access your customer dashboard.'
                : 'Silakan login terlebih dahulu untuk mengakses dashboard pelanggan.');
            redirect('/login');
        }

        $lifetime = (int) config('app.session.lifetime', 7200);
        $lastActivity = (int) ($_SESSION['auth_user_last_activity'] ?? 0);
        if ($lastActivity > 0 && (time() - $lastActivity) > $lifetime) {
            unset($_SESSION['auth_user_id'], $_SESSION['auth_user_last_activity'], $_SESSION['auth_user_name']);
            Flash::set('warning', current_lang() === 'en'
                ? 'Your session has expired. Please log in again.'
                : 'Sesi Anda telah berakhir. Silakan login kembali.');
            redirect('/login');
        }

        $userModel = new User();
        $user = $userModel->find((int) $_SESSION['auth_user_id']);
        if ($user === null || ($user['status'] ?? '') !== 'active') {
            unset($_SESSION['auth_user_id'], $_SESSION['auth_user_last_activity'], $_SESSION['auth_user_name']);
            Flash::set('error', current_lang() === 'en'
                ? 'Your account is inactive or suspended.'
                : 'Akun Anda tidak aktif atau sedang ditangguhkan.');
            redirect('/login');
        }

        $_SESSION['auth_user_last_activity'] = time();
        return true;
    }
}
