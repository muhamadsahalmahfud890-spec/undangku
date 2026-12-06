<?php

declare(strict_types=1);

namespace Services;

use Core\App;
use Core\Database;
use Core\Logger;
use RuntimeException;

/**
 * Pengirim email menggunakan Gmail SMTP (native PHP socket TLS/SSL).
 * Jika kredensial SMTP belum diisi di .env, otomatis menggunakan Mode Simulasi
 * yang mencatat isi email ke logs/mail_simulation.log.
 */
final class MailService
{
    /** @var array<string, mixed> */
    private array $configOverride;

    /** @param array<string, mixed> $configOverride */
    public function __construct(array $configOverride = [])
    {
        $this->configOverride = $configOverride;
    }

    public function isSmtpConfigured(): bool
    {
        $cfg = array_merge((array) config('services.mail', []), $this->configOverride);
        return trim((string) ($cfg['host'] ?? '')) !== ''
            && trim((string) ($cfg['username'] ?? '')) !== ''
            && trim((string) ($cfg['password'] ?? '')) !== ''
            && trim((string) ($cfg['from_address'] ?? '')) !== '';
    }

    /**
     * @return array{sent: bool, mode: 'smtp'|'simulation', error: ?string}
     */
    public function send(
        string $toEmail,
        string $subject,
        string $htmlBody,
        string $textBody = '',
        string $templateType = 'general'
    ): array {
        if ($textBody === '') {
            $textBody = trim(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>'], "\n", $htmlBody)));
        }

        if (stripos($htmlBody, '<!DOCTYPE') === false) {
            $htmlBody = $this->renderTemplate($subject, $htmlBody);
        }

        if (!$this->isSmtpConfigured()) {
            $res = $this->simulate($toEmail, $subject, $textBody);
            $this->logDelivery($toEmail, $subject, $templateType, 'simulation', 'sent', null);
            return $res;
        }

        try {
            $this->sendViaSmtp($toEmail, $subject, $htmlBody, $textBody);
            $this->logDelivery($toEmail, $subject, $templateType, 'smtp', 'sent', null);
            return ['sent' => true, 'mode' => 'smtp', 'error' => null];
        } catch (\Throwable $e) {
            Logger::error('Pengiriman Gmail SMTP gagal', [
                'to' => $toEmail,
                'subject' => $subject,
                'message' => $e->getMessage(),
            ]);
            $this->logDelivery($toEmail, $subject, $templateType, 'smtp', 'failed', $e->getMessage());
            return ['sent' => false, 'mode' => 'smtp', 'error' => $e->getMessage()];
        }
    }

    public function renderTemplate(string $title, string $contentHtml, ?string $ctaText = null, ?string $ctaUrl = null): string
    {
        $appName = htmlspecialchars((string) config('app.name', 'UndangKu'), ENT_QUOTES, 'UTF-8');
        $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
        $ctaBlock = '';
        if ($ctaText !== null && $ctaText !== '' && $ctaUrl !== null && $ctaUrl !== '') {
            $safeCtaText = htmlspecialchars($ctaText, ENT_QUOTES, 'UTF-8');
            $safeCtaUrl = htmlspecialchars($ctaUrl, ENT_QUOTES, 'UTF-8');
            $ctaBlock = '<p style="margin:24px 0 8px;"><a href="' . $safeCtaUrl . '" style="display:inline-block;padding:12px 22px;background:#6d28d9;color:#ffffff;text-decoration:none;border-radius:8px;font-weight:600;">' . $safeCtaText . '</a></p>';
        }

        return '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>' . $safeTitle . '</title></head>'
            . '<body style="margin:0;padding:24px;background:#f5f3ff;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">'
            . '<div style="max-width:600px;margin:0 auto;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e5e7eb;">'
            . '<div style="background:#4c1d95;color:#ffffff;padding:20px 24px;">'
            . '<strong style="font-size:18px;letter-spacing:0.3px;">' . $appName . '</strong>'
            . '</div>'
            . '<div style="padding:24px;line-height:1.6;font-size:15px;">'
            . '<h2 style="margin:0 0 14px;font-size:18px;color:#111827;">' . $safeTitle . '</h2>'
            . $contentHtml
            . $ctaBlock
            . '</div>'
            . '<div style="padding:14px 24px;background:#f9fafb;border-top:1px solid #e5e7eb;font-size:12px;color:#6b7280;">'
            . 'Email ini dikirim otomatis oleh ' . $appName . '. Jangan bagikan kode OTP atau tautan keamanan kepada siapa pun.'
            . '</div></div></body></html>';
    }

    private function logDelivery(
        string $toEmail,
        string $subject,
        string $templateType,
        string $mode,
        string $status,
        ?string $errorMessage
    ): void {
        try {
            Database::query(
                'INSERT INTO email_logs (recipient_email, subject, template_type, mode, status, error_message, sent_at, created_at)
                 VALUES (:to_email, :subject, :tpl, :mode, :status, :err, :sent_at, NOW())',
                [
                    'to_email' => mb_substr($toEmail, 0, 191),
                    'subject' => mb_substr($subject, 0, 255),
                    'tpl' => mb_substr($templateType, 0, 80),
                    'mode' => $mode,
                    'status' => $status,
                    'err' => $errorMessage,
                    'sent_at' => $status === 'sent' ? date('Y-m-d H:i:s') : null,
                ]
            );
        } catch (\Throwable) {
            // Abaikan error logging DB agar proses utama tetap berjalan
        }
    }

    /**
     * @return array{sent: bool, mode: 'simulation', error: null}
     */
    private function simulate(string $toEmail, string $subject, string $textBody): array
    {
        $logPath = App::rootPath() . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR . 'mail_simulation.log';
        $entry = sprintf(
            "[%s] [MAIL_SIMULATION] TO: %s | SUBJECT: %s\n%s\n%s\n",
            date('Y-m-d H:i:s'),
            $toEmail,
            $subject,
            $textBody,
            str_repeat('-', 70)
        );
        @file_put_contents($logPath, $entry, FILE_APPEND | LOCK_EX);

        if (
            session_status() === PHP_SESSION_ACTIVE
            && (bool) config('app.debug', false)
            && (string) config('app.env', 'production') !== 'production'
        ) {
            $_SESSION['_dev_mail_preview'] = [
                'to' => $toEmail,
                'subject' => $subject,
                'body' => $textBody,
                'time' => date('H:i:s'),
            ];
        }

        Logger::info('Email dikirim dalam mode simulasi (kredensial SMTP belum dikonfigurasi)', [
            'to' => $toEmail,
            'subject' => $subject,
        ]);

        return ['sent' => true, 'mode' => 'simulation', 'error' => null];
    }

    private function sendViaSmtp(string $toEmail, string $subject, string $htmlBody, string $textBody): void
    {
        $cfg = array_merge((array) config('services.mail', []), $this->configOverride);
        $host = (string) ($cfg['host'] ?? 'smtp.gmail.com');
        $port = (int) ($cfg['port'] ?? 587);
        $username = (string) ($cfg['username'] ?? '');
        $password = (string) ($cfg['password'] ?? '');
        $encryption = strtolower((string) ($cfg['encryption'] ?? 'tls'));
        $fromAddress = (string) ($cfg['from_address'] ?? $username);
        $fromName = (string) ($cfg['from_name'] ?? 'UndangKu');

        $remote = ($encryption === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $socket = @stream_socket_client($remote, $errno, $errstr, 15);
        if (!is_resource($socket)) {
            throw new RuntimeException("Gagal terhubung ke SMTP ({$errno}): {$errstr}");
        }

        stream_set_timeout($socket, 15);

        try {
            $this->expectCode($socket, 220);
            $this->sendCommand($socket, 'EHLO ' . ($_SERVER['SERVER_NAME'] ?? 'localhost'), 250);

            if ($encryption === 'tls') {
                $this->sendCommand($socket, 'STARTTLS', 220);
                $cryptoOk = @stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
                if ($cryptoOk !== true) {
                    throw new RuntimeException('Gagal mengaktifkan enkripsi STARTTLS.');
                }
                $this->sendCommand($socket, 'EHLO ' . ($_SERVER['SERVER_NAME'] ?? 'localhost'), 250);
            }

            $this->sendCommand($socket, 'AUTH LOGIN', 334);
            $this->sendCommand($socket, base64_encode($username), 334);
            $this->sendCommand($socket, base64_encode($password), 235);

            $this->sendCommand($socket, 'MAIL FROM:<' . $fromAddress . '>', 250);
            $this->sendCommand($socket, 'RCPT TO:<' . $toEmail . '>', 250);
            $this->sendCommand($socket, 'DATA', 354);

            $boundary = 'bnd_' . bin2hex(random_bytes(12));
            $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            $safeFromName = str_replace(["\r", "\n"], '', $fromName);

            $headers = [
                'Date: ' . date('r'),
                'From: "' . $safeFromName . '" <' . $fromAddress . '>',
                'To: <' . $toEmail . '>',
                'Subject: ' . $encodedSubject,
                'MIME-Version: 1.0',
                'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
            ];

            $payload = implode("\r\n", $headers) . "\r\n\r\n"
                . "--{$boundary}\r\n"
                . "Content-Type: text/plain; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($textBody)) . "\r\n"
                . "--{$boundary}\r\n"
                . "Content-Type: text/html; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($htmlBody)) . "\r\n"
                . "--{$boundary}--\r\n.";

            fwrite($socket, $payload . "\r\n");
            $this->expectCode($socket, 250);
            $this->sendCommand($socket, 'QUIT', 221);
        } finally {
            fclose($socket);
        }
    }

    /**
     * @param resource $socket
     */
    private function sendCommand($socket, string $command, int $expectedCode): void
    {
        fwrite($socket, $command . "\r\n");
        $this->expectCode($socket, $expectedCode);
    }

    /**
     * @param resource $socket
     */
    private function expectCode($socket, int $expectedCode): void
    {
        $response = '';
        while (($line = fgets($socket, 515)) !== false) {
            $response .= $line;
            if (strlen($line) >= 4 && $line[3] === ' ') {
                break;
            }
        }

        $code = (int) substr($response, 0, 3);
        if ($code !== $expectedCode) {
            throw new RuntimeException("SMTP unexpected response ({$code}, expected {$expectedCode}): " . trim($response));
        }
    }
}
