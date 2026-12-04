<?php

declare(strict_types=1);

namespace Core;

/**
 * Manajemen flash message dan input lama (tanpa menyimpan field sensitif).
 */
final class Flash
{
    private const FLASH_KEY = '_flash_messages';
    private const OLD_KEY = '_flash_old_input';

    public static function set(string $type, string $message): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        $_SESSION[self::FLASH_KEY][$type][] = $message;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public static function pullAll(): array
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return [];
        }

        $messages = $_SESSION[self::FLASH_KEY] ?? [];
        unset($_SESSION[self::FLASH_KEY]);

        return is_array($messages) ? $messages : [];
    }

    /**
     * @param array<string, mixed> $input
     */
    public static function setOld(array $input): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        $blocked = ['password', 'password_confirmation', 'current_password', 'new_password', 'otp', '_csrf_token'];
        $safe = [];

        foreach ($input as $key => $val) {
            if (in_array((string) $key, $blocked, true) || is_array($val)) {
                continue;
            }
            $safe[(string) $key] = trim((string) $val);
        }

        $_SESSION[self::OLD_KEY] = $safe;
    }

    public static function old(string $key, string $default = ''): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return $default;
        }

        $val = $_SESSION[self::OLD_KEY][$key] ?? null;
        return is_string($val) ? $val : $default;
    }

    public static function clearOld(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            unset($_SESSION[self::OLD_KEY]);
        }
    }
}
