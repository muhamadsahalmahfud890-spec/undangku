<?php

declare(strict_types=1);

namespace Middleware;

use Core\Flash;
use Models\User;

/**
 * Middleware otorisasi khusus pelanggan.
 * Memastikan akun sudah terverifikasi email dan berstatus aktif.
 */
final class AuthorizeCustomerMiddleware
{
    public function handle(): bool
    {
        $userId = (int) ($_SESSION['auth_user_id'] ?? 0);
        if ($userId <= 0) {
            http_response_code(403);
            redirect('/login');
        }

        $user = (new User())->find($userId);
        if ($user === null || empty($user['email_verified_at']) || ($user['status'] ?? '') !== 'active') {
            Flash::set('warning', current_lang() === 'en'
                ? 'Your email must be verified before accessing this area.'
                : 'Email Anda harus diverifikasi sebelum mengakses halaman ini.');
            redirect('/verify-email');
        }

        return true;
    }
}
