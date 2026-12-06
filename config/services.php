<?php

declare(strict_types=1);

use Core\Env;

/**
 * Konfigurasi layanan eksternal.
 * Seluruh nilai sensitif wajib berasal dari file .env.
 */
return [
    'mail' => [
        'host' => (string) Env::get('MAIL_HOST', ''),
        'port' => (int) Env::get('MAIL_PORT', 587),
        'username' => (string) Env::get('MAIL_USERNAME', ''),
        'password' => (string) Env::get('MAIL_PASSWORD', ''),
        'encryption' => (string) Env::get('MAIL_ENCRYPTION', 'tls'),
        'from_address' => (string) Env::get('MAIL_FROM_ADDRESS', ''),
        'from_name' => (string) Env::get('MAIL_FROM_NAME', 'UndangKu'),
    ],
    'google_oauth' => [
        'client_id' => (string) Env::get('GOOGLE_CLIENT_ID', ''),
        'client_secret' => (string) Env::get('GOOGLE_CLIENT_SECRET', ''),
        'redirect_uri' => (string) Env::get('GOOGLE_REDIRECT_URI', ''),
    ],
    'google_translate' => [
        'api_key' => (string) Env::get('GOOGLE_TRANSLATE_API_KEY', ''),
        'project_id' => (string) Env::get('GOOGLE_CLOUD_PROJECT_ID', ''),
    ],
    'gcs' => [
        'bucket' => (string) Env::get('GCS_BUCKET', ''),
        'key_file_path' => (string) Env::get('GCS_KEY_FILE_PATH', ''),
    ],
    'recaptcha' => [
        'site_key' => (string) Env::get('RECAPTCHA_SITE_KEY', ''),
        'secret_key' => (string) Env::get('RECAPTCHA_SECRET_KEY', ''),
    ],
    'pusher' => [
        'app_id' => (string) Env::get('PUSHER_APP_ID', ''),
        'key' => (string) Env::get('PUSHER_KEY', ''),
        'secret' => (string) Env::get('PUSHER_SECRET', ''),
        'cluster' => (string) Env::get('PUSHER_CLUSTER', 'ap1'),
    ],
];
