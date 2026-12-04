<?php

declare(strict_types=1);

namespace Controllers;

use Core\Database;
use Core\Flash;
use Core\Translator;
use Core\View;
use Models\User;
use Models\UserVerification;
use Services\AuditService;
use Services\GoogleOAuthService;
use Services\MailService;
use Services\OtpService;
use Services\RateLimiter;

/**
 * Controller autentikasi pelanggan:
 * Registrasi, Verifikasi Email, Login + 2FA OTP, Lupa/Reset Password, dan Logout.
 */
final class AuthController
{
    private User $userModel;
    private UserVerification $verificationModel;
    private RateLimiter $rateLimiter;
    private MailService $mailService;
    private OtpService $otpService;
    private AuditService $auditService;

    public function __construct()
    {
        $this->userModel = new User();
        $this->verificationModel = new UserVerification();
        $this->rateLimiter = new RateLimiter();
        $this->mailService = new MailService();
        $this->otpService = new OtpService();
        $this->auditService = new AuditService();
    }

    public function showRegister(): void
    {
        $google = new GoogleOAuthService();
        View::render('auth/register', [
            'pageTitle' => (current_lang() === 'en' ? 'Register' : 'Daftar Akun') . ' — ' . config('app.name', 'UndangKu'),
            'googleAvailable' => $google->isConfigured() || $google->canSimulate(),
            'googleSimulated' => $google->canSimulate(),
        ]);
    }

    public function register(): void
    {
        $ip = client_ip();
        $limit = $this->rateLimiter->check('customer_register', $ip);
        if (!$limit['allowed']) {
            Flash::set('error', $this->rateLimitMessage($limit['retry_after']));
            redirect('/register');
        }

        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirmation'] ?? '');

        Flash::setOld($_POST);

        if ($fullName === '' || mb_strlen($fullName) < 2) {
            Flash::set('error', current_lang() === 'en' ? 'Full name is required (min 2 characters).' : 'Nama lengkap wajib diisi (minimal 2 karakter).');
            redirect('/register');
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            Flash::set('error', current_lang() === 'en' ? 'Please enter a valid email address.' : 'Masukkan alamat email yang valid.');
            redirect('/register');
        }

        if (!$this->isStrongPassword($password)) {
            Flash::set('error', current_lang() === 'en'
                ? 'Password must be at least 8 characters and contain letters and numbers.'
                : 'Password minimal 8 karakter serta mengandung huruf dan angka.');
            redirect('/register');
        }

        if (!hash_equals($password, $confirm)) {
            Flash::set('error', current_lang() === 'en' ? 'Password confirmation does not match.' : 'Konfirmasi password tidak cocok.');
            redirect('/register');
        }

        if ($this->userModel->findByEmail($email) !== null) {
            $this->rateLimiter->hit('customer_register', $ip);
            Flash::set('error', current_lang() === 'en' ? 'Email is already registered.' : 'Email sudah terdaftar.');
            redirect('/register');
        }

        $this->rateLimiter->hit('customer_register', $ip);

        Database::beginTransaction();
        try {
            $userId = $this->userModel->create([
                'uuid' => $this->generateUuidV4(),
                'full_name' => $fullName,
                'email' => $email,
                'phone' => $phone !== '' ? $phone : null,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'auth_provider' => 'local',
                'preferred_lang' => current_lang(),
                'two_factor_enabled' => 1,
                'status' => 'pending',
            ]);

            $rawToken = $this->issueEmailVerificationToken($userId);
            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }

        $this->sendVerificationEmail($email, $fullName, $rawToken);
        $this->auditService->log('user', $userId, 'user_registered', 'users', $userId, null, ['email' => $email]);

        Flash::clearOld();
        $_SESSION['pending_verification_email'] = $email;
        Flash::set('success', current_lang() === 'en'
            ? 'Registration successful. Please check your email to verify your account.'
            : 'Registrasi berhasil. Silakan periksa email Anda untuk verifikasi akun.');

        redirect('/verify-email');
    }

    public function showVerifyEmail(): void
    {
        $token = trim((string) ($_GET['token'] ?? ''));

        if ($token !== '') {
            $tokenHash = hash('sha256', $token);
            $record = $this->verificationModel->findValidToken($tokenHash);

            if ($record === null || ($record['verification_type'] ?? '') !== 'email') {
                Flash::set('error', current_lang() === 'en'
                    ? 'Verification link is invalid or has expired.'
                    : 'Tautan verifikasi tidak valid atau telah kedaluwarsa.');
                redirect('/verify-email');
            }

            $userId = (int) $record['user_id'];
            Database::beginTransaction();
            try {
                $this->verificationModel->update((int) $record['id'], [
                    'verified_at' => date('Y-m-d H:i:s'),
                ]);
                $this->userModel->update($userId, [
                    'email_verified_at' => date('Y-m-d H:i:s'),
                    'status' => 'active',
                ]);
                Database::commit();
            } catch (\Throwable $e) {
                Database::rollBack();
                throw $e;
            }

            unset($_SESSION['pending_verification_email']);
            $this->auditService->log('user', $userId, 'email_verified', 'users', $userId);

            Flash::set('success', current_lang() === 'en'
                ? 'Email verified successfully. You can now log in.'
                : 'Email berhasil diverifikasi. Silakan login.');
            redirect('/login');
        }

        View::render('auth/verify-email', [
            'pageTitle' => (current_lang() === 'en' ? 'Email Verification' : 'Verifikasi Email') . ' — ' . config('app.name', 'UndangKu'),
            'pendingEmail' => (string) ($_SESSION['pending_verification_email'] ?? ''),
        ]);
    }

    public function resendVerification(): void
    {
        $ip = client_ip();
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));

        $limit = $this->rateLimiter->check('verify_resend', $ip, $email);
        if (!$limit['allowed']) {
            Flash::set('error', $this->rateLimitMessage($limit['retry_after']));
            redirect('/verify-email');
        }

        $this->rateLimiter->hit('verify_resend', $ip, $email);

        $user = filter_var($email, FILTER_VALIDATE_EMAIL) !== false ? $this->userModel->findByEmail($email) : null;
        if ($user !== null && empty($user['email_verified_at']) && ($user['status'] ?? '') === 'pending') {
            $rawToken = $this->issueEmailVerificationToken((int) $user['id']);
            $this->sendVerificationEmail($email, (string) $user['full_name'], $rawToken);
            $_SESSION['pending_verification_email'] = $email;
        }

        Flash::set('success', current_lang() === 'en'
            ? 'If the account is pending verification, a new verification link has been sent.'
            : 'Jika akun menunggu verifikasi, tautan verifikasi baru telah dikirim ke email Anda.');
        redirect('/verify-email');
    }

    public function showLogin(): void
    {
        $google = new GoogleOAuthService();
        View::render('auth/login', [
            'pageTitle' => (current_lang() === 'en' ? 'Customer Login' : 'Login Pelanggan') . ' — ' . config('app.name', 'UndangKu'),
            'googleAvailable' => $google->isConfigured() || $google->canSimulate(),
            'googleSimulated' => $google->canSimulate(),
        ]);
    }

    public function login(): void
    {
        $ip = client_ip();
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        Flash::setOld(['email' => $email]);

        $limit = $this->rateLimiter->check('customer_login', $ip, $email);
        if (!$limit['allowed']) {
            Flash::set('error', $this->rateLimitMessage($limit['retry_after']));
            redirect('/login');
        }

        $user = $email !== '' ? $this->userModel->findByEmail($email) : null;
        if ($user === null || empty($user['password_hash']) || !password_verify($password, (string) $user['password_hash'])) {
            $lockSec = $this->rateLimiter->hit('customer_login', $ip, $email);
            $msg = current_lang() === 'en' ? 'Invalid email or password.' : 'Email atau password salah.';
            if ($lockSec > 0) {
                $msg .= ' ' . $this->rateLimitMessage($lockSec);
            }
            Flash::set('error', $msg);
            redirect('/login');
        }

        if (($user['status'] ?? '') === 'suspended') {
            Flash::set('error', current_lang() === 'en'
                ? 'Your account has been suspended. Contact support.'
                : 'Akun Anda sedang dinonaktifkan. Hubungi layanan pelanggan.');
            redirect('/login');
        }

        if (empty($user['email_verified_at']) || ($user['status'] ?? '') === 'pending') {
            $_SESSION['pending_verification_email'] = $email;
            Flash::set('warning', current_lang() === 'en'
                ? 'Please verify your email before logging in.'
                : 'Silakan verifikasi email Anda terlebih dahulu sebelum login.');
            redirect('/verify-email');
        }

        $this->rateLimiter->clear('customer_login', $ip, $email);
        Flash::clearOld();

        if ((int) ($user['two_factor_enabled'] ?? 1) === 1) {
            session_regenerate_id(true);
            $_SESSION['pending_user_otp'] = [
                'user_id' => (int) $user['id'],
                'email' => $email,
                'issued_at' => time(),
            ];

            $otpRes = $this->otpService->issueLoginOtp('user', (int) $user['id'], null, $email, $ip);
            if (!$otpRes['ok']) {
                unset($_SESSION['pending_user_otp']);
                Flash::set('error', $otpRes['message']);
                redirect('/login');
            }

            Flash::set('info', $otpRes['message']);
            redirect('/login/otp');
        }

        $this->completeCustomerLogin($user);
    }

    public function showOtpForm(): void
    {
        $pending = $_SESSION['pending_user_otp'] ?? null;
        if (!is_array($pending) || empty($pending['user_id'])) {
            redirect('/login');
        }

        View::render('auth/otp', [
            'pageTitle' => (current_lang() === 'en' ? '2FA Verification' : 'Verifikasi OTP') . ' — ' . config('app.name', 'UndangKu'),
            'email' => (string) ($pending['email'] ?? ''),
            'verifyAction' => url('/login/otp'),
            'resendAction' => url('/login/otp/resend'),
            'backUrl' => url('/login'),
            'isAdmin' => false,
        ]);
    }

    public function verifyOtp(): void
    {
        $pending = $_SESSION['pending_user_otp'] ?? null;
        if (!is_array($pending) || empty($pending['user_id'])) {
            redirect('/login');
        }

        $ip = client_ip();
        $email = (string) ($pending['email'] ?? '');
        $code = (string) ($_POST['otp'] ?? '');

        $limit = $this->rateLimiter->check('customer_otp', $ip, $email);
        if (!$limit['allowed']) {
            Flash::set('error', $this->rateLimitMessage($limit['retry_after']));
            redirect('/login/otp');
        }

        $res = $this->otpService->verifyLoginOtp('user', $email, $code);
        if (!$res['ok']) {
            $this->rateLimiter->hit('customer_otp', $ip, $email);
            Flash::set('error', $res['message']);
            redirect('/login/otp');
        }

        $user = $this->userModel->find((int) $pending['user_id']);
        unset($_SESSION['pending_user_otp']);

        if ($user === null || ($user['status'] ?? '') !== 'active') {
            Flash::set('error', current_lang() === 'en' ? 'Account unavailable.' : 'Akun tidak tersedia.');
            redirect('/login');
        }

        $this->rateLimiter->clear('customer_otp', $ip, $email);
        $this->completeCustomerLogin($user);
    }

    public function resendOtp(): void
    {
        $pending = $_SESSION['pending_user_otp'] ?? null;
        if (!is_array($pending) || empty($pending['user_id'])) {
            redirect('/login');
        }

        $res = $this->otpService->issueLoginOtp(
            'user',
            (int) $pending['user_id'],
            null,
            (string) $pending['email'],
            client_ip(),
            true
        );

        Flash::set($res['ok'] ? 'info' : 'error', $res['message']);
        redirect('/login/otp');
    }

    public function showForgotPassword(): void
    {
        View::render('auth/forgot-password', [
            'pageTitle' => (current_lang() === 'en' ? 'Forgot Password' : 'Lupa Password') . ' — ' . config('app.name', 'UndangKu'),
        ]);
    }

    public function sendResetLink(): void
    {
        $ip = client_ip();
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));

        $limit = $this->rateLimiter->check('forgot_password', $ip, $email);
        if (!$limit['allowed']) {
            Flash::set('error', $this->rateLimitMessage($limit['retry_after']));
            redirect('/forgot-password');
        }

        $this->rateLimiter->hit('forgot_password', $ip, $email);

        $user = filter_var($email, FILTER_VALIDATE_EMAIL) !== false ? $this->userModel->findByEmail($email) : null;
        if ($user !== null && ($user['status'] ?? '') !== 'suspended') {
            $rawToken = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $rawToken);

            // Tandai token recovery lama sebagai kadaluwarsa
            Database::query(
                'UPDATE user_verifications
                 SET verified_at = NOW()
                 WHERE user_id = :user_id AND verification_type = :type AND verified_at IS NULL',
                ['user_id' => (int) $user['id'], 'type' => 'account_recovery']
            );

            $this->verificationModel->create([
                'user_id' => (int) $user['id'],
                'verification_type' => 'account_recovery',
                'token_hash' => $tokenHash,
                'expires_at' => date('Y-m-d H:i:s', time() + 3600),
            ]);

            $resetUrl = rtrim((string) config('app.url', ''), '/') . '/reset-password?token=' . urlencode($rawToken);
            if ($resetUrl === '/reset-password?token=' . urlencode($rawToken)) {
                $resetUrl = url('/reset-password?token=' . urlencode($rawToken));
            }

            $appName = (string) config('app.name', 'UndangKu');
            $subject = "[{$appName}] Reset Password Akun";
            $html = '<p>Halo ' . e((string) $user['full_name']) . ',</p>'
                . '<p>Klik tautan berikut untuk mengatur ulang password Anda (berlaku 1 jam):</p>'
                . '<p><a href="' . e($resetUrl) . '">' . e($resetUrl) . '</a></p>';

            $this->mailService->send($email, $subject, $html);
            $this->auditService->log('user', (int) $user['id'], 'password_reset_requested', 'users', (int) $user['id']);
        }

        Flash::set('success', current_lang() === 'en'
            ? 'If the email is registered, a password reset link has been sent.'
            : 'Jika email terdaftar, tautan reset password telah dikirim.');
        redirect('/forgot-password');
    }

    public function showResetPassword(): void
    {
        $token = trim((string) ($_GET['token'] ?? ''));
        $record = $token !== '' ? $this->verificationModel->findValidToken(hash('sha256', $token)) : null;

        if ($record === null || ($record['verification_type'] ?? '') !== 'account_recovery') {
            Flash::set('error', current_lang() === 'en'
                ? 'Password reset token is invalid or has expired.'
                : 'Token reset password tidak valid atau telah kedaluwarsa.');
            redirect('/forgot-password');
        }

        View::render('auth/reset-password', [
            'pageTitle' => (current_lang() === 'en' ? 'Reset Password' : 'Reset Password') . ' — ' . config('app.name', 'UndangKu'),
            'token' => $token,
        ]);
    }

    public function resetPassword(): void
    {
        $token = trim((string) ($_POST['token'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirmation'] ?? '');

        $record = $token !== '' ? $this->verificationModel->findValidToken(hash('sha256', $token)) : null;
        if ($record === null || ($record['verification_type'] ?? '') !== 'account_recovery') {
            Flash::set('error', current_lang() === 'en'
                ? 'Password reset token is invalid or has expired.'
                : 'Token reset password tidak valid atau telah kedaluwarsa.');
            redirect('/forgot-password');
        }

        if (!$this->isStrongPassword($password)) {
            Flash::set('error', current_lang() === 'en'
                ? 'Password must be at least 8 characters and contain letters and numbers.'
                : 'Password minimal 8 karakter serta mengandung huruf dan angka.');
            redirect('/reset-password?token=' . urlencode($token));
        }

        if (!hash_equals($password, $confirm)) {
            Flash::set('error', current_lang() === 'en' ? 'Password confirmation does not match.' : 'Konfirmasi password tidak cocok.');
            redirect('/reset-password?token=' . urlencode($token));
        }

        $userId = (int) $record['user_id'];
        Database::beginTransaction();
        try {
            $this->userModel->update($userId, [
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            ]);
            $this->verificationModel->update((int) $record['id'], [
                'verified_at' => date('Y-m-d H:i:s'),
            ]);
            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }

        $this->auditService->log('user', $userId, 'password_reset_completed', 'users', $userId);
        Flash::set('success', current_lang() === 'en'
            ? 'Password reset successful. Please log in with your new password.'
            : 'Password berhasil diperbarui. Silakan login dengan password baru Anda.');
        redirect('/login');
    }

    public function logout(): void
    {
        $userId = isset($_SESSION['auth_user_id']) ? (int) $_SESSION['auth_user_id'] : null;
        if ($userId !== null) {
            $this->auditService->log('user', $userId, 'user_logout', 'users', $userId);
        }

        unset(
            $_SESSION['auth_user_id'],
            $_SESSION['auth_user_name'],
            $_SESSION['auth_user_email'],
            $_SESSION['auth_user_last_activity'],
            $_SESSION['pending_user_otp']
        );
        session_regenerate_id(true);

        Flash::set('info', current_lang() === 'en' ? 'You have logged out.' : 'Anda telah keluar.');
        redirect('/login');
    }

    /**
     * @param array<string, mixed> $user
     */
    private function completeCustomerLogin(array $user): never
    {
        session_regenerate_id(true);
        $userId = (int) $user['id'];

        $this->userModel->update($userId, [
            'last_login_at' => date('Y-m-d H:i:s'),
        ]);

        $_SESSION['auth_user_id'] = $userId;
        $_SESSION['auth_user_name'] = (string) $user['full_name'];
        $_SESSION['auth_user_email'] = (string) $user['email'];
        $_SESSION['auth_user_last_activity'] = time();

        if (!empty($user['preferred_lang'])) {
            Translator::setLang((string) $user['preferred_lang']);
        }

        $this->auditService->log('user', $userId, 'user_login', 'users', $userId);
        redirect('/dashboard');
    }

    private function issueEmailVerificationToken(int $userId): string
    {
        Database::query(
            'UPDATE user_verifications
             SET verified_at = NOW()
             WHERE user_id = :user_id AND verification_type = :type AND verified_at IS NULL',
            ['user_id' => $userId, 'type' => 'email']
        );

        $rawToken = bin2hex(random_bytes(32));
        $this->verificationModel->create([
            'user_id' => $userId,
            'verification_type' => 'email',
            'token_hash' => hash('sha256', $rawToken),
            'expires_at' => date('Y-m-d H:i:s', time() + 86400),
        ]);

        return $rawToken;
    }

    private function sendVerificationEmail(string $email, string $name, string $rawToken): void
    {
        $verifyUrl = rtrim((string) config('app.url', ''), '/') . '/verify-email?token=' . urlencode($rawToken);
        if ($verifyUrl === '/verify-email?token=' . urlencode($rawToken)) {
            $verifyUrl = url('/verify-email?token=' . urlencode($rawToken));
        }

        $appName = (string) config('app.name', 'UndangKu');
        $subject = "[{$appName}] Verifikasi Email Akun Anda";
        $html = '<p>Halo ' . e($name) . ',</p>'
            . '<p>Terima kasih telah mendaftar. Klik tautan berikut untuk memverifikasi email Anda (berlaku 24 jam):</p>'
            . '<p><a href="' . e($verifyUrl) . '">' . e($verifyUrl) . '</a></p>';

        $this->mailService->send($email, $subject, $html);
    }

    private function isStrongPassword(string $password): bool
    {
        return strlen($password) >= 8
            && preg_match('/[A-Za-z]/', $password) === 1
            && preg_match('/[0-9]/', $password) === 1;
    }

    private function generateUuidV4(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }

    private function rateLimitMessage(int $retryAfter): string
    {
        return current_lang() === 'en'
            ? "Too many attempts. Please wait {$retryAfter} seconds."
            : "Terlalu banyak percobaan. Silakan tunggu {$retryAfter} detik.";
    }
}
