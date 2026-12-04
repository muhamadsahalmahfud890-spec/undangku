<?php

declare(strict_types=1);

namespace Middleware;

use Core\Flash;
use Models\Admin;

/**
 * Middleware autentikasi admin (terisolasi dari sesi pelanggan).
 */
final class AdminAuthMiddleware
{
    public function handle(): bool
    {
        if (empty($_SESSION['auth_admin_id'])) {
            Flash::set('warning', current_lang() === 'en'
                ? 'Please log in as an administrator.'
                : 'Silakan login sebagai admin terlebih dahulu.');
            redirect('/admin/login');
        }

        $lifetime = (int) config('app.session.lifetime', 7200);
        $lastActivity = (int) ($_SESSION['auth_admin_last_activity'] ?? 0);
        if ($lastActivity > 0 && (time() - $lastActivity) > $lifetime) {
            unset($_SESSION['auth_admin_id'], $_SESSION['auth_admin_last_activity'], $_SESSION['auth_admin_name']);
            Flash::set('warning', current_lang() === 'en'
                ? 'Admin session expired. Please log in again.'
                : 'Sesi admin telah berakhir. Silakan login kembali.');
            redirect('/admin/login');
        }

        $adminModel = new Admin();
        $admin = $adminModel->find((int) $_SESSION['auth_admin_id']);
        if ($admin === null || (int) ($admin['is_active'] ?? 0) !== 1) {
            unset($_SESSION['auth_admin_id'], $_SESSION['auth_admin_last_activity'], $_SESSION['auth_admin_name']);
            Flash::set('error', current_lang() === 'en'
                ? 'Administrator account is inactive.'
                : 'Akun admin tidak aktif.');
            redirect('/admin/login');
        }

        $_SESSION['auth_admin_last_activity'] = time();
        return true;
    }
}
