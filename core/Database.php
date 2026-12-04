<?php

declare(strict_types=1);

namespace Core;

use PDO;
use PDOException;
use PDOStatement;
use RuntimeException;

/**
 * Koneksi database MySQL terpusat menggunakan PDO dan prepared statements.
 */
final class Database
{
    private static ?PDO $connection = null;

    /** @var array<string, mixed> */
    private static array $config = [];

    /**
     * @param array<string, mixed> $config
     */
    public static function configure(array $config): void
    {
        self::$config = $config;
        self::$connection = null;
    }

    public static function connection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $host = (string) (self::$config['host'] ?? '127.0.0.1');
        $port = (int) (self::$config['port'] ?? 3306);
        $name = (string) (self::$config['name'] ?? '');
        $user = (string) (self::$config['user'] ?? '');
        $pass = (string) (self::$config['pass'] ?? '');
        $charset = (string) (self::$config['charset'] ?? 'utf8mb4');
        $options = is_array(self::$config['options'] ?? null) ? self::$config['options'] : [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        if ($name === '' || $user === '') {
            throw new RuntimeException('Konfigurasi database belum lengkap.');
        }

        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $name, $charset);

        try {
            self::$connection = new PDO($dsn, $user, $pass, $options);
            return self::$connection;
        } catch (PDOException $e) {
            Logger::error('Koneksi database gagal', [
                'host' => $host,
                'port' => $port,
                'database' => $name,
                'message' => $e->getMessage(),
            ]);
            throw new RuntimeException('Tidak dapat terhubung ke database.', 0, $e);
        }
    }

    /**
     * Menjalankan query secara aman dengan prepared statement.
     *
     * @param array<int|string, mixed> $params
     */
    public static function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = self::connection()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public static function beginTransaction(): bool
    {
        return self::connection()->beginTransaction();
    }

    public static function commit(): bool
    {
        return self::connection()->commit();
    }

    public static function rollBack(): bool
    {
        $pdo = self::connection();
        return $pdo->inTransaction() ? $pdo->rollBack() : false;
    }

    public static function lastInsertId(): int
    {
        return (int) self::connection()->lastInsertId();
    }

    /**
     * Memeriksa status koneksi database tanpa membocorkan kredensial.
     *
     * @return array{connected: bool, message: string}
     */
    public static function checkConnection(): array
    {
        try {
            $stmt = self::query('SELECT 1 AS ok');
            $row = $stmt->fetch();
            $ok = isset($row['ok']) && (int) $row['ok'] === 1;

            return [
                'connected' => $ok,
                'message' => $ok ? 'connected' : 'unexpected_response',
            ];
        } catch (\Throwable $e) {
            Logger::error('Healthcheck database gagal', ['message' => $e->getMessage()]);
            return [
                'connected' => false,
                'message' => 'connection_failed',
            ];
        }
    }
}
