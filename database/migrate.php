<?php

declare(strict_types=1);

/**
 * CLI Migration Runner untuk UndangKu.
 * Jalankan: php database/migrate.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden: CLI only.');
}

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'App.php';

use Core\App;
use Core\Database;

App::boot(dirname(__DIR__));

$migrationsDir = __DIR__ . DIRECTORY_SEPARATOR . 'migrations';
$files = glob($migrationsDir . DIRECTORY_SEPARATOR . '*.sql');
if ($files === false) {
    fwrite(STDERR, "Gagal membaca folder migrasi.\n");
    exit(1);
}
sort($files);

$pdo = Database::connection();

// Pastikan tabel schema_migrations tersedia sebelum mengecek histori migrasi
$pdo->exec(
    'CREATE TABLE IF NOT EXISTS `schema_migrations` (
        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        `migration` VARCHAR(191) NOT NULL,
        `executed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uq_schema_migrations_name` (`migration`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;'
);

$executedStmt = $pdo->query('SELECT migration FROM schema_migrations');
$executed = $executedStmt !== false ? $executedStmt->fetchAll(PDO::FETCH_COLUMN) : [];
$executedMap = array_flip(is_array($executed) ? $executed : []);

$appliedCount = 0;

foreach ($files as $file) {
    $name = basename($file);
    if (isset($executedMap[$name])) {
        echo "[SKIP] {$name}\n";
        continue;
    }

    $sql = file_get_contents($file);
    if ($sql === false) {
        fwrite(STDERR, "Gagal membaca file migrasi: {$name}\n");
        exit(1);
    }

    // Pisahkan statement SQL dengan aman per titik koma di akhir baris
    $statements = preg_split('/;\s*(?:\r?\n|$)/', $sql);
    if ($statements === false) {
        fwrite(STDERR, "Gagal mem-parse file migrasi: {$name}\n");
        exit(1);
    }

    foreach ($statements as $statement) {
        // Hapus baris komentar sebelum memeriksa apakah statement kosong
        $lines = array_filter(
            explode("\n", $statement),
            static fn (string $line): bool => !str_starts_with(trim($line), '--')
        );
        $cleanSql = trim(implode("\n", $lines));
        if ($cleanSql === '') {
            continue;
        }
        $pdo->exec($cleanSql);
    }

    $insert = $pdo->prepare('INSERT INTO schema_migrations (migration) VALUES (:migration)');
    $insert->execute(['migration' => $name]);

    echo "[OK]   {$name}\n";
    $appliedCount++;
}

echo "Migrasi selesai. Total diterapkan: {$appliedCount}\n";
