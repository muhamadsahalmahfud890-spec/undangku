<?php

declare(strict_types=1);

return [
    'meta' => [
        'title' => 'UndangKu — Digital Wedding Invitation Platform',
        'description' => 'Modern, elegant, and professional digital wedding invitation ordering platform.',
    ],
    'nav' => [
        'home' => 'Home',
        'architecture' => 'Architecture',
        'status' => 'System Status',
        'health' => 'Health Check',
    ],
    'hero' => [
        'badge' => 'Phase 1 • Core Foundation Active',
        'title' => 'Elegant & Structured Digital Wedding Invitations',
        'subtitle' => 'The platform foundation built with PHP Native, MySQL PDO, and modular architecture is ready for upcoming ordering features.',
        'cta_primary' => 'Check Connection Status',
        'cta_secondary' => 'Test 404 Page',
    ],
    'cards' => [
        'title' => 'Phase 1 Foundation Readiness',
        'subtitle' => 'All core application layers are modularly separated and ready for the next development phases.',
        'items' => [
            [
                'label' => 'Clean Routing & Lightweight MVC',
                'desc' => 'Clean URL dispatching via public/index.php front controller separating controllers, models, and views.',
            ],
            [
                'label' => 'Security & Environment',
                'desc' => 'Sensitive settings isolated in .env with .htaccess rules protecting internal directories and uploads.',
            ],
            [
                'label' => 'MySQL PDO Connection',
                'desc' => 'Centralized database connectivity using PDO with prepared statements and safe error handling.',
            ],
            [
                'label' => 'Responsive & Bilingual UI',
                'desc' => 'Modern minimalist interface adaptive across desktop, tablet, and mobile with ID & EN support.',
            ],
        ],
    ],
    'system' => [
        'title' => 'Local Infrastructure Status',
        'env_label' => 'Environment',
        'php_label' => 'PHP Version',
        'db_label' => 'MySQL Connection',
        'db_ok' => 'Connected',
        'db_fail' => 'Disconnected',
        'lang_label' => 'Active Language',
    ],
    'errors' => [
        '404_code' => '404',
        '404_title' => 'Page Not Found',
        '404_desc' => 'Sorry, the page you are looking for is unavailable or has been moved.',
        '500_code' => '500',
        '500_title' => 'Internal Server Error',
        '500_desc' => 'Sorry, an internal system error occurred while processing your request. Please try again shortly.',
        'back_home' => 'Back to Home',
    ],
    'footer' => [
        'copyright' => 'UndangKu. Phase 1 Foundation — PHP Native & MySQL.',
    ],
];
