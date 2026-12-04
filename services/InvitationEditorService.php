<?php

declare(strict_types=1);

namespace Services;

use Core\App;
use Core\Database;
use Models\Package;
use Models\PackageFeature;

/**
 * Layanan logika bisnis editor undangan:
 * - Resolusi kapabilitas paket (maks 5 foto, musik, cerita cinta, multi-sesi, maps)
 * - Validasi ketat & penyimpanan foto undangan (maks 5 foto, 2 MB/foto, total 10 MB, JPG/JPEG/PNG/WebP)
 */
final class InvitationEditorService
{
    public const MAX_PHOTOS_HARD_LIMIT = 5;
    public const MAX_PHOTO_BYTES = 2097152;       // 2 MB
    public const MAX_TOTAL_PHOTO_BYTES = 10485760; // 10 MB

    /**
     * @return array{
     *     package: ?array<string, mixed>,
     *     max_photos: int,
     *     features: array<string, bool>
     * }
     */
    public function resolvePackageCapabilities(?int $packageId): array
    {
        $defaults = [
            'music_module' => true,
            'love_story_module' => true,
            'multi_event_module' => true,
            'maps_module' => true,
            'photo_gallery_module' => true,
            'translation_module' => true,
        ];

        if ($packageId === null || $packageId <= 0) {
            return [
                'package' => null,
                'max_photos' => self::MAX_PHOTOS_HARD_LIMIT,
                'features' => $defaults,
            ];
        }

        $package = (new Package())->find($packageId);
        if ($package === null) {
            return [
                'package' => null,
                'max_photos' => self::MAX_PHOTOS_HARD_LIMIT,
                'features' => $defaults,
            ];
        }

        $pkgMaxPhotos = (int) ($package['max_photos'] ?? self::MAX_PHOTOS_HARD_LIMIT);
        $maxPhotos = max(0, min(self::MAX_PHOTOS_HARD_LIMIT, $pkgMaxPhotos));

        $featureRows = (new PackageFeature())->findAll(['package_id' => $packageId], 'sort_order ASC', 100);
        $features = $defaults;
        foreach ($featureRows as $row) {
            $key = (string) ($row['feature_key'] ?? '');
            if ($key !== '') {
                $features[$key] = ((int) ($row['is_included'] ?? 1)) === 1;
            }
        }

        return [
            'package' => $package,
            'max_photos' => $maxPhotos,
            'features' => $features,
        ];
    }

    /**
     * @param array<string, mixed> $file
     * @return array{ok: bool, message: string, path?: string, size?: int}
     */
    public function validateAndStorePhoto(
        int $invitationId,
        array $file,
        int $allowedMaxPhotos,
        ?int $replacePhotoId = null
    ): array {
        $capPhotos = min(self::MAX_PHOTOS_HARD_LIMIT, max(0, $allowedMaxPhotos));
        if ($capPhotos <= 0) {
            return ['ok' => false, 'message' => 'Paket aktif Anda tidak menyertakan fasilitas galeri foto.'];
        }

        $err = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($err !== UPLOAD_ERR_OK || empty($file['tmp_name'])) {
            return ['ok' => false, 'message' => 'File foto gagal diunggah atau tidak ditemukan.'];
        }

        $tmpPath = (string) $file['tmp_name'];
        $fileSize = (int) ($file['size'] ?? 0);
        if ($fileSize <= 0 || $fileSize > self::MAX_PHOTO_BYTES) {
            return ['ok' => false, 'message' => 'Ukuran setiap foto maksimal 2 MB.'];
        }

        $origName = (string) ($file['name'] ?? '');
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            return ['ok' => false, 'message' => 'Format foto harus JPG, JPEG, PNG, atau WebP.'];
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmpPath);
        $mimeToExt = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        if (!is_string($mime) || !isset($mimeToExt[$mime])) {
            return ['ok' => false, 'message' => 'Tipe MIME file tidak valid. Hanya JPG, PNG, atau WebP yang diizinkan.'];
        }

        if (@getimagesize($tmpPath) === false) {
            return ['ok' => false, 'message' => 'File bukan gambar yang valid atau rusak.'];
        }

        // Cek kuota jumlah foto & total ukuran 10 MB per undangan
        if ($replacePhotoId !== null && $replacePhotoId > 0) {
            $row = Database::query(
                'SELECT COUNT(*) AS cnt, COALESCE(SUM(file_size_bytes), 0) AS total_bytes
                 FROM invitation_photos
                 WHERE invitation_id = :inv_id AND id <> :rep_id',
                ['inv_id' => $invitationId, 'rep_id' => $replacePhotoId]
            )->fetch();
        } else {
            $row = Database::query(
                'SELECT COUNT(*) AS cnt, COALESCE(SUM(file_size_bytes), 0) AS total_bytes
                 FROM invitation_photos
                 WHERE invitation_id = :inv_id',
                ['inv_id' => $invitationId]
            )->fetch();
        }

        $currentCount = (int) ($row['cnt'] ?? 0);
        $currentBytes = (int) ($row['total_bytes'] ?? 0);

        if ($currentCount >= $capPhotos) {
            return ['ok' => false, 'message' => "Maksimal {$capPhotos} foto per undangan telah tercapai."];
        }

        if (($currentBytes + $fileSize) > self::MAX_TOTAL_PHOTO_BYTES) {
            return ['ok' => false, 'message' => 'Total ukuran seluruh foto melebihi batas maksimal 10 MB.'];
        }

        $targetDir = App::rootPath() . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'invitations' . DIRECTORY_SEPARATOR . $invitationId;
        if (!is_dir($targetDir)) {
            @mkdir($targetDir, 0755, true);
        }

        $safeFilename = 'inv_' . bin2hex(random_bytes(10)) . '.' . $mimeToExt[$mime];
        $dest = $targetDir . DIRECTORY_SEPARATOR . $safeFilename;

        $moved = is_uploaded_file($tmpPath)
            ? move_uploaded_file($tmpPath, $dest)
            : @rename($tmpPath, $dest);

        if (!$moved) {
            return ['ok' => false, 'message' => 'Gagal menyimpan file foto ke penyimpanan.'];
        }

        return [
            'ok' => true,
            'message' => 'OK',
            'path' => '/uploads/invitations/' . $invitationId . '/' . $safeFilename,
            'size' => $fileSize,
        ];
    }

    public function deleteLocalPhotoFile(string $relativePath): void
    {
        if (!str_starts_with($relativePath, '/uploads/invitations/')) {
            return;
        }

        $fullPath = App::rootPath() . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }
}
