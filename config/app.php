<?php
declare(strict_types=1);

/**
 * Application Configuration
 */

return [
    'name' => $_ENV['APP_NAME'] ?? 'Reservation System',
    'env' => $_ENV['APP_ENV'] ?? 'production',
    'debug' => ($_ENV['APP_DEBUG'] ?? 'false') === 'true',
    'url' => $_ENV['APP_URL'] ?? 'https://example.com/reservation',
    'key' => $_ENV['APP_KEY'] ?? '',

    'upload' => [
        'max_size' => (int) ($_ENV['UPLOAD_MAX_SIZE'] ?? 10485760), // 10MB
        'allowed_types' => explode(',', $_ENV['UPLOAD_ALLOWED_TYPES'] ?? 'pdf,jpg,jpeg,png,gif,doc,docx,xls,xlsx'),
        'path' => APP_ROOT . '/uploads',
    ],

    'session' => [
        'name' => $_ENV['SESSION_NAME'] ?? 'RSV_SESSION_ID',
        'lifetime' => (int) ($_ENV['SESSION_LIFETIME'] ?? 120),
    ],
];
