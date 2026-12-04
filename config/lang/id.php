<?php

declare(strict_types=1);

return [
    'meta' => [
        'title' => 'UndangKu — Platform Undangan Pernikahan Digital',
        'description' => 'Platform pemesanan undangan pernikahan digital yang modern, elegan, dan profesional.',
    ],
    'nav' => [
        'home' => 'Beranda',
        'architecture' => 'Arsitektur',
        'status' => 'Status Sistem',
        'health' => 'Cek Kesehatan',
    ],
    'hero' => [
        'badge' => 'Tahap 1 • Fondasi Sistem Aktif',
        'title' => 'Undangan Pernikahan Digital yang Elegan & Terstruktur',
        'subtitle' => 'Fondasi platform berbasis PHP Native, MySQL PDO, dan arsitektur modular telah siap untuk pengembangan fitur pemesanan undangan digital.',
        'cta_primary' => 'Periksa Status Koneksi',
        'cta_secondary' => 'Uji Halaman 404',
    ],
    'cards' => [
        'title' => 'Kesiapan Fondasi Tahap 1',
        'subtitle' => 'Seluruh lapisan inti aplikasi telah dipisahkan secara modular dan siap dikembangkan pada tahap berikutnya.',
        'items' => [
            [
                'label' => 'Routing & MVC Ringan',
                'desc' => 'Pemetaan URL bersih melalui front controller public/index.php dengan pemisahan controller, model, dan view.',
            ],
            [
                'label' => 'Keamanan & Environment',
                'desc' => 'Konfigurasi sensitif terisolasi di .env serta proteksi .htaccess terhadap direktori internal dan uploads.',
            ],
            [
                'label' => 'Koneksi MySQL PDO',
                'desc' => 'Koneksi database terpusat menggunakan PDO dengan prepared statements dan penanganan error yang aman.',
            ],
            [
                'label' => 'Desain Responsif & Bilingual',
                'desc' => 'Antarmuka modern minimalis yang adaptif di desktop, tablet, dan smartphone dengan dukungan ID & EN.',
            ],
        ],
    ],
    'system' => [
        'title' => 'Status Infrastruktur Lokal',
        'env_label' => 'Environment',
        'php_label' => 'Versi PHP',
        'db_label' => 'Koneksi MySQL',
        'db_ok' => 'Terhubung',
        'db_fail' => 'Belum Terhubung',
        'lang_label' => 'Bahasa Aktif',
    ],
    'errors' => [
        '404_code' => '404',
        '404_title' => 'Halaman Tidak Ditemukan',
        '404_desc' => 'Maaf, halaman yang Anda cari tidak tersedia atau telah dipindahkan.',
        '500_code' => '500',
        '500_title' => 'Terjadi Kesalahan Server',
        '500_desc' => 'Maaf, sistem mengalami kendala internal saat memproses permintaan Anda. Silakan coba beberapa saat lagi.',
        'back_home' => 'Kembali ke Beranda',
    ],
    'footer' => [
        'copyright' => 'UndangKu. Fondasi Tahap 1 — PHP Native & MySQL.',
    ],
];
