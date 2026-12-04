<?php

declare(strict_types=1);

namespace Services;

use Core\Database;
use Models\OtpToken;

/**
 * Layanan OTP dua faktor berbasis email dengan masa berlaku dan batas pengiriman ulang.
 */
final class OtpService
{
    public const EXPIRY_MINUTES = 5;
    public const MAX_VERIFY_ATTEMPTS = 5;
    public const RESEND_COOLDOWN_SECONDS = 60;
    public const MAX_RESENDS_PER_HOUR = 5;

    private OtpToken $otpModel;
    private MailService $mail;

    public function __construct()
    {
        $this->otpModel = new OtpToken();
        $this->mail = new MailService();
    }

    /**
     * @return array{ok: bool, message: string, mode?: string, wait_seconds?: int}
     */
    public function issueLoginOtp(
        string $actorType,
        ?int $userId,
        ?int $adminId,
        string $email,
        string $ip,
        bool $isResend = false
    ): array {
        $normEmail = strtolower(trim($email));

        // Cek batas pengiriman ulang per jam
        $hourlyRow = Database::query(
            'SELECT COUNT(*) AS total, MAX(last_sent_at) AS latest_sent
             FROM otp_tokens
             WHERE actor_type = :actor_type
               AND identifier = :identifier
               AND purpose = :purpose
               AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)',
            [
                'actor_type' => $actorType,
                'identifier' => $normEmail,
                'purpose' => 'login',
            ]
        )->fetch();

        $hourlyCount = (int) ($hourlyRow['total'] ?? 0);
        if ($hourlyCount >= self::MAX_RESENDS_PER_HOUR) {
            return [
                'ok' => false,
                'message' => current_lang() === 'en'
                    ? 'Hourly OTP request limit reached. Please try again later.'
                    : 'Batas permintaan OTP per jam telah tercapai. Silakan coba lagi nanti.',
            ];
        }

        if ($isResend && !empty($hourlyRow['latest_sent'])) {
            $elapsed = time() - strtotime((string) $hourlyRow['latest_sent']);
            if ($elapsed < self::RESEND_COOLDOWN_SECONDS) {
                $wait = self::RESEND_COOLDOWN_SECONDS - $elapsed;
                return [
                    'ok' => false,
                    'wait_seconds' => $wait,
                    'message' => current_lang() === 'en'
                        ? "Please wait {$wait} seconds before requesting a new OTP."
                        : "Harap tunggu {$wait} detik sebelum mengirim ulang OTP.",
                ];
            }
        }

        // Nonaktifkan OTP login sebelumnya yang masih terbuka
        Database::query(
            'UPDATE otp_tokens
             SET used_at = NOW()
             WHERE actor_type = :actor_type
               AND identifier = :identifier
               AND purpose = :purpose
               AND used_at IS NULL',
            [
                'actor_type' => $actorType,
                'identifier' => $normEmail,
                'purpose' => 'login',
            ]
        );

        $code = (string) random_int(100000, 999999);
        $expiresAt = date('Y-m-d H:i:s', time() + (self::EXPIRY_MINUTES * 60));

        $this->otpModel->create([
            'actor_type' => $actorType,
            'user_id' => $userId,
            'admin_id' => $adminId,
            'identifier' => $normEmail,
            'purpose' => 'login',
            'otp_hash' => password_hash($code, PASSWORD_DEFAULT),
            'attempts' => 0,
            'max_attempts' => self::MAX_VERIFY_ATTEMPTS,
            'resend_count' => $isResend ? $hourlyCount : 0,
            'last_sent_at' => date('Y-m-d H:i:s'),
            'expires_at' => $expiresAt,
            'ip_address' => $ip,
        ]);

        $appName = (string) config('app.name', 'UndangKu');
        $roleLabel = $actorType === 'admin' ? 'Admin' : 'Pelanggan';
        $subject = "[{$appName}] Kode OTP Verifikasi Login ({$roleLabel})";
        $body = "<p>Kode OTP verifikasi dua faktor Anda adalah: <strong style=\"font-size:20px;letter-spacing:4px;\">{$code}</strong></p>"
            . '<p>Kode berlaku selama ' . self::EXPIRY_MINUTES . ' menit. Jangan bagikan kode ini kepada siapa pun.</p>';

        $mailRes = $this->mail->send($normEmail, $subject, $body);
        if (!$mailRes['sent']) {
            return [
                'ok' => false,
                'message' => current_lang() === 'en'
                    ? 'Failed to send OTP email. Check SMTP configuration.'
                    : 'Gagal mengirim email OTP. Periksa konfigurasi SMTP.',
            ];
        }

        return [
            'ok' => true,
            'mode' => $mailRes['mode'],
            'message' => current_lang() === 'en'
                ? 'A 6-digit OTP code has been sent to your email.'
                : 'Kode OTP 6 digit telah dikirim ke email Anda.',
        ];
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function verifyLoginOtp(string $actorType, string $email, string $submittedCode): array
    {
        $normEmail = strtolower(trim($email));
        $cleanCode = trim($submittedCode);

        $token = $this->otpModel->findLatestActive($normEmail, 'login', $actorType);
        if ($token === null) {
            return [
                'ok' => false,
                'message' => current_lang() === 'en'
                    ? 'OTP code is invalid, expired, or exceeded attempt limits.'
                    : 'Kode OTP tidak valid, telah kedaluwarsa, atau melebihi batas percobaan.',
            ];
        }

        if (preg_match('/^\d{6}$/', $cleanCode) !== 1 || !password_verify($cleanCode, (string) $token['otp_hash'])) {
            $nextAttempts = ((int) $token['attempts']) + 1;
            $this->otpModel->update((int) $token['id'], ['attempts' => $nextAttempts]);
            $remaining = max(0, ((int) $token['max_attempts']) - $nextAttempts);

            return [
                'ok' => false,
                'message' => current_lang() === 'en'
                    ? "Incorrect OTP code. Remaining attempts: {$remaining}."
                    : "Kode OTP salah. Sisa percobaan: {$remaining}.",
            ];
        }

        $this->otpModel->update((int) $token['id'], ['used_at' => date('Y-m-d H:i:s')]);
        return [
            'ok' => true,
            'message' => 'OK',
        ];
    }
}
