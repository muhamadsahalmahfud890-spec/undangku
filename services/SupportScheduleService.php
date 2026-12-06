<?php

declare(strict_types=1);

namespace Services;

use Core\Database;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

/**
 * Layanan status operasional Customer Service (jadwal mingguan + hari libur)
 * serta konfigurasi tombol WhatsApp global.
 */
final class SupportScheduleService
{
    private const DEFAULT_TZ = 'Asia/Jakarta';

    /**
     * Mengevaluasi apakah Live Chat sedang online pada waktu tertentu (default: sekarang WIB).
     *
     * @return array{
     *   is_online: bool,
     *   reason: string,
     *   status_label_id: string,
     *   status_label_en: string,
     *   detail_id: string,
     *   detail_en: string,
     *   timezone: string,
     *   current_time: string
     * }
     */
    public function getStatus(?DateTimeInterface $referenceTime = null): array
    {
        $tz = new DateTimeZone(self::DEFAULT_TZ);
        $now = $referenceTime !== null
            ? (new DateTimeImmutable($referenceTime->format('Y-m-d H:i:s'), $referenceTime->getTimezone()))->setTimezone($tz)
            : new DateTimeImmutable('now', $tz);

        $dateStr = $now->format('Y-m-d');
        $dayOfWeek = (int) $now->format('w'); // 0 = Minggu, 1 = Senin .. 6 = Sabtu
        $timeStr = $now->format('H:i:s');

        // 1. Cek Hari Libur Nasional / Khusus
        $holiday = Database::query(
            'SELECT * FROM holidays WHERE holiday_date = :d AND is_cs_closed = 1 LIMIT 1',
            ['d' => $dateStr]
        )->fetch();

        if (is_array($holiday)) {
            $hId = (string) ($holiday['name_id'] ?? 'Hari Libur');
            $hEn = (string) ($holiday['name_en'] ?? 'Holiday');
            return [
                'is_online' => false,
                'reason' => 'holiday',
                'status_label_id' => 'Offline (Hari Libur)',
                'status_label_en' => 'Offline (Holiday)',
                'detail_id' => "Live Chat tutup karena {$hId}. Anda tetap dapat menghubungi kami melalui WhatsApp.",
                'detail_en' => "Live Chat is closed for {$hEn}. You can still reach us via WhatsApp.",
                'timezone' => self::DEFAULT_TZ,
                'current_time' => $now->format('H:i'),
            ];
        }

        // 2. Cek Jadwal Hari
        $schedule = Database::query(
            'SELECT * FROM customer_service_schedules WHERE day_of_week = :dow LIMIT 1',
            ['dow' => $dayOfWeek]
        )->fetch();

        $isSunday = $dayOfWeek === 0;
        if (!is_array($schedule)) {
            $isOpenDay = !$isSunday;
            $openTime = '08:00:00';
            $closeTime = '20:00:00';
        } else {
            $isOpenDay = !$isSunday && (int) ($schedule['is_open'] ?? 0) === 1;
            $openTime = (string) ($schedule['open_time'] ?? '08:00:00');
            $closeTime = (string) ($schedule['close_time'] ?? '20:00:00');
        }

        if (!$isOpenDay) {
            return [
                'is_online' => false,
                'reason' => $isSunday ? 'sunday' : 'closed_day',
                'status_label_id' => $isSunday ? 'Minggu Offline' : 'Offline',
                'status_label_en' => $isSunday ? 'Sunday Offline' : 'Offline',
                'detail_id' => $isSunday
                    ? 'Live Chat ditutup sepenuhnya pada hari Minggu. Silakan hubungi kami via WhatsApp.'
                    : 'Layanan Live Chat sedang tutup hari ini. WhatsApp tetap tersedia.',
                'detail_en' => $isSunday
                    ? 'Live Chat is completely closed on Sundays. Please contact us via WhatsApp.'
                    : 'Live Chat is closed today. WhatsApp remains available.',
                'timezone' => self::DEFAULT_TZ,
                'current_time' => $now->format('H:i'),
            ];
        }

        if ($openTime === '' || $closeTime === '' || $timeStr < $openTime || $timeStr > $closeTime) {
            $openShort = substr($openTime, 0, 5);
            $closeShort = substr($closeTime, 0, 5);
            return [
                'is_online' => false,
                'reason' => 'outside_hours',
                'status_label_id' => 'Offline (Di Luar Jam Layanan)',
                'status_label_en' => 'Offline (Outside Business Hours)',
                'detail_id' => "Jam operasional Live Chat: {$openShort}–{$closeShort} WIB. Silakan hubungi via WhatsApp.",
                'detail_en' => "Live Chat hours: {$openShort}–{$closeShort} WIB. You can reach us via WhatsApp.",
                'timezone' => self::DEFAULT_TZ,
                'current_time' => $now->format('H:i'),
            ];
        }

        $openShort = substr($openTime, 0, 5);
        $closeShort = substr($closeTime, 0, 5);
        return [
            'is_online' => true,
            'reason' => 'open',
            'status_label_id' => 'Online',
            'status_label_en' => 'Online',
            'detail_id' => "Customer Service aktif ({$openShort}–{$closeShort} WIB).",
            'detail_en' => "Customer Service is online ({$openShort}–{$closeShort} WIB).",
            'timezone' => self::DEFAULT_TZ,
            'current_time' => $now->format('H:i'),
        ];
    }

    /**
     * Mengambil nomor WhatsApp aktif & pesan otomatis sesuai ketentuan PRD.
     *
     * @return array{display_number: string, digits: string, message: string, url: string}
     */
    public function getWhatsappConfig(string $lang = 'id'): array
    {
        $row = Database::query(
            "SELECT value FROM contact_information WHERE contact_type = 'whatsapp' AND is_active = 1 ORDER BY sort_order ASC, id ASC LIMIT 1"
        )->fetch();

        $rawNumber = is_array($row) ? trim((string) ($row['value'] ?? '')) : '';
        if ($rawNumber === '') {
            $rawNumber = '+62 812-3456-7890';
        }

        $digits = preg_replace('/\D+/', '', $rawNumber) ?? '';
        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }
        if ($digits === '') {
            $digits = '6281234567890';
        }

        $msgRow = Database::query(
            "SELECT value_id, value_en FROM website_contents WHERE section_key = 'whatsapp_support' AND content_key = 'default_message' LIMIT 1"
        )->fetch();

        $defaultId = 'Halo Admin UndangKu, saya ingin bertanya mengenai undangan pernikahan digital.';
        $defaultEn = 'Hello UndangKu Admin, I would like to ask about digital wedding invitations.';

        $msg = $lang === 'en'
            ? (trim((string) ($msgRow['value_en'] ?? '')) ?: $defaultEn)
            : (trim((string) ($msgRow['value_id'] ?? '')) ?: $defaultId);

        return [
            'display_number' => $rawNumber,
            'digits' => $digits,
            'message' => $msg,
            'url' => 'https://wa.me/' . $digits . '?text=' . rawurlencode($msg),
        ];
    }
}
