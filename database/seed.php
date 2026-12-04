<?php

declare(strict_types=1);

/**
 * CLI Seeder Runner untuk data dummy pengembangan & pengujian.
 * Jalankan: php database/seed.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden: CLI only.');
}

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'App.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'seeders' . DIRECTORY_SEPARATOR . 'DummyDataSeeder.php';

use Core\App;
use Database\Seeders\DummyDataSeeder;

App::boot(dirname(__DIR__));

$seeder = new DummyDataSeeder();
$seeder->run();

echo "DummyDataSeeder berhasil dijalankan.\n";
