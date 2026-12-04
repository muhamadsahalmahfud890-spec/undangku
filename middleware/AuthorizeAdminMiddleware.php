<?php

declare(strict_types=1);

namespace Middleware;

use Models\Admin;

/**
 * Middleware otorisasi khusus admin.
 * Seluruh admin memiliki hak akses yang sama (role = admin, tanpa super-admin).
 */
final class AuthorizeAdminMiddleware
{
    public function handle(): bool
    {
        $adminId = (int) ($_SESSION['auth_admin_id'] ?? 0);
        if ($adminId <= 0) {
            http_response_code(403);
            redirect('/admin/login');
        }

        $admin = (new Admin())->find($adminId);
        if ($admin === null || (int) ($admin['is_active'] ?? 0) !== 1 || ($admin['role'] ?? '') !== 'admin') {
            http_response_code(403);
            unset($_SESSION['auth_admin_id'], $_SESSION['auth_admin_last_activity'], $_SESSION['auth_admin_name']);
            redirect('/admin/login');
        }

        return true;
    }
}
