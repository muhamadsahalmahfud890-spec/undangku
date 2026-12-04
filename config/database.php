<?php

declare(strict_types=1);

use Core\Env;

return [
    'driver' => 'mysql',
    'host' => (string) Env::get('DB_HOST', '127.0.0.1'),
    'port' => (int) Env::get('DB_PORT', 3306),
    'name' => (string) Env::get('DB_NAME', ''),
    'user' => (string) Env::get('DB_USER', ''),
    'pass' => (string) Env::get('DB_PASS', ''),
    'charset' => (string) Env::get('DB_CHARSET', 'utf8mb4'),
    'options' => [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ],
];
