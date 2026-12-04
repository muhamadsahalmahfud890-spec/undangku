<?php

declare(strict_types=1);

namespace Services;

use Core\App;
use Core\Logger;
use RuntimeException;

/**
 * Pengirim email menggunakan Gmail SMTP (native PHP socket TLS/SSL).
 * Jika kredensial SMTP belum diisi di .env, otomatis menggunakan Mode Simulasi
 * yang mencatat isi email ke logs/mail_simulation.log.
 */
final class MailService
{
    public function isSmtpConfigured(): bool
    {
        $cfg = (array) config('services.mail', []);
        return trim((string) ($cfg['host'] ?? '')) !== ''
            && trim((string) ($cfg['username'] ?? '')) !== ''
            && trim((string) ($cfg['password'] ?? '')) !== ''
            && trim((string) ($cfg['from_address'] ?? '')) !== '';
    }

    /**
     * @return array{sent: bool, mode: 'smtp'|'simulation', error: ?string}
     */
    public function send(string $toEmail, string $subject, string $htmlBody, string $textBody = ''): array
    {
        if ($textBody === '') {
            $textBody = trim(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>'], "\n", $htmlBody)));
        }

        if (!$this->isSmtpConfigured()) {
            return $this->simulate($toEmail, $subject, $textBody);
        }

        try {
            $this->sendViaSmtp($toEmail, $subject, $htmlBody, $textBody);
            return ['sent' => true, 'mode' => 'smtp', 'error' => null];
        } catch (\Throwable $e) {
            Logger::error('Pengiriman Gmail SMTP gagal', [
                'to' => $toEmail,
                'subject' => $subject,
                'message' => $e->getMessage(),
            ]);
            return ['sent' => false, 'mode' => 'smtp', 'error' => $e->getMessage()];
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
        $cfg = (array) config('services.mail', []);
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
