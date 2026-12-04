<?php

declare(strict_types=1);

namespace Middleware;

/**
 * Mengalihkan pelanggan yang sudah login dari halaman tamu (/login, /register).
 */
final class GuestMiddleware
{
    public function handle(): bool
    {
        if (!empty($_SESSION['auth_user_id'])) {
            redirect('/dashboard');
        }

        return true;
    }
}
