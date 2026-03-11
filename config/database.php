<?php
declare(strict_types=1);

/**
 * Database Configuration
 *
 * WARNING: このシステムはWordPressとは完全に分離されています。
 * WordPressのDB設定やwp-config.phpを絶対に使用しないでください。
 */

return [
    'driver' => 'mysql',
    'host' => $_ENV['DB_HOST'] ?? 'localhost',
    'port' => $_ENV['DB_PORT'] ?? '3306',
    'database' => $_ENV['DB_DATABASE'] ?? 'rsv_database',
    'username' => $_ENV['DB_USERNAME'] ?? 'rsv_user',
    'password' => $_ENV['DB_PASSWORD'] ?? '',
    'charset' => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
    'prefix' => 'rsv_',  // WordPress と衝突しない独自プレフィックス
];
