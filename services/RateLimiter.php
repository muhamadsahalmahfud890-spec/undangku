<?php

declare(strict_types=1);

namespace Services;

use Core\Database;

/**
 * Progressive Rate Limiting berbasis tabel auth_rate_limits.
 * Jadwal penguncian progresif:
 * - Percobaan gagal 1-4: belum dikunci
 * - Ke-5: 30 detik
 * - Ke-6: 60 detik
 * - Ke-7: 300 detik (5 menit)
 * - Ke-8+: 900 detik (15 menit)
 */
final class RateLimiter
{
    private const WINDOW_SECONDS = 900;

    /**
     * @return array{allowed: bool, retry_after: int, attempts: int}
     */
    public function check(string $actionKey, string $ip, string $identifier = ''): array
    {
        $row = Database::query(
            'SELECT attempts, first_attempt_at, locked_until
             FROM auth_rate_limits
             WHERE action_key = :action_key AND ip_address = :ip AND identifier = :identifier
             LIMIT 1',
            [
                'action_key' => $actionKey,
                'ip' => $ip,
                'identifier' => strtolower(trim($identifier)),
            ]
        )->fetch();

        if (!is_array($row)) {
            return ['allowed' => true, 'retry_after' => 0, 'attempts' => 0];
        }

        $lockedUntil = $row['locked_until'] !== null ? strtotime((string) $row['locked_until']) : false;
        $now = time();

        if ($lockedUntil !== false && $lockedUntil > $now) {
            return [
                'allowed' => false,
                'retry_after' => $lockedUntil - $now,
                'attempts' => (int) $row['attempts'],
            ];
        }

        return [
            'allowed' => true,
            'retry_after' => 0,
            'attempts' => (int) $row['attempts'],
        ];
    }

    /**
     * Mencatat kegagalan dan mengembalikan durasi kunci progresif (detik) jika terkunci.
     */
    public function hit(string $actionKey, string $ip, string $identifier = ''): int
    {
        $normId = strtolower(trim($identifier));
        $row = Database::query(
            'SELECT id, attempts, first_attempt_at
             FROM auth_rate_limits
             WHERE action_key = :action_key AND ip_address = :ip AND identifier = :identifier
             LIMIT 1',
            [
                'action_key' => $actionKey,
                'ip' => $ip,
                'identifier' => $normId,
            ]
        )->fetch();

        $now = time();
        $attempts = 1;
        $firstAttemptAt = date('Y-m-d H:i:s', $now);

        if (is_array($row)) {
            $firstTs = strtotime((string) $row['first_attempt_at']);
            if ($firstTs !== false && ($now - $firstTs) <= self::WINDOW_SECONDS) {
                $attempts = ((int) $row['attempts']) + 1;
                $firstAttemptAt = (string) $row['first_attempt_at'];
            }
        }

        $lockSeconds = $this->lockDurationForAttempts($attempts);
        $lockedUntil = $lockSeconds > 0 ? date('Y-m-d H:i:s', $now + $lockSeconds) : null;

        if (is_array($row)) {
            Database::query(
                'UPDATE auth_rate_limits
                 SET attempts = :attempts, first_attempt_at = :first_at, locked_until = :locked_until
                 WHERE id = :id',
                [
                    'attempts' => $attempts,
                    'first_at' => $firstAttemptAt,
                    'locked_until' => $lockedUntil,
                    'id' => (int) $row['id'],
                ]
            );
        } else {
            Database::query(
                'INSERT INTO auth_rate_limits (action_key, ip_address, identifier, attempts, first_attempt_at, locked_until)
                 VALUES (:action_key, :ip, :identifier, :attempts, :first_at, :locked_until)',
                [
                    'action_key' => $actionKey,
                    'ip' => $ip,
                    'identifier' => $normId,
                    'attempts' => $attempts,
                    'first_at' => $firstAttemptAt,
                    'locked_until' => $lockedUntil,
                ]
            );
        }

        return $lockSeconds;
    }

    public function clear(string $actionKey, string $ip, string $identifier = ''): void
    {
        Database::query(
            'DELETE FROM auth_rate_limits
             WHERE action_key = :action_key AND ip_address = :ip AND identifier = :identifier',
            [
                'action_key' => $actionKey,
                'ip' => $ip,
                'identifier' => strtolower(trim($identifier)),
            ]
        );
    }

    private function lockDurationForAttempts(int $attempts): int
    {
        if ($attempts < 5) {
            return 0;
        }
        if ($attempts === 5) {
            return 30;
        }
        if ($attempts === 6) {
            return 60;
        }
        if ($attempts === 7) {
            return 300;
        }

        return 900;
    }
}
