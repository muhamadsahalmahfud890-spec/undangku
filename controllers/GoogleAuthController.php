<?php

declare(strict_types=1);

namespace Controllers;

use Core\Flash;
use Core\Translator;
use Core\View;
use Models\User;
use Services\AuditService;
use Services\GoogleOAuthService;

/**
 * Controller Google Sign-In OAuth 2.0 (dan Mode Simulasi eksplisit jika kredensial belum tersedia).
 */
final class GoogleAuthController
{
    private GoogleOAuthService $google;
    private User $userModel;
    private AuditService $audit;

    public function __construct()
    {
        $this->google = new GoogleOAuthService();
        $this->userModel = new User();
        $this->audit = new AuditService();
    }

    public function redirect(): void
    {
        if ($this->google->isConfigured()) {
            $authUrl = $this->google->createAuthorizationUrl();
            header('Location: ' . $authUrl);
            exit;
        }

        if ($this->google->canSimulate()) {
            redirect('/auth/google/simulate');
        }

        Flash::set('error', current_lang() === 'en'
            ? 'Google Sign-In is not configured on this server.'
            : 'Google Sign-In belum dikonfigurasi pada server ini.');
        redirect('/login');
    }

    public function callback(): void
    {
        if (!$this->google->isConfigured()) {
            Flash::set('error', 'Google OAuth belum dikonfigurasi.');
            redirect('/login');
        }

        $code = trim((string) ($_GET['code'] ?? ''));
        $state = trim((string) ($_GET['state'] ?? ''));
        if ($code === '' || $state === '') {
            Flash::set('error', current_lang() === 'en'
                ? 'Google authentication cancelled or invalid response.'
                : 'Autentikasi Google dibatalkan atau respons tidak valid.');
            redirect('/login');
        }

        try {
            $profile = $this->google->fetchUserFromCallback($code, $state);
        } catch (\Throwable $e) {
            Flash::set('error', current_lang() === 'en'
                ? 'Failed to verify Google Sign-In.'
                : 'Gagal memverifikasi Google Sign-In.');
            redirect('/login');
        }

        $this->authenticateWithGoogleProfile($profile, false);
    }

    public function showSimulation(): void
    {
        if (!$this->google->canSimulate()) {
            http_response_code(403);
            Flash::set('error', 'Mode simulasi Google Sign-In tidak tersedia.');
            redirect('/login');
        }

        View::render('auth/google-simulate', [
            'pageTitle' => 'Simulasi Google Sign-In — ' . config('app.name', 'UndangKu'),
        ]);
    }

    public function handleSimulation(): void
    {
        if (!$this->google->canSimulate()) {
            http_response_code(403);
            redirect('/login');
        }

        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $name = trim((string) ($_POST['full_name'] ?? ''));

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || $name === '') {
            Flash::set('error', 'Masukkan nama dan email valid untuk simulasi Google Sign-In.');
            redirect('/auth/google/simulate');
        }

        $profile = [
            'google_id' => 'sim_' . substr(hash('sha256', $email), 0, 24),
            'email' => $email,
            'name' => $name,
            'avatar_url' => null,
            'email_verified' => true,
        ];

        $this->authenticateWithGoogleProfile($profile, true);
    }

    /**
     * @param array{google_id: string, email: string, name: string, avatar_url: ?string, email_verified: bool} $profile
     */
    private function authenticateWithGoogleProfile(array $profile, bool $isSimulated): never
    {
        if (!$profile['email_verified']) {
            Flash::set('error', current_lang() === 'en'
                ? 'Google account email is not verified.'
                : 'Email pada akun Google belum terverifikasi.');
            redirect('/login');
        }

        $user = $this->userModel->findByGoogleId($profile['google_id']);
        if ($user === null) {
            $user = $this->userModel->findByEmail($profile['email']);
        }

        if ($user !== null) {
            if (($user['status'] ?? '') === 'suspended') {
                Flash::set('error', current_lang() === 'en'
                    ? 'Your account is suspended.'
                    : 'Akun Anda sedang dinonaktifkan.');
                redirect('/login');
            }

            $userId = (int) $user['id'];
            $provider = !empty($user['password_hash']) ? 'both' : 'google';
            $updateData = [
                'google_id' => $profile['google_id'],
                'auth_provider' => $provider,
                'last_login_at' => date('Y-m-d H:i:s'),
                'status' => 'active',
            ];
            if (empty($user['email_verified_at'])) {
                $updateData['email_verified_at'] = date('Y-m-d H:i:s');
            }
            if ($profile['avatar_url'] !== null) {
                $updateData['avatar_url'] = $profile['avatar_url'];
            }
            $this->userModel->update($userId, $updateData);
            $user = $this->userModel->find($userId) ?? $user;
        } else {
            $bytes = random_bytes(16);
            $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
            $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
            $uuid = vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));

            $userId = $this->userModel->create([
                'uuid' => $uuid,
                'full_name' => $profile['name'],
                'email' => $profile['email'],
                'google_id' => $profile['google_id'],
                'auth_provider' => 'google',
                'avatar_url' => $profile['avatar_url'],
                'preferred_lang' => current_lang(),
                'two_factor_enabled' => 1,
                'email_verified_at' => date('Y-m-d H:i:s'),
                'status' => 'active',
                'last_login_at' => date('Y-m-d H:i:s'),
            ]);
            $user = $this->userModel->find($userId);
        }

        if ($user === null) {
            redirect('/login');
        }

        session_regenerate_id(true);
        $_SESSION['auth_user_id'] = (int) $user['id'];
        $_SESSION['auth_user_name'] = (string) $user['full_name'];
        $_SESSION['auth_user_email'] = (string) $user['email'];
        $_SESSION['auth_user_last_activity'] = time();

        if (!empty($user['preferred_lang'])) {
            Translator::setLang((string) $user['preferred_lang']);
        }

        $this->audit->log(
            'user',
            (int) $user['id'],
            $isSimulated ? 'user_google_login_simulated' : 'user_google_login',
            'users',
            (int) $user['id']
        );

        if ($isSimulated) {
            Flash::set('warning', 'Login berhasil melalui MODE SIMULASI Google Sign-In (khusus pengembangan lokal).');
        }

        redirect('/dashboard');
    }
}
