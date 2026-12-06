<?php

declare(strict_types=1);

namespace Services;

use Core\Database;
use Models\Notification;

/**
 * Layanan notifikasi dashboard & email sesuai ketentuan PRD:
 * - Email verifikasi, reset password, OTP, pembayaran disetujui/ditolak
 * - Pengingat masa aktif 7 hari dan 3 hari (email + notifikasi dashboard)
 * - Notifikasi dashboard status pembayaran awal
 */
final class NotificationService
{
    private Notification $notifModel;
    private MailService $mail;

    public function __construct()
    {
        $this->notifModel = new Notification();
        $this->mail = new MailService();
    }

    public function createDashboardNotification(
        int $userId,
        string $type,
        string $title,
        string $message,
        ?string $actionUrl = null
    ): int {
        return $this->notifModel->create([
            'user_id' => $userId,
            'channel' => 'in_app',
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'action_url' => $actionUrl,
            'is_read' => 0,
            'sent_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Mengirim pengingat masa aktif undangan 7 hari dan 3 hari sebelum kedaluwarsa.
     *
     * @return array{sent_7d: int, sent_3d: int}
     */
    public function sendExpiryReminders(?string $referenceNow = null): array
    {
        $now = $referenceNow ?? date('Y-m-d H:i:s');
        $nowTs = strtotime($now) ?: time();
        $in3Days = date('Y-m-d H:i:s', $nowTs + (3 * 86400));
        $in7Days = date('Y-m-d H:i:s', $nowTs + (7 * 86400));

        $sent7d = 0;
        $sent3d = 0;

        $rows7d = Database::query(
            "SELECT i.id, i.user_id, i.slug, i.title, i.expires_at, u.email, u.full_name
             FROM invitations i
             INNER JOIN users u ON u.id = i.user_id
             WHERE i.status = 'published'
               AND i.deleted_at IS NULL
               AND i.expires_at IS NOT NULL
               AND i.expires_at > :in3d
               AND i.expires_at <= :in7d
               AND i.reminder_7d_sent_at IS NULL",
            ['in3d' => $in3Days, 'in7d' => $in7Days]
        )->fetchAll();

        foreach ($rows7d as $row) {
            if ($this->dispatchReminder($row, 7, $now)) {
                $sent7d++;
            }
        }

        $rows3d = Database::query(
            "SELECT i.id, i.user_id, i.slug, i.title, i.expires_at, u.email, u.full_name
             FROM invitations i
             INNER JOIN users u ON u.id = i.user_id
             WHERE i.status = 'published'
               AND i.deleted_at IS NULL
               AND i.expires_at IS NOT NULL
               AND i.expires_at > :now
               AND i.expires_at <= :in3d
               AND i.reminder_3d_sent_at IS NULL",
            ['now' => $now, 'in3d' => $in3Days]
        )->fetchAll();

        foreach ($rows3d as $row) {
            if ($this->dispatchReminder($row, 3, $now)) {
                $sent3d++;
            }
        }

        return ['sent_7d' => $sent7d, 'sent_3d' => $sent3d];
    }

    /**
     * @param array<string, mixed> $row
     */
    private function dispatchReminder(array $row, int $daysLeft, string $now): bool
    {
        $invId = (int) ($row['id'] ?? 0);
        $userId = (int) ($row['user_id'] ?? 0);
        $email = trim((string) ($row['email'] ?? ''));
        if ($invId <= 0 || $userId <= 0 || $email === '') {
            return false;
        }

        $invTitle = trim((string) ($row['title'] ?? '')) ?: ('Undangan #' . $invId);
        $expAt = (string) ($row['expires_at'] ?? '');
        $renewUrl = url('/invitations/' . $invId . '/renew');
        $type = $daysLeft === 3 ? 'expiry_reminder_3d' : 'expiry_reminder_7d';
        $subject = "Pengingat Masa Aktif Undangan ({$daysLeft} Hari Lagi) — {$invTitle}";
        $msg = "Undangan \"{$invTitle}\" akan berakhir pada {$expAt}. Perpanjang masa aktif sebelum kedaluwarsa agar tautan tetap dapat diakses tamu.";

        $htmlBody = '<p>Halo <strong>' . e((string) ($row['full_name'] ?? 'Pelanggan')) . '</strong>,</p>'
            . '<p>' . e($msg) . '</p>'
            . '<p>Slug undangan: <strong>/' . e((string) ($row['slug'] ?? '')) . '</strong></p>';

        $wrapped = $this->mail->renderTemplate($subject, $htmlBody, 'Perpanjang Masa Aktif', $renewUrl);
        $this->mail->send($email, $subject, $wrapped, '', $type);

        $this->createDashboardNotification($userId, $type, $subject, $msg, '/invitations/' . $invId . '/renew');

        $col = $daysLeft === 3 ? 'reminder_3d_sent_at' : 'reminder_7d_sent_at';
        Database::query("UPDATE invitations SET {$col} = :now WHERE id = :id", ['now' => $now, 'id' => $invId]);

        return true;
    }
}
