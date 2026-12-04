<?php

declare(strict_types=1);

namespace Services;

/**
 * Adapter Google reCAPTCHA untuk proteksi spam form publik (buku tamu).
 * Jika kunci reCAPTCHA belum dikonfigurasi di .env, menggunakan Mode Simulasi eksplisit (non-produksi).
 */
final class RecaptchaService
{
    public function isConfigured(): bool
    {
        $cfg = (array) config('services.recaptcha', []);
        return trim((string) ($cfg['site_key'] ?? '')) !== ''
            && trim((string) ($cfg['secret_key'] ?? '')) !== '';
    }

    public function siteKey(): string
    {
        return trim((string) config('services.recaptcha.site_key', ''));
    }

    public function verify(array $postData, string $ip): bool
    {
        if (!$this->isConfigured()) {
            if ((string) config('app.env', 'production') === 'production') {
                return false;
            }
            return ($postData['recaptcha_sim_check'] ?? '') === '1';
        }

        $response = trim((string) ($postData['g-recaptcha-response'] ?? ''));
        if ($response === '') {
            return false;
        }

        $ch = curl_init('https://www.google.com/recaptcha/api/siteverify');
        if ($ch === false) {
            return false;
        }

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'secret' => (string) config('services.recaptcha.secret_key', ''),
                'response' => $response,
                'remoteip' => $ip,
            ]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $raw = curl_exec($ch);
        curl_close($ch);

        if (!is_string($raw)) {
            return false;
        }

        $decoded = json_decode($raw, true);
        return is_array($decoded) && !empty($decoded['success']);
    }
}
