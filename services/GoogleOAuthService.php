<?php

declare(strict_types=1);

namespace Services;

use Core\Logger;
use RuntimeException;

/**
 * Adapter Google Sign-In OAuth 2.0 berbasis server-side verification.
 * Jika kredensial belum diisi di .env, menyediakan mode simulasi eksplisit
 * (hanya untuk environment non-produksi).
 */
final class GoogleOAuthService
{
    public function isConfigured(): bool
    {
        $cfg = (array) config('services.google_oauth', []);
        return trim((string) ($cfg['client_id'] ?? '')) !== ''
            && trim((string) ($cfg['client_secret'] ?? '')) !== ''
            && trim((string) ($cfg['redirect_uri'] ?? '')) !== '';
    }

    public function canSimulate(): bool
    {
        return !$this->isConfigured() && (string) config('app.env', 'production') !== 'production';
    }

    public function createAuthorizationUrl(): string
    {
        $cfg = (array) config('services.google_oauth', []);
        $state = bin2hex(random_bytes(24));
        $_SESSION['google_oauth_state'] = $state;

        $params = [
            'client_id' => (string) $cfg['client_id'],
            'redirect_uri' => (string) $cfg['redirect_uri'],
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ];

        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
    }

    /**
     * @return array{google_id: string, email: string, name: string, avatar_url: ?string, email_verified: bool}
     */
    public function fetchUserFromCallback(string $code, string $state): array
    {
        $expectedState = (string) ($_SESSION['google_oauth_state'] ?? '');
        unset($_SESSION['google_oauth_state']);

        if ($expectedState === '' || !hash_equals($expectedState, $state)) {
            throw new RuntimeException('State OAuth tidak valid.');
        }

        $cfg = (array) config('services.google_oauth', []);
        $tokenPayload = $this->httpPostForm('https://oauth2.googleapis.com/token', [
            'code' => $code,
            'client_id' => (string) $cfg['client_id'],
            'client_secret' => (string) $cfg['client_secret'],
            'redirect_uri' => (string) $cfg['redirect_uri'],
            'grant_type' => 'authorization_code',
        ]);

        $accessToken = (string) ($tokenPayload['access_token'] ?? '');
        if ($accessToken === '') {
            throw new RuntimeException('Token akses Google tidak diperoleh.');
        }

        $userInfo = $this->httpGetJson('https://openidconnect.googleapis.com/v1/userinfo', $accessToken);
        $googleId = (string) ($userInfo['sub'] ?? '');
        $email = strtolower(trim((string) ($userInfo['email'] ?? '')));

        if ($googleId === '' || $email === '') {
            throw new RuntimeException('Profil Google tidak lengkap.');
        }

        return [
            'google_id' => $googleId,
            'email' => $email,
            'name' => trim((string) ($userInfo['name'] ?? $email)),
            'avatar_url' => isset($userInfo['picture']) ? (string) $userInfo['picture'] : null,
            'email_verified' => (bool) ($userInfo['email_verified'] ?? false),
        ];
    }

    /**
     * @param array<string, string> $data
     * @return array<string, mixed>
     */
    private function httpPostForm(string $url, array $data): array
    {
        $ch = curl_init($url);
        if ($ch === false) {
            throw new RuntimeException('Gagal menginisialisasi cURL.');
        }

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($data),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
        ]);

        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if (!is_string($raw) || $status >= 400) {
            Logger::error('Google OAuth token exchange failed', ['status' => $status, 'error' => $err]);
            throw new RuntimeException('Pertukaran kode Google OAuth gagal.');
        }

        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @return array<string, mixed>
     */
    private function httpGetJson(string $url, string $bearerToken): array
    {
        $ch = curl_init($url);
        if ($ch === false) {
            throw new RuntimeException('Gagal menginisialisasi cURL.');
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $bearerToken],
        ]);

        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if (!is_string($raw) || $status >= 400) {
            throw new RuntimeException('Gagal mengambil profil Google userinfo.');
        }

        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }
}
