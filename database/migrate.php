<?php
/**
 * マイグレーション実行スクリプト
 *
 * Usage:
 *   php migrate.php           # 未実行のマイグレーションを実行
 *   php migrate.php --fresh   # 全テーブルを削除して再作成
 *   php migrate.php --status  # マイグレーション状態を表示
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Forbidden\n");
}

require_once __DIR__ . '/../vendor/autoload.php';

// 環境変数読み込み
if (file_exists(__DIR__ . '/../.env')) {
    $dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
    $dotenv->load();
}

// DB設定
$config = [
    'host' => $_ENV['DB_HOST'] ?? 'localhost',
    'port' => $_ENV['DB_PORT'] ?? '3306',
    'database' => $_ENV['DB_DATABASE'] ?? '',
    'username' => $_ENV['DB_USERNAME'] ?? '',
    'password' => $_ENV['DB_PASSWORD'] ?? '',
    'charset' => 'utf8mb4',
];

// 引数解析
$fresh = in_array('--fresh', $argv);
$status = in_array('--status', $argv);

try {
    $dsn = "mysql:host={$config['host']};port={$config['port']};dbname={$config['database']};charset={$config['charset']}";
    $pdo = new PDO($dsn, $config['username'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    echo "Connected to database: {$config['database']}\n\n";

    // --fresh: 全テーブル削除
    if ($fresh) {
        echo "Dropping all tables...\n";
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($tables as $table) {
            if (strpos($table, 'rsv_') === 0) {
                $pdo->exec("DROP TABLE IF EXISTS `{$table}`");
                echo "  Dropped: {$table}\n";
            }
        }
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        echo "\n";
    }

    // マイグレーションテーブル作成
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS rsv_migrations (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            migration VARCHAR(255) NOT NULL,
            executed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_migration (migration)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // 実行済みマイグレーション取得
    $executed = $pdo->query("SELECT migration FROM rsv_migrations")->fetchAll(PDO::FETCH_COLUMN);

    // --status: 状態表示
    if ($status) {
        echo "Migration Status:\n";
        echo str_repeat('-', 60) . "\n";

        $files = glob(__DIR__ . '/migrations/*.sql');
        sort($files);

        foreach ($files as $file) {
            $name = basename($file);
            $isExecuted = in_array($name, $executed);
            $statusText = $isExecuted ? "\033[32m[DONE]\033[0m" : "\033[33m[PENDING]\033[0m";
            echo "  {$statusText} {$name}\n";
        }
        exit(0);
    }

    // マイグレーション実行
    $files = glob(__DIR__ . '/migrations/*.sql');
    sort($files);

    $count = 0;
    foreach ($files as $file) {
        $name = basename($file);

        // マイグレーションテーブル自体は既に作成済みなのでスキップ
        if ($name === '005_create_migrations_table.sql') {
            continue;
        }

        if (in_array($name, $executed)) {
            continue;
        }

        echo "Running: {$name}\n";

        $sql = file_get_contents($file);

        // 複数のステートメントを分割して実行
        $statements = array_filter(
            array_map('trim', explode(';', $sql)),
            fn($s) => !empty($s) && strpos($s, '--') !== 0
        );

        foreach ($statements as $statement) {
            if (!empty($statement)) {
                $pdo->exec($statement);
            }
        }

        // 実行記録
        $pdo->prepare("INSERT INTO rsv_migrations (migration) VALUES (?)")->execute([$name]);

        echo "  \033[32mDone\033[0m\n";
        $count++;
    }

    if ($count === 0) {
        echo "Nothing to migrate.\n";
    } else {
        echo "\n{$count} migration(s) executed successfully.\n";
    }

} catch (PDOException $e) {
    echo "\033[31mError: " . $e->getMessage() . "\033[0m\n";
    exit(1);
}
