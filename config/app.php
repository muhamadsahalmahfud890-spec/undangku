<?php

declare(strict_types=1);

use Core\Env;

return [
    'name' => (string) Env::get('APP_NAME', 'UndangKu'),
    'env' => (string) Env::get('APP_ENV', 'production'),
    'debug' => (bool) Env::get('APP_DEBUG', false),
    'url' => rtrim((string) Env::get('APP_URL', ''), '/'),
    'timezone' => (string) Env::get('APP_TIMEZONE', 'Asia/Jakarta'),
    'default_lang' => (string) Env::get('APP_DEFAULT_LANG', 'id'),
    'supported_langs' => ['id', 'en'],
    'session' => [
        'name' => (string) Env::get('SESSION_NAME', 'undangku_session'),
        'lifetime' => (int) Env::get('SESSION_LIFETIME', 7200),
    ],
];
