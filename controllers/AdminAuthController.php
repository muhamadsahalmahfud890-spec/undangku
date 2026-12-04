<?php

declare(strict_types=1);

namespace Controllers;

use Core\Flash;
use Core\View;
use Models\Admin;
use Services\AuditService;
use Services\OtpService;
use Services\RateLimiter;

/**
 * Controller autentikasi admin (Login, OTP dua faktor, dan Logout).
 * Terpisah sepenuhnya dari sesi pelanggan.
 */
final class AdminAuthController
{
    private Admin $adminModel;
    private RateLimiter $rateLimiter;
    private OtpService $otpService;
    private AuditService $audit;

    public function __construct()
    {
        $this->adminModel = new Admin();
        $this->rateLimiter = new RateLimiter();
        $this->otpService = new OtpService();
        $this->audit = new AuditService();
    }

    public function showLogin(): void
    {
        View::render('admin/login', [
            'pageTitle' => (current_lang() === 'en' ? 'Admin Login' : 'Login Admin') . ' — ' . config('app.name', 'UndangKu'),
        ]);
    }

    public function login(): void
    {
        $ip = client_ip();
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        Flash::setOld(['email' => $email]);

        $limit = $this->rateLimiter->check('admin_login', $ip, $email);
        if (!$limit['allowed']) {
            $sec = $limit['retry_after'];
            Flash::set('error', "Terlalu banyak percobaan login admin. Tunggu {$sec} detik.");
            redirect('/admin/login');
        }

        $admin = $email !== '' ? $this->adminModel->findByEmail($email) : null;
        if ($admin === null || !password_verify($password, (string) ($admin['password_hash'] ?? ''))) {
            $lockSec = $this->rateLimiter->hit('admin_login', $ip, $email);
            $msg = current_lang() === 'en' ? 'Invalid admin credentials.' : 'Email atau password admin salah.';
            if ($lockSec > 0) {
                $msg .= " (Terkunci {$lockSec} detik)";
            }
            Flash::set('error', $msg);
            redirect('/admin/login');
        }

        if ((int) ($admin['is_active'] ?? 0) !== 1) {
            Flash::set('error', current_lang() === 'en'
                ? 'This administrator account is deactivated.'
                : 'Akun admin ini sedang dinonaktifkan.');
            redirect('/admin/login');
        }

        $this->rateLimiter->clear('admin_login', $ip, $email);
        Flash::clearOld();

        session_regenerate_id(true);
        $_SESSION['pending_admin_otp'] = [
            'admin_id' => (int) $admin['id'],
            'email' => $email,
            'issued_at' => time(),
        ];

        $otpRes = $this->otpService->issueLoginOtp('admin', null, (int) $admin['id'], $email, $ip);
        if (!$otpRes['ok']) {
            unset($_SESSION['pending_admin_otp']);
            Flash::set('error', $otpRes['message']);
            redirect('/admin/login');
        }

        Flash::set('info', $otpRes['message']);
        redirect('/admin/otp');
    }

    public function showOtpForm(): void
    {
        $pending = $_SESSION['pending_admin_otp'] ?? null;
        if (!is_array($pending) || empty($pending['admin_id'])) {
            redirect('/admin/login');
        }

        View::render('auth/otp', [
            'pageTitle' => (current_lang() === 'en' ? 'Admin 2FA Verification' : 'Verifikasi OTP Admin') . ' — ' . config('app.name', 'UndangKu'),
            'email' => (string) ($pending['email'] ?? ''),
            'verifyAction' => url('/admin/otp'),
            'resendAction' => url('/admin/otp/resend'),
            'backUrl' => url('/admin/login'),
            'isAdmin' => true,
        ]);
    }

    public function verifyOtp(): void
    {
        $pending = $_SESSION['pending_admin_otp'] ?? null;
        if (!is_array($pending) || empty($pending['admin_id'])) {
            redirect('/admin/login');
        }

        $ip = client_ip();
        $email = (string) ($pending['email'] ?? '');
        $code = (string) ($_POST['otp'] ?? '');

        $limit = $this->rateLimiter->check('admin_otp', $ip, $email);
        if (!$limit['allowed']) {
            $sec = $limit['retry_after'];
            Flash::set('error', "Terlalu banyak percobaan OTP admin. Tunggu {$sec} detik.");
            redirect('/admin/otp');
        }

        $res = $this->otpService->verifyLoginOtp('admin', $email, $code);
        if (!$res['ok']) {
            $this->rateLimiter->hit('admin_otp', $ip, $email);
            Flash::set('error', $res['message']);
            redirect('/admin/otp');
        }

        $admin = $this->adminModel->find((int) $pending['admin_id']);
        unset($_SESSION['pending_admin_otp']);

        if ($admin === null || (int) ($admin['is_active'] ?? 0) !== 1) {
            Flash::set('error', 'Akun admin tidak aktif.');
            redirect('/admin/login');
        }

        $this->rateLimiter->clear('admin_otp', $ip, $email);
        session_regenerate_id(true);

        $adminId = (int) $admin['id'];
        $this->adminModel->update($adminId, ['last_login_at' => date('Y-m-d H:i:s')]);

        $_SESSION['auth_admin_id'] = $adminId;
        $_SESSION['auth_admin_name'] = (string) $admin['name'];
        $_SESSION['auth_admin_email'] = (string) $admin['email'];
        $_SESSION['auth_admin_last_activity'] = time();

        $this->audit->log('admin', $adminId, 'admin_login', 'admins', $adminId);
        redirect('/admin/dashboard');
    }

    public function resendOtp(): void
    {
        $pending = $_SESSION['pending_admin_otp'] ?? null;
        if (!is_array($pending) || empty($pending['admin_id'])) {
            redirect('/admin/login');
        }

        $res = $this->otpService->issueLoginOtp(
            'admin',
            null,
            (int) $pending['admin_id'],
            (string) $pending['email'],
            client_ip(),
            true
        );

        Flash::set($res['ok'] ? 'info' : 'error', $res['message']);
        redirect('/admin/otp');
    }

    public function logout(): void
    {
        $adminId = isset($_SESSION['auth_admin_id']) ? (int) $_SESSION['auth_admin_id'] : null;
        if ($adminId !== null) {
            $this->audit->log('admin', $adminId, 'admin_logout', 'admins', $adminId);
        }

        unset(
            $_SESSION['auth_admin_id'],
            $_SESSION['auth_admin_name'],
            $_SESSION['auth_admin_email'],
            $_SESSION['auth_admin_last_activity'],
            $_SESSION['pending_admin_otp']
        );
        session_regenerate_id(true);

        Flash::set('info', current_lang() === 'en' ? 'Admin logged out.' : 'Anda telah keluar dari panel admin.');
        redirect('/admin/login');
    }
}
