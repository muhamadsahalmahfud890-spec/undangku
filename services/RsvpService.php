<?php

declare(strict_types=1);

namespace Services;

use Core\Database;
use Models\Rsvp;

/**
 * Layanan RSVP tamu:
 * - Kuota maksimum kehadiran (pilihan "Tidak Hadir" tetap tersedia saat kuota penuh)
 * - Batas waktu RSVP
 * - Update RSVP menggunakan token verifikasi aman tanpa membuat data ganda
 */
final class RsvpService
{
    private Rsvp $rsvpModel;

    public function __construct()
    {
        $this->rsvpModel = new Rsvp();
    }

    /**
     * @return array{attending_guests: int, max_guests: ?int, is_full: bool, remaining: ?int}
     */
    public function getQuotaSummary(int $invitationId, ?int $maxGuests, ?int $excludeRsvpId = null): array
    {
        if ($excludeRsvpId !== null && $excludeRsvpId > 0) {
            $attending = (int) (Database::query(
                "SELECT COALESCE(SUM(guest_count), 0)
                 FROM rsvps
                 WHERE invitation_id = :inv_id AND attendance_status = 'attending' AND id <> :ex_id",
                ['inv_id' => $invitationId, 'ex_id' => $excludeRsvpId]
            )->fetchColumn() ?: 0);
        } else {
            $attending = (int) (Database::query(
                "SELECT COALESCE(SUM(guest_count), 0)
                 FROM rsvps
                 WHERE invitation_id = :inv_id AND attendance_status = 'attending'",
                ['inv_id' => $invitationId]
            )->fetchColumn() ?: 0);
        }

        $isFull = $maxGuests !== null && $maxGuests > 0 && $attending >= $maxGuests;
        $remaining = ($maxGuests !== null && $maxGuests > 0) ? max(0, $maxGuests - $attending) : null;

        return [
            'attending_guests' => $attending,
            'max_guests' => $maxGuests,
            'is_full' => $isFull,
            'remaining' => $remaining,
        ];
    }

    /**
     * @param array<string, mixed> $invitation
     * @param array<string, mixed> $input
     * @return array{ok: bool, message: string, rsvp_token?: string, updated?: bool}
     */
    public function submitOrUpdate(array $invitation, array $input, string $ip): array
    {
        $invitationId = (int) $invitation['id'];

        if (!empty($invitation['rsvp_deadline']) && strtotime((string) $invitation['rsvp_deadline']) < time()) {
            return ['ok' => false, 'message' => 'Maaf, batas waktu pengisian RSVP telah berakhir.'];
        }

        $guestName = trim((string) ($input['guest_name'] ?? ''));
        $status = (string) ($input['attendance_status'] ?? 'attending');
        $guestCount = max(1, min(20, (int) ($input['guest_count'] ?? 1)));
        $message = trim((string) ($input['message'] ?? ''));
        $verifyToken = trim((string) ($input['rsvp_token'] ?? ''));

        if ($guestName === '' || mb_strlen($guestName) < 2) {
            return ['ok' => false, 'message' => 'Nama tamu wajib diisi (minimal 2 karakter).'];
        }

        if (!in_array($status, ['attending', 'not_attending', 'maybe'], true)) {
            return ['ok' => false, 'message' => 'Status kehadiran tidak valid.'];
        }

        if ($status === 'not_attending') {
            $guestCount = 0;
        }

        $maxGuests = $invitation['rsvp_max_guests'] !== null ? (int) $invitation['rsvp_max_guests'] : null;

        // Mode Update dengan token verifikasi aman
        if ($verifyToken !== '') {
            $tokenHash = hash('sha256', $verifyToken);
            $existing = Database::query(
                'SELECT * FROM rsvps WHERE invitation_id = :inv_id AND verification_token_hash = :th LIMIT 1',
                ['inv_id' => $invitationId, 'th' => $tokenHash]
            )->fetch();

            if (!is_array($existing)) {
                return ['ok' => false, 'message' => 'Token verifikasi RSVP tidak valid.'];
            }

            if ($status === 'attending' && $maxGuests !== null && $maxGuests > 0) {
                $quota = $this->getQuotaSummary($invitationId, $maxGuests, (int) $existing['id']);
                if (($quota['attending_guests'] + $guestCount) > $maxGuests) {
                    return ['ok' => false, 'message' => 'Kuota tamu hadir sudah penuh. Anda tetap dapat memilih Tidak Hadir.'];
                }
            }

            $this->rsvpModel->update((int) $existing['id'], [
                'guest_name' => $guestName,
                'attendance_status' => $status,
                'guest_count' => $guestCount,
                'message' => $message !== '' ? $message : null,
                'ip_address' => $ip,
            ]);

            return [
                'ok' => true,
                'message' => 'Konfirmasi RSVP Anda berhasil diperbarui.',
                'rsvp_token' => $verifyToken,
                'updated' => true,
            ];
        }

        // Cegah duplikasi nama yang sama pada undangan yang sama tanpa token
        $dup = Database::query(
            'SELECT id FROM rsvps WHERE invitation_id = :inv_id AND LOWER(guest_name) = :name LIMIT 1',
            ['inv_id' => $invitationId, 'name' => strtolower($guestName)]
        )->fetch();
        if (is_array($dup)) {
            return [
                'ok' => false,
                'message' => 'Nama tamu sudah terdaftar. Gunakan tautan verifikasi RSVP Anda untuk memperbarui kehadiran.',
            ];
        }

        // Cek kuota kehadiran (pilihan tidak hadir tetap diperbolehkan meski kuota penuh)
        if ($status === 'attending' && $maxGuests !== null && $maxGuests > 0) {
            $quota = $this->getQuotaSummary($invitationId, $maxGuests);
            if (($quota['attending_guests'] + $guestCount) > $maxGuests) {
                return [
                    'ok' => false,
                    'message' => 'Kuota kehadiran telah penuh. Pilihan Tidak Hadir tetap tersedia.',
                ];
            }
        }

        $rawToken = bin2hex(random_bytes(24));
        $this->rsvpModel->create([
            'invitation_id' => $invitationId,
            'guest_name' => $guestName,
            'guest_phone' => trim((string) ($input['guest_phone'] ?? '')) ?: null,
            'guest_email' => trim((string) ($input['guest_email'] ?? '')) ?: null,
            'attendance_status' => $status,
            'guest_count' => $guestCount,
            'message' => $message !== '' ? $message : null,
            'ip_address' => $ip,
            'verification_token_hash' => hash('sha256', $rawToken),
        ]);

        return [
            'ok' => true,
            'message' => 'Terima kasih, konfirmasi RSVP Anda telah tersimpan.',
            'rsvp_token' => $rawToken,
            'updated' => false,
        ];
    }
}
