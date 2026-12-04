<?php

declare(strict_types=1);

namespace Middleware;

/**
 * Mengalihkan admin yang sudah login dari halaman login admin.
 */
final class AdminGuestMiddleware
{
    public function handle(): bool
    {
        if (!empty($_SESSION['auth_admin_id'])) {
            redirect('/admin/dashboard');
        }

        return true;
    }
}
