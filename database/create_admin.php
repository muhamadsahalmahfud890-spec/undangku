<?php

declare(strict_types=1);

require_once __DIR__ . '/../core/App.php';

use Core\App;
use Core\Database;

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Script ini hanya dapat dijalankan melalui CLI.\n");
    exit(1);
}

App::boot(dirname(__DIR__));

$name = trim((string) ($argv[1] ?? ''));
$email = strtolower(trim((string) ($argv[2] ?? '')));
$password = (string) ($argv[3] ?? '');

if ($name === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($password) < 8) {
    fwrite(STDERR, "Penggunaan: php database/create_admin.php \"Nama Admin\" \"admin@domain.com\" \"PasswordMin8Karakter\"\n");
    exit(1);
}

$existing = Database::query('SELECT id FROM admins WHERE email = :email LIMIT 1', ['email' => $email])->fetch();
if (is_array($existing)) {
    fwrite(STDERR, "Gagal: Admin dengan email {$email} sudah terdaftar.\n");
    exit(1);
}

$hash = password_hash($password, PASSWORD_DEFAULT);
Database::query(
    "INSERT INTO admins (name, email, password_hash, is_active, created_at, updated_at)
     VALUES (:name, :email, :hash, 1, NOW(), NOW())",
    ['name' => $name, 'email' => $email, 'hash' => $hash]
);

$id = (int) Database::connection()->lastInsertId();
echo "Admin berhasil dibuat (ID={$id}, Email={$email}).\n";
