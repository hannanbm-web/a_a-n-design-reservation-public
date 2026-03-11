<?php
/**
 * 初期データ投入スクリプト
 *
 * Usage:
 *   php seed.php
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

try {
    $dsn = "mysql:host={$config['host']};port={$config['port']};dbname={$config['database']};charset={$config['charset']}";
    $pdo = new PDO($dsn, $config['username'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    $adminPasswordPlain = $_ENV['SEED_ADMIN_PASSWORD'] ?? '';
    $clientPasswordPlain = $_ENV['SEED_CLIENT_PASSWORD'] ?? '';

    if ($adminPasswordPlain === '' || $clientPasswordPlain === '') {
        fwrite(STDERR, "SEED_ADMIN_PASSWORD and SEED_CLIENT_PASSWORD must be set in .env for seeding.\n");
        exit(1);
    }

    echo "Connected to database: {$config['database']}\n\n";

    // 管理者ユーザーの作成
    echo "Creating admin user...\n";

    $adminEmail = 'admin@example.com';
    $adminPassword = password_hash($adminPasswordPlain, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("SELECT id FROM rsv_users WHERE email = ?");
    $stmt->execute([$adminEmail]);

    if ($stmt->fetch()) {
        echo "  Admin user already exists.\n";
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO rsv_users (email, password, name, company_name, role, is_active)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $adminEmail,
            $adminPassword,
            '管理者',
            '株式会社サンプル',
            'admin',
            1
        ]);
        echo "  \033[32mAdmin user created: {$adminEmail}\033[0m\n";
        echo "  Initial password: .env の SEED_ADMIN_PASSWORD を使用\n";
    }

    // テスト用工務店ユーザーの作成
    echo "\nCreating test client user...\n";

    $clientEmail = 'client@example.com';
    $clientPassword = password_hash($clientPasswordPlain, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("SELECT id FROM rsv_users WHERE email = ?");
    $stmt->execute([$clientEmail]);

    if ($stmt->fetch()) {
        echo "  Client user already exists.\n";
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO rsv_users (email, password, name, company_name, phone, role, is_active)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $clientEmail,
            $clientPassword,
            '田中 太郎',
            '株式会社サンプル工務店',
            '06-1234-5678',
            'client',
            1
        ]);
        echo "  \033[32mClient user created: {$clientEmail}\033[0m\n";
        echo "  Initial password: .env の SEED_CLIENT_PASSWORD を使用\n";
    }

    echo "\n\033[32mSeeding completed!\033[0m\n";

} catch (PDOException $e) {
    echo "\033[31mError: " . $e->getMessage() . "\033[0m\n";
    exit(1);
}
