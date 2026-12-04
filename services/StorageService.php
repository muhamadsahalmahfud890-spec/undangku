<?php

declare(strict_types=1);

namespace Services;

use Core\App;
use Core\Logger;

/**
 * Adapter penyimpanan privat bukti pembayaran:
 * - Produksi: Google Cloud Storage (private bucket object via Service Account JWT + cURL).
 * - Development (jika GCS belum dikonfigurasi): adapter lokal privat di storage/private/payment_proofs/
 *   (BELUM production-ready; hanya untuk pengembangan lokal).
 */
final class StorageService
{
    public const MAX_PROOF_BYTES = 2097152; // 2 MB

    public function isGcsConfigured(): bool
    {
        $bucket = trim((string) config('services.gcs.bucket', ''));
        $keyPath = trim((string) config('services.gcs.key_file_path', ''));
        return $bucket !== '' && $keyPath !== '' && is_file($keyPath);
    }

    /**
     * @param array<string, mixed> $file
     * @return array{
     *     ok: bool,
     *     message: string,
     *     driver?: 'gcs'|'local',
     *     object_path?: string,
     *     mime_type?: string,
     *     file_size_bytes?: int,
     *     original_filename?: string
     * }
     */
    public function storePaymentProof(int $orderId, array $file): array
    {
        $err = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($err !== UPLOAD_ERR_OK || empty($file['tmp_name'])) {
            return ['ok' => false, 'message' => 'File bukti pembayaran gagal diunggah atau tidak ditemukan.'];
        }

        $tmpPath = (string) $file['tmp_name'];
        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > self::MAX_PROOF_BYTES) {
            return ['ok' => false, 'message' => 'Ukuran bukti pembayaran maksimal 2 MB.'];
        }

        $origName = basename((string) ($file['name'] ?? 'proof'));
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            return ['ok' => false, 'message' => 'Format bukti pembayaran harus JPG, JPEG, PNG, atau WebP.'];
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmpPath);
        $mimeToExt = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];

        if (!is_string($mime) || !isset($mimeToExt[$mime])) {
            return ['ok' => false, 'message' => 'Tipe MIME bukti pembayaran tidak valid.'];
        }

        if (@getimagesize($tmpPath) === false) {
            return ['ok' => false, 'message' => 'File bukti pembayaran bukan gambar yang valid.'];
        }

        $objectPath = sprintf('payment_proofs/%d/proof_%s.%s', $orderId, bin2hex(random_bytes(10)), $mimeToExt[$mime]);

        if ($this->isGcsConfigured()) {
            $ok = $this->uploadToGcs($tmpPath, $objectPath, $mime);
            if (!$ok) {
                return ['ok' => false, 'message' => 'Gagal mengunggah bukti pembayaran ke Google Cloud Storage.'];
            }

            return [
                'ok' => true,
                'message' => 'OK',
                'driver' => 'gcs',
                'object_path' => $objectPath,
                'mime_type' => $mime,
                'file_size_bytes' => $size,
                'original_filename' => $origName,
            ];
        }

        // Adapter Lokal Development (privat di storage/private/, tidak dapat diakses langsung via HTTP)
        $dest = App::rootPath() . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'private' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $objectPath);
        $dir = dirname($dest);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $moved = is_uploaded_file($tmpPath)
            ? move_uploaded_file($tmpPath, $dest)
            : @copy($tmpPath, $dest);

        if (!$moved) {
            return ['ok' => false, 'message' => 'Gagal menyimpan bukti pembayaran ke penyimpanan lokal.'];
        }

        return [
            'ok' => true,
            'message' => 'OK',
            'driver' => 'local',
            'object_path' => $objectPath,
            'mime_type' => $mime,
            'file_size_bytes' => $size,
            'original_filename' => $origName,
        ];
    }

    public function readPaymentProofBytes(string $driver, string $objectPath): ?string
    {
        $cleanPath = ltrim(str_replace('..', '', $objectPath), '/\\');
        if ($driver === 'gcs' && $this->isGcsConfigured()) {
            return $this->downloadFromGcs($cleanPath);
        }

        $fullPath = App::rootPath() . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'private' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $cleanPath);
        if (!is_file($fullPath)) {
            return null;
        }

        $bytes = file_get_contents($fullPath);
        return is_string($bytes) ? $bytes : null;
    }

    private function uploadToGcs(string $tmpPath, string $objectPath, string $mime): bool
    {
        $token = $this->getGcsAccessToken();
        $bucket = trim((string) config('services.gcs.bucket', ''));
        $bytes = file_get_contents($tmpPath);
        if ($token === null || !is_string($bytes)) {
            return false;
        }

        $url = 'https://storage.googleapis.com/upload/storage/v1/b/' . rawurlencode($bucket)
            . '/o?uploadType=media&name=' . rawurlencode($objectPath);

        $ch = curl_init($url);
        if ($ch === false) {
            return false;
        }

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $bytes,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $token,
                'Content-Type: ' . $mime,
            ],
        ]);

        curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($status >= 200 && $status < 300) {
            return true;
        }

        Logger::error('Upload ke GCS gagal', ['status' => $status, 'object' => $objectPath]);
        return false;
    }

    private function downloadFromGcs(string $objectPath): ?string
    {
        $token = $this->getGcsAccessToken();
        $bucket = trim((string) config('services.gcs.bucket', ''));
        if ($token === null) {
            return null;
        }

        $url = 'https://storage.googleapis.com/storage/v1/b/' . rawurlencode($bucket)
            . '/o/' . rawurlencode($objectPath) . '?alt=media';

        $ch = curl_init($url);
        if ($ch === false) {
            return null;
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token],
        ]);

        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return ($status >= 200 && $status < 300 && is_string($raw)) ? $raw : null;
    }

    private function getGcsAccessToken(): ?string
    {
        $keyPath = trim((string) config('services.gcs.key_file_path', ''));
        $json = is_file($keyPath) ? file_get_contents($keyPath) : false;
        $sa = is_string($json) ? json_decode($json, true) : null;
        if (!is_array($sa) || empty($sa['client_email']) || empty($sa['private_key'])) {
            return null;
        }

        $now = time();
        $header = rtrim(strtr(base64_encode((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT'])), '+/', '-_'), '=');
        $claim = rtrim(strtr(base64_encode((string) json_encode([
            'iss' => $sa['client_email'],
            'scope' => 'https://www.googleapis.com/auth/devstorage.read_write',
            'aud' => 'https://oauth2.googleapis.com/token',
            'exp' => $now + 3600,
            'iat' => $now,
        ])), '+/', '-_'), '=');

        $sig = '';
        if (!openssl_sign("{$header}.{$claim}", $sig, (string) $sa['private_key'], OPENSSL_ALGO_SHA256)) {
            return null;
        }
        $jwt = "{$header}.{$claim}." . rtrim(strtr(base64_encode($sig), '+/', '-_'), '=');

        $ch = curl_init('https://oauth2.googleapis.com/token');
        if ($ch === false) {
            return null;
        }
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if (!is_string($raw) || $status >= 400) {
            return null;
        }

        $decoded = json_decode($raw, true);
        return is_string($decoded['access_token'] ?? null) ? $decoded['access_token'] : null;
    }
}
