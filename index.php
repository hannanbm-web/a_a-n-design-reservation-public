<?php
/**
 * 建物完了検査予約システム - エントリーポイント
 */

// エラーレポート
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

define('APP_ROOT', __DIR__);

// パス設定
$siteUrl = '/a-n-design.co.jp';
$themeUrl = $siteUrl . '/wp-content/themes/a-n-design';
$reservationUrl = $siteUrl . '/reservation';

// セッション開始
session_name('RSV_SESSION_ID');
session_start();

// CSRFトークン
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

function getAppUrl() {
    static $appUrl = null;
    if ($appUrl !== null) {
        return $appUrl;
    }

    $appUrl = 'https://example.com/reservation';
    $envFile = APP_ROOT . '/.env';
    if (!file_exists($envFile)) {
        return $appUrl;
    }

    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (strpos($line, '=') === false || strpos($line, '#') === 0) {
            continue;
        }

        list($key, $value) = explode('=', $line, 2);
        if (trim($key) === 'APP_URL') {
            $appUrl = rtrim(trim($value), '/');
            break;
        }
    }

    return $appUrl;
}

// データベース接続
function getDb() {
    static $pdo = null;
    if ($pdo === null) {
        // .envファイルから読み込み、なければデフォルト値
        $envFile = APP_ROOT . '/.env';
        $config = [
            'host' => 'localhost',
            'database' => '',
            'username' => '',
            'password' => '',
        ];

        if (file_exists($envFile)) {
            $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
                    list($key, $value) = explode('=', $line, 2);
                    $key = trim($key);
                    $value = trim($value);
                    if ($key === 'DB_HOST') $config['host'] = $value;
                    if ($key === 'DB_DATABASE') $config['database'] = $value;
                    if ($key === 'DB_USERNAME') $config['username'] = $value;
                    if ($key === 'DB_PASSWORD') $config['password'] = $value;
                }
            }
        }

        try {
            $pdo = new PDO(
                "mysql:host={$config['host']};dbname={$config['database']};charset=utf8mb4",
                $config['username'],
                $config['password'],
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
            );
        } catch (PDOException $e) {
            error_log("Database connection failed: " . $e->getMessage());
            die("システムエラーが発生しました。");
        }
    }
    return $pdo;
}

// 認証チェック
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function getCurrentUser() {
    if (!isLoggedIn()) return null;
    $pdo = getDb();
    $stmt = $pdo->prepare("SELECT * FROM rsv_users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

function requireLogin($reservationUrl) {
    if (!isLoggedIn()) {
        header("Location: {$reservationUrl}/login");
        exit;
    }
}

function requireAdmin($reservationUrl) {
    $user = getCurrentUser();
    if (!$user || $user['role'] !== 'admin') {
        header("Location: {$reservationUrl}/login");
        exit;
    }
}

// CSRF検証
function verifyCsrf() {
    $token = $_POST['csrf_token'] ?? '';
    return hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

// ルーティング
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$basePath = '/a-n-design.co.jp/reservation';
$path = str_replace($basePath, '', parse_url($requestUri, PHP_URL_PATH));
$path = rtrim($path, '/') ?: '/';
$method = $_SERVER['REQUEST_METHOD'];

// 検査種類取得
function getInspectionTypes() {
    $pdo = getDb();
    return $pdo->query("SELECT * FROM rsv_inspection_types WHERE is_active = 1 ORDER BY sort_order")->fetchAll();
}

// 予約一覧取得
function getReservations($userId = null, $limit = 10) {
    $pdo = getDb();
    $sql = "SELECT r.*, it.name as inspection_type_name, u.company_name
            FROM rsv_reservations r
            LEFT JOIN rsv_inspection_types it ON r.inspection_type_id = it.id
            LEFT JOIN rsv_users u ON r.user_id = u.id";
    if ($userId) {
        $sql .= " WHERE r.user_id = ?";
        $sql .= " ORDER BY r.created_at DESC LIMIT {$limit}";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$userId]);
    } else {
        $sql .= " ORDER BY r.created_at DESC LIMIT {$limit}";
        $stmt = $pdo->query($sql);
    }
    return $stmt->fetchAll();
}

// ステータス統計
function getStats($userId = null) {
    $pdo = getDb();
    $sql = "SELECT status, COUNT(*) as count FROM rsv_reservations";
    if ($userId) {
        $sql .= " WHERE user_id = ?";
        $sql .= " GROUP BY status";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$userId]);
    } else {
        $sql .= " GROUP BY status";
        $stmt = $pdo->query($sql);
    }
    $results = $stmt->fetchAll();
    $stats = ['pending' => 0, 'arranged' => 0, 'confirmed' => 0, 'completed' => 0, 'done' => 0];
    foreach ($results as $row) {
        $stats[$row['status']] = $row['count'];
    }
    return $stats;
}

// ステータスラベル取得
function getStatusLabel($status) {
    $labels = [
        'pending' => '申請中',
        'arranged' => '役所手配済',
        'confirmed' => '日時確定',
        'completed' => '検査済',
        'done' => '完了',
    ];
    return $labels[$status] ?? $status;
}

// 管理者メールアドレス取得
function getAdminEmails() {
    $pdo = getDb();
    $stmt = $pdo->query("SELECT email FROM rsv_users WHERE role = 'admin'");
    return array_column($stmt->fetchAll(), 'email');
}

// SMTP設定
function getSmtpConfig() {
    // .envファイルから読み込み
    $envFile = APP_ROOT . '/.env';
    $config = [
        'host' => '',
        'port' => 587,
        'username' => '',
        'password' => '',
        'from_email' => '',
        'from_name' => '検査予約システム',
    ];

    if (file_exists($envFile)) {
        $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
                list($key, $value) = explode('=', $line, 2);
                $key = trim($key);
                $value = trim($value);
                if ($key === 'MAIL_HOST') $config['host'] = $value;
                if ($key === 'MAIL_PORT') $config['port'] = (int)$value;
                if ($key === 'MAIL_USERNAME') $config['username'] = $value;
                if ($key === 'MAIL_PASSWORD') $config['password'] = $value;
                if ($key === 'MAIL_FROM_ADDRESS') $config['from_email'] = $value;
                if ($key === 'MAIL_FROM_NAME') $config['from_name'] = $value;
            }
        }
    }

    return $config;
}

// SMTP送信
function sendNotificationEmail($to, $subject, $body) {
    if (empty($to)) {
        return false;
    }

    $config = getSmtpConfig();

    // SMTP接続
    $socket = @fsockopen($config['host'], $config['port'], $errno, $errstr, 30);
    if (!$socket) {
        error_log("SMTP connection failed: $errstr ($errno)");
        return false;
    }

    // タイムアウト設定
    stream_set_timeout($socket, 30);

    // SMTP通信ヘルパー
    $getResponse = function() use ($socket) {
        $response = '';
        while ($line = fgets($socket, 515)) {
            $response .= $line;
            if (substr($line, 3, 1) == ' ') break;
        }
        return $response;
    };

    $sendCommand = function($cmd) use ($socket, $getResponse) {
        fputs($socket, $cmd . "\r\n");
        return $getResponse();
    };

    try {
        // 接続応答
        $getResponse();

        // EHLO
        $sendCommand("EHLO " . gethostname());

        // STARTTLS
        $response = $sendCommand("STARTTLS");
        if (strpos($response, '220') === false) {
            throw new Exception("STARTTLS failed: $response");
        }

        // TLS有効化
        stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);

        // 再度EHLO
        $sendCommand("EHLO " . gethostname());

        // 認証
        $sendCommand("AUTH LOGIN");
        $sendCommand(base64_encode($config['username']));
        $response = $sendCommand(base64_encode($config['password']));
        if (strpos($response, '235') === false) {
            throw new Exception("AUTH failed: $response");
        }

        // 送信元
        $response = $sendCommand("MAIL FROM:<{$config['from_email']}>");
        if (strpos($response, '250') === false) {
            throw new Exception("MAIL FROM failed: $response");
        }

        // 送信先
        $response = $sendCommand("RCPT TO:<{$to}>");
        if (strpos($response, '250') === false) {
            throw new Exception("RCPT TO failed: $response");
        }

        // データ送信開始
        $response = $sendCommand("DATA");
        if (strpos($response, '354') === false) {
            throw new Exception("DATA failed: $response");
        }

        // メールヘッダとボディ
        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $encodedFromName = '=?UTF-8?B?' . base64_encode($config['from_name']) . '?=';

        $message = "From: {$encodedFromName} <{$config['from_email']}>\r\n";
        $message .= "To: {$to}\r\n";
        $message .= "Subject: {$encodedSubject}\r\n";
        $message .= "MIME-Version: 1.0\r\n";
        $message .= "Content-Type: text/plain; charset=UTF-8\r\n";
        $message .= "Content-Transfer-Encoding: base64\r\n";
        $message .= "\r\n";
        $message .= chunk_split(base64_encode($body));
        $message .= "\r\n.";

        $response = $sendCommand($message);
        if (strpos($response, '250') === false) {
            throw new Exception("Message send failed: $response");
        }

        // 終了
        $sendCommand("QUIT");
        fclose($socket);

        return true;

    } catch (Exception $e) {
        error_log("SMTP Error: " . $e->getMessage());
        @fclose($socket);
        return false;
    }
}

// ステータス変更通知送信
// $excludeEmail: この宛先への送信を除外（変更者自身）
// $updaterType: 'admin' または 'client'
// $attachments: アップロードされたファイル名の配列
function sendStatusChangeNotification($reservationId, $oldStatus, $newStatus, $excludeEmail = null, $updaterType = 'admin', $comment = '', $attachments = []) {
    $pdo = getDb();

    // 予約情報取得
    $stmt = $pdo->prepare("
        SELECT r.*, it.name as inspection_type_name, u.company_name, u.name as user_name
        FROM rsv_reservations r
        LEFT JOIN rsv_inspection_types it ON r.inspection_type_id = it.id
        LEFT JOIN rsv_users u ON r.user_id = u.id
        WHERE r.id = ?
    ");
    $stmt->execute([$reservationId]);
    $reservation = $stmt->fetch();

    if (!$reservation) {
        return false;
    }

    $siteUrl = getAppUrl();

    // ステータス変更パターンに応じたメール文面を決定
    $openingMessage = "検査予約の受付をいたしました。"; // デフォルト（pending → arranged など）

    if ($oldStatus === 'arranged' && $newStatus === 'confirmed') {
        // 役所手配済 → 日時確定
        $openingMessage = "検査予約の日時をご連絡いたします。";
    } elseif ($oldStatus === 'confirmed' && $newStatus === 'completed') {
        // 日時確定 → 検査済
        if (!empty($comment)) {
            // コメントあり = 是正・訂正あり
            $openingMessage = "現場検査後 訂正・是正があります。ご確認ください。";
        } else {
            // コメントなし = 検査済証発行
            $openingMessage = "検査済証が発行されました。";
        }
    }

    // メール本文作成
    $body = "{$openingMessage}\n\n";
    $body .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    $body .= "【予約情報】\n";
    $body .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    $body .= "予約番号: #{$reservation['id']}\n";
    $body .= "物件名: {$reservation['property_name']}\n";
    $body .= "物件住所: {$reservation['property_address']}\n";
    $body .= "検査種類: {$reservation['inspection_type_name']}\n";
    $body .= "\n";
    $body .= "【ステータス変更】\n";
    $body .= getStatusLabel($oldStatus) . " → " . getStatusLabel($newStatus) . "\n";

    // 日時確定の場合は確定日時を表示
    if ($newStatus === 'confirmed' && $reservation['confirmed_date']) {
        $body .= "\n【確定日時】\n";
        $body .= date('Y年m月d日', strtotime($reservation['confirmed_date']));
        if ($reservation['confirmed_time']) {
            $body .= " {$reservation['confirmed_time']}";
        }
        $body .= "\n";
    }

    $body .= "\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    $body .= "詳細はこちらからご確認ください:\n";
    // 管理者向けは管理画面リンク、クライアント向けはクライアント画面リンク
    $body .= "{$siteUrl}/client/reservations/{$reservation['id']}\n";

    // 検査済・日時確定以外の場合は検査予定日時を表示
    if ($newStatus !== 'completed' && $newStatus !== 'confirmed') {
        $body .= "\n";
        $body .= "【検査予定日時】\n";
        $body .= date('Y年m月d日', strtotime($reservation['preferred_date_1'])) . "\n";
        $body .= "※時間については確定次第ご連絡いたします。\n";
    }

    $body .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    $body .= "\n※このメールは自動送信されています。\n";
    $body .= "検査予約システム\n";

    // 管理者向けメール本文（管理画面リンク）
    $adminBody = str_replace(
        "{$siteUrl}/client/reservations/{$reservation['id']}",
        "{$siteUrl}/admin/reservations/{$reservation['id']}",
        $body
    );

    $subject = "【検査予約】ステータス変更: {$reservation['property_name']} - " . getStatusLabel($newStatus);

    // 送信先リスト作成
    $clientRecipients = [];
    $adminRecipients = [];

    // 1. 予約に設定された通知先メール（3件対応）
    $notifyEmails = array_filter([
        $reservation['notification_email'] ?? null,
        $reservation['notification_email_2'] ?? null,
        $reservation['notification_email_3'] ?? null
    ]);
    foreach ($notifyEmails as $email) {
        $clientRecipients[] = $email;
    }

    // 2. 全管理者
    $adminEmails = getAdminEmails();
    foreach ($adminEmails as $email) {
        $adminRecipients[] = $email;
    }

    // 重複排除
    $clientRecipients = array_unique($clientRecipients);
    $adminRecipients = array_unique($adminRecipients);

    // 変更者自身を除外
    if ($excludeEmail) {
        $clientRecipients = array_filter($clientRecipients, function($e) use ($excludeEmail) {
            return strtolower($e) !== strtolower($excludeEmail);
        });
        $adminRecipients = array_filter($adminRecipients, function($e) use ($excludeEmail) {
            return strtolower($e) !== strtolower($excludeEmail);
        });
    }

    // 送信
    $successCount = 0;

    // クライアント向け通知先に送信
    foreach ($clientRecipients as $email) {
        if (sendNotificationEmail($email, $subject, $body)) {
            $successCount++;
        }
    }

    // 管理者に送信（管理者向けリンク付き）
    foreach ($adminRecipients as $email) {
        if (sendNotificationEmail($email, $subject, $adminBody)) {
            $successCount++;
        }
    }

    return $successCount > 0;
}

// ========== ルーティング処理 ==========

// POST: ログイン処理
if ($method === 'POST' && $path === '/login') {
    if (!verifyCsrf()) {
        $error = '不正なリクエストです';
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            $error = 'メールアドレスとパスワードを入力してください';
        } else {
            $pdo = getDb();
            $stmt = $pdo->prepare("SELECT * FROM rsv_users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                // ログイン成功
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_role'] = $user['role'];

                // 最終ログイン更新
                $stmt = $pdo->prepare("UPDATE rsv_users SET last_login_at = NOW() WHERE id = ?");
                $stmt->execute([$user['id']]);

                // リダイレクト
                if ($user['role'] === 'admin') {
                    header("Location: {$reservationUrl}/admin/dashboard");
                } else {
                    header("Location: {$reservationUrl}/client/dashboard");
                }
                exit;
            } else {
                $error = 'メールアドレスまたはパスワードが正しくありません';
            }
        }
    }
    // エラー時はログインページを再表示
    include APP_ROOT . '/templates/auth/login.php';
    exit;
}

// POST: ログアウト
if ($method === 'POST' && $path === '/logout') {
    session_destroy();
    header("Location: {$reservationUrl}/login");
    exit;
}

// GET: ログアウト（簡易対応）
if ($method === 'GET' && $path === '/logout') {
    session_destroy();
    header("Location: {$reservationUrl}/login");
    exit;
}

// POST: 予約ステータス更新（管理者）
if ($method === 'POST' && preg_match('#^/admin/reservations/(\d+)/update$#', $path, $matches)) {
    requireAdmin($reservationUrl);

    if (!verifyCsrf()) {
        $_SESSION['errors'] = ['不正なリクエストです'];
        header("Location: {$reservationUrl}/admin/reservations/{$matches[1]}");
        exit;
    }

    $reservationId = (int)$matches[1];
    $status = $_POST['status'] ?? '';
    $confirmedDate = $_POST['confirmed_date'] ?? null;
    $confirmedTime = $_POST['confirmed_time'] ?? null;
    $statusComment = trim($_POST['status_comment'] ?? '');

    // バリデーション
    $validStatuses = ['pending', 'arranged', 'confirmed', 'completed', 'done'];
    if (!in_array($status, $validStatuses)) {
        $_SESSION['errors'] = ['無効なステータスです'];
        header("Location: {$reservationUrl}/admin/reservations/{$reservationId}");
        exit;
    }

    // 日時確定ステータスの場合は日時必須
    if ($status === 'confirmed' && empty($confirmedDate)) {
        $_SESSION['errors'] = ['日時確定ステータスの場合は確定日を入力してください'];
        header("Location: {$reservationUrl}/admin/reservations/{$reservationId}");
        exit;
    }

    // 更新前のステータスを取得
    $pdo = getDb();
    $stmt = $pdo->prepare("SELECT status FROM rsv_reservations WHERE id = ?");
    $stmt->execute([$reservationId]);
    $oldReservation = $stmt->fetch();
    $oldStatus = $oldReservation ? $oldReservation['status'] : null;

    // 更新実行
    $stmt = $pdo->prepare("
        UPDATE rsv_reservations
        SET status = ?,
            confirmed_date = ?,
            confirmed_time = ?,
            updated_at = NOW()
        WHERE id = ?
    ");
    $stmt->execute([
        $status,
        $confirmedDate ?: null,
        $confirmedTime ?: null,
        $reservationId
    ]);

    // コメントがあれば保存
    $user = getCurrentUser();
    if (!empty($statusComment)) {
        // コメントテーブルが存在しない場合は作成
        try {
            $pdo->query("SELECT 1 FROM rsv_comments LIMIT 1");
        } catch (PDOException $e) {
            $pdo->exec("
                CREATE TABLE rsv_comments (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    reservation_id INT UNSIGNED NOT NULL,
                    user_id INT UNSIGNED NOT NULL,
                    comment TEXT NOT NULL,
                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    INDEX idx_reservation_id (reservation_id),
                    INDEX idx_created_at (created_at)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }
        $stmt = $pdo->prepare("INSERT INTO rsv_comments (reservation_id, user_id, comment, context, status_at_post, created_at) VALUES (?, ?, ?, 'status_update', ?, NOW())");
        $stmt->execute([$reservationId, $user['id'], $statusComment, $status]);
    }

    // 複数ファイルアップロード処理
    $uploadedFiles = [];
    if (!empty($_FILES['status_attachments']['name'][0])) {
        $uploadDir = APP_ROOT . '/uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $allowedTypes = ['application/pdf', 'image/jpeg', 'image/png', 'image/gif',
                         'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                         'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];
        $maxSize = 10 * 1024 * 1024;

        foreach ($_FILES['status_attachments']['name'] as $index => $originalName) {
            if ($_FILES['status_attachments']['error'][$index] !== UPLOAD_ERR_OK) continue;
            if (empty($originalName)) continue;

            $tmpName = $_FILES['status_attachments']['tmp_name'][$index];
            $fileSize = $_FILES['status_attachments']['size'][$index];
            $mimeType = $_FILES['status_attachments']['type'][$index];

            if ($fileSize > $maxSize) continue;
            if (!in_array($mimeType, $allowedTypes)) continue;

            $ext = pathinfo($originalName, PATHINFO_EXTENSION);
            $storedName = 'rsv_' . $reservationId . '_' . uniqid() . '.' . $ext;

            if (move_uploaded_file($tmpName, $uploadDir . $storedName)) {
                $stmt = $pdo->prepare("
                    INSERT INTO rsv_attachments (reservation_id, original_name, stored_name, mime_type, file_size, upload_context, uploaded_by, status_at_post)
                    VALUES (?, ?, ?, ?, ?, 'status_update', ?, ?)
                ");
                $stmt->execute([$reservationId, $originalName, $storedName, $mimeType, $fileSize, $user['id'], $status]);
                $uploadedFiles[] = ['original' => $originalName, 'stored' => $storedName];
            }
        }
    }

    // メール通知処理（ステータス変更時は常に送信、変更者自身は除外）
    $notificationSent = false;
    if ($oldStatus !== $status) {
        $notificationSent = sendStatusChangeNotification($reservationId, $oldStatus, $status, $user['email'], 'admin', $statusComment, $uploadedFiles);
    }

    $_SESSION['message'] = 'ステータスを更新しました' . ($notificationSent ? '（通知メールを送信しました）' : '');
    header("Location: {$reservationUrl}/admin/reservations/{$reservationId}");
    exit;
}

// GET: 予約削除URLへの直接アクセスをリダイレクト
if ($method === 'GET' && preg_match('#^/admin/reservations/(\d+)/delete$#', $path, $matches)) {
    header("Location: {$reservationUrl}/admin/dashboard");
    exit;
}

// POST: 予約削除（管理者のみ）
if ($method === 'POST' && preg_match('#^/admin/reservations/(\d+)/delete$#', $path, $matches)) {
    requireAdmin($reservationUrl);

    if (!verifyCsrf()) {
        $_SESSION['errors'] = ['不正なリクエストです'];
        header("Location: {$reservationUrl}/admin/reservations/{$matches[1]}");
        exit;
    }

    $reservationId = (int)$matches[1];
    $pdo = getDb();

    // 添付ファイルを削除
    $stmt = $pdo->prepare("SELECT stored_name FROM rsv_attachments WHERE reservation_id = ?");
    $stmt->execute([$reservationId]);
    $attachments = $stmt->fetchAll();

    foreach ($attachments as $file) {
        $filepath = APP_ROOT . '/uploads/' . $file['stored_name'];
        if (file_exists($filepath)) {
            @unlink($filepath);
        }
    }

    // 添付ファイルレコード削除
    $stmt = $pdo->prepare("DELETE FROM rsv_attachments WHERE reservation_id = ?");
    $stmt->execute([$reservationId]);

    // 予約削除
    $stmt = $pdo->prepare("DELETE FROM rsv_reservations WHERE id = ?");
    $stmt->execute([$reservationId]);

    $_SESSION['message'] = '予約を削除しました';
    header("Location: {$reservationUrl}/admin/dashboard");
    exit;
}

// POST: 予約作成
if ($method === 'POST' && $path === '/client/reservations') {
    requireLogin($reservationUrl);

    if (!verifyCsrf()) {
        $_SESSION['errors'] = ['不正なリクエストです'];
        header("Location: {$reservationUrl}/client/reservations/create");
        exit;
    }

    // 重複送信チェック（5秒以内の再送信を防止）
    $lastSubmit = $_SESSION['last_reservation_submit'] ?? 0;
    if (time() - $lastSubmit < 5) {
        $_SESSION['message'] = '予約は既に送信されています';
        header("Location: {$reservationUrl}/client/dashboard");
        exit;
    }

    $user = getCurrentUser();
    $errors = [];

    // バリデーション
    $contactPerson = trim($_POST['contact_person'] ?? '');
    $inspectionTypeId = $_POST['inspection_type_id'] ?? '';
    $propertyName = trim($_POST['property_name'] ?? '');
    $preferredDate1 = $_POST['preferred_date_1'] ?? '';
    $preferredDate2 = $_POST['preferred_date_2'] ?? '';
    $notes = trim($_POST['notes'] ?? '');
    $notificationEmail = trim($_POST['notification_email'] ?? '');
    $notificationEmail2 = trim($_POST['notification_email_2'] ?? '');
    $notificationEmail3 = trim($_POST['notification_email_3'] ?? '');

    // 瑕疵保険
    $warrantyInsurance = $_POST['warranty_insurance'] ?? null;
    $warrantyType = $_POST['warranty_type'] ?? null;
    $warrantyDetail1 = '';
    $warrantyDetail2 = '';

    // warranty_typeに応じて詳細を取得
    if ($warrantyType === 'mamorisumahi') {
        $warrantyDetail1 = trim($_POST['warranty_detail_mamorisumahi'] ?? '');
    } elseif ($warrantyType === 'jio') {
        $warrantyDetail1 = trim($_POST['warranty_detail_jio'] ?? '');
    } elseif ($warrantyType === 'other') {
        $warrantyDetail1 = trim($_POST['warranty_detail_1'] ?? '');
        $warrantyDetail2 = trim($_POST['warranty_detail_2'] ?? '');
    }

    // 担当者が空欄の場合はログインユーザー名を設定
    if (empty($contactPerson)) {
        $contactPerson = $user['name'];
    }

    // メール形式チェック
    if (!empty($notificationEmail) && !filter_var($notificationEmail, FILTER_VALIDATE_EMAIL)) {
        $errors[] = '通知先メール①の形式が正しくありません';
    }
    if (!empty($notificationEmail2) && !filter_var($notificationEmail2, FILTER_VALIDATE_EMAIL)) {
        $errors[] = '通知先メール②の形式が正しくありません';
    }
    if (!empty($notificationEmail3) && !filter_var($notificationEmail3, FILTER_VALIDATE_EMAIL)) {
        $errors[] = '通知先メール③の形式が正しくありません';
    }

    if (empty($inspectionTypeId)) $errors[] = '検査種類を選択してください';
    if (empty($propertyName)) $errors[] = '物件名称を入力してください';
    if (empty($preferredDate1)) $errors[] = '第1希望日を入力してください';

    if (!empty($errors)) {
        $_SESSION['errors'] = $errors;
        $_SESSION['old'] = $_POST;
        header("Location: {$reservationUrl}/client/reservations/create");
        exit;
    }

    // 保存
    $pdo = getDb();
    $stmt = $pdo->prepare("
        INSERT INTO rsv_reservations
        (user_id, inspection_type_id, contact_person, property_name, preferred_date_1, preferred_date_2, notes, warranty_insurance, warranty_type, warranty_detail_1, warranty_detail_2, notification_email, notification_email_2, notification_email_3, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')
    ");
    $stmt->execute([
        $user['id'],
        $inspectionTypeId,
        $contactPerson,
        $propertyName,
        $preferredDate1,
        $preferredDate2 ?: null,
        $notes ?: null,
        $warrantyInsurance ?: null,
        $warrantyType ?: null,
        $warrantyDetail1 ?: null,
        $warrantyDetail2 ?: null,
        $notificationEmail ?: null,
        $notificationEmail2 ?: null,
        $notificationEmail3 ?: null
    ]);

    $reservationId = $pdo->lastInsertId();

    // ファイルアップロード処理
    if (!empty($_FILES['attachments']['name'][0])) {
        $uploadDir = APP_ROOT . '/uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $allowedTypes = ['application/pdf', 'image/jpeg', 'image/png', 'image/gif',
                         'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                         'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];
        $maxSize = 10 * 1024 * 1024; // 10MB

        foreach ($_FILES['attachments']['name'] as $index => $originalName) {
            if ($_FILES['attachments']['error'][$index] !== UPLOAD_ERR_OK) continue;
            if (empty($originalName)) continue;

            $tmpName = $_FILES['attachments']['tmp_name'][$index];
            $fileSize = $_FILES['attachments']['size'][$index];
            $mimeType = $_FILES['attachments']['type'][$index];

            // バリデーション
            if ($fileSize > $maxSize) continue;
            if (!in_array($mimeType, $allowedTypes)) continue;

            // ファイル名生成
            $ext = pathinfo($originalName, PATHINFO_EXTENSION);
            $storedName = 'rsv_' . $reservationId . '_' . uniqid() . '.' . $ext;

            // 保存
            if (move_uploaded_file($tmpName, $uploadDir . $storedName)) {
                $stmt = $pdo->prepare("
                    INSERT INTO rsv_attachments (reservation_id, original_name, stored_name, mime_type, file_size, upload_context, uploaded_by, status_at_post)
                    VALUES (?, ?, ?, ?, ?, 'reservation', ?, 'pending')
                ");
                $stmt->execute([$reservationId, $originalName, $storedName, $mimeType, $fileSize, $user['id']]);
            }
        }
    }

    // ===== メール通知送信 =====
    // 予約情報取得
    $stmt = $pdo->prepare("SELECT r.*, it.name as inspection_type_name FROM rsv_reservations r LEFT JOIN rsv_inspection_types it ON r.inspection_type_id = it.id WHERE r.id = ?");
    $stmt->execute([$reservationId]);
    $reservation = $stmt->fetch();

    // 添付ファイルを取得
    $stmt = $pdo->prepare("SELECT original_name, stored_name FROM rsv_attachments WHERE reservation_id = ?");
    $stmt->execute([$reservationId]);
    $attachments = $stmt->fetchAll();
    $attachmentCount = count($attachments);

    $siteUrl = getAppUrl();

    // 希望日のフォーマット
    $formatDate = function($dateStr) {
        if (empty($dateStr)) return '';
        $date = new DateTime($dateStr);
        return $date->format('Y年m月d日');
    };

    // 共通メール本文作成
    $body = "検査予約の受付をいたしました。\n\n";
    $body .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    $body .= "【予約情報】\n";
    $body .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    $body .= "予約番号: #{$reservationId}\n";
    $body .= "物件名: {$propertyName}\n";
    $body .= "検査種類: " . ($reservation['inspection_type_name'] ?? '') . "\n\n";

    $body .= "【検査予定日時】\n";
    $body .= "第1希望: {$formatDate($preferredDate1)}\n";
    if ($preferredDate2) {
        $body .= "第2希望: {$formatDate($preferredDate2)}\n";
    }
    $body .= "※時間については確定次第ご連絡いたします。\n";

    // 瑕疵保険情報
    if ($warrantyInsurance) {
        $body .= "\n【瑕疵保険申込】\n";
        if ($warrantyInsurance === 'yes') {
            $body .= "申込: あり\n";
            if ($warrantyType === 'mamorisumahi') {
                $body .= "保険種類: まもりすまい\n";
                if ($warrantyDetail1) {
                    $body .= "詳細: {$warrantyDetail1}\n";
                }
            } elseif ($warrantyType === 'jio') {
                $body .= "保険種類: JIO\n";
                if ($warrantyDetail1) {
                    $body .= "詳細: {$warrantyDetail1}\n";
                }
            } elseif ($warrantyType === 'other') {
                $body .= "保険種類: その他\n";
                if ($warrantyDetail1) {
                    $body .= "詳細1: {$warrantyDetail1}\n";
                }
                if ($warrantyDetail2) {
                    $body .= "詳細2: {$warrantyDetail2}\n";
                }
            }
        } else {
            $body .= "申込: なし\n";
        }
    }

    if ($notes) {
        $body .= "\n【備考】\n";
        $body .= "{$notes}\n";
    }

    if ($attachmentCount > 0) {
        $body .= "\n【添付ファイル】\n";
        foreach ($attachments as $attachment) {
            $body .= "- {$attachment['original_name']}\n";
            $body .= "  {$siteUrl}/uploads/{$attachment['stored_name']}\n";
        }
    }

    $body .= "\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";

    // 管理者向けメール本文
    $adminBody = $body;
    $adminBody .= "詳細はこちらからご確認ください:\n";
    $adminBody .= "{$siteUrl}/admin/reservations/{$reservationId}\n";
    $adminBody .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";
    $adminBody .= "※このメールは自動送信されています。\n";
    $adminBody .= "検査予約システム\n";

    // クライアント向けメール本文
    $clientBody = $body;
    $clientBody .= "詳細はこちらからご確認ください:\n";
    $clientBody .= "{$siteUrl}/client/reservations/{$reservationId}\n";
    $clientBody .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";
    $clientBody .= "※このメールは自動送信されています。\n";
    $clientBody .= "検査予約システム\n";

    // 管理者へ通知
    $adminEmails = getAdminEmails();
    foreach ($adminEmails as $adminEmail) {
        sendNotificationEmail($adminEmail, "【検査予約】新規申請: {$propertyName}", $adminBody);
    }

    // 通知先メールへ送信（クライアント向け）
    $notifyEmails = array_filter([$notificationEmail, $notificationEmail2, $notificationEmail3]);
    foreach ($notifyEmails as $email) {
        sendNotificationEmail($email, "【検査予約】申請受付: {$propertyName}", $clientBody);
    }

    // CSRFトークンを再生成（ブラウザの戻るボタン対策）
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    // 最終送信時刻を記録（重複防止）
    $_SESSION['last_reservation_submit'] = time();

    $_SESSION['message'] = '予約申請が完了しました';
    header("Location: {$reservationUrl}/client/dashboard");
    exit;
}

// ========== 画面表示 ==========

// ログインページ
if ($path === '/' || $path === '/login') {
    if (isLoggedIn()) {
        $user = getCurrentUser();
        if ($user['role'] === 'admin') {
            header("Location: {$reservationUrl}/admin/dashboard");
        } else {
            header("Location: {$reservationUrl}/client/dashboard");
        }
        exit;
    }
    $error = $error ?? null;
    $email = $_POST['email'] ?? '';
    include APP_ROOT . '/templates/auth/login.php';
    exit;
}

// 工務店ダッシュボード
if ($path === '/client/dashboard') {
    requireLogin($reservationUrl);
    $user = getCurrentUser();

    // 管理者は管理者ダッシュボードへリダイレクト
    if ($user['role'] === 'admin') {
        header("Location: {$reservationUrl}/admin/dashboard");
        exit;
    }

    $pdo = getDb();

    // 複数会社グループ情報取得
    $companyIds = array_filter([
        $user['company_id'] ?? null,
        $user['company_id_2'] ?? null,
        $user['company_id_3'] ?? null
    ]);

    $companyGroups = []; // [{id, name}]
    foreach ($companyIds as $cid) {
        $stmt = $pdo->prepare("SELECT id, name FROM rsv_companies WHERE id = ?");
        $stmt->execute([$cid]);
        $company = $stmt->fetch();
        if ($company) {
            $companyGroups[] = $company;
        }
    }

    $hasCompanyGroups = !empty($companyGroups);

    // 後方互換用
    $companyId = $user['company_id'] ?? null;
    $companyName = $companyGroups[0]['name'] ?? null;

    // 現在のカレンダータブ
    $calendarTab = $_GET['tab'] ?? 'personal';

    // 統計取得（個人）
    $personalStats = getStats($user['id']);

    // 統計取得（全グループ）
    $allGroupsStats = ['pending' => 0, 'arranged' => 0, 'confirmed' => 0, 'completed' => 0, 'done' => 0];
    if ($hasCompanyGroups) {
        $placeholders = implode(',', array_fill(0, count($companyIds), '?'));
        $sql = "SELECT r.status, COUNT(*) as count
                FROM rsv_reservations r
                INNER JOIN rsv_users u ON r.user_id = u.id
                WHERE u.company_id IN ($placeholders)
                   OR u.company_id_2 IN ($placeholders)
                   OR u.company_id_3 IN ($placeholders)
                GROUP BY r.status";
        $stmt = $pdo->prepare($sql);
        $params = array_merge($companyIds, $companyIds, $companyIds);
        $stmt->execute($params);
        $results = $stmt->fetchAll();
        foreach ($results as $row) {
            $allGroupsStats[$row['status']] = $row['count'];
        }
    }

    // 各グループの統計
    $groupStats = [];
    foreach ($companyGroups as $group) {
        $groupStats[$group['id']] = ['pending' => 0, 'arranged' => 0, 'confirmed' => 0, 'completed' => 0, 'done' => 0];
        $sql = "SELECT r.status, COUNT(*) as count
                FROM rsv_reservations r
                INNER JOIN rsv_users u ON r.user_id = u.id
                WHERE u.company_id = ? OR u.company_id_2 = ? OR u.company_id_3 = ?
                GROUP BY r.status";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$group['id'], $group['id'], $group['id']]);
        $results = $stmt->fetchAll();
        foreach ($results as $row) {
            $groupStats[$group['id']][$row['status']] = $row['count'];
        }
    }

    // ===== 個人の予約 =====
    $sql = "SELECT r.*, it.name as inspection_type_name, u.name as user_name
            FROM rsv_reservations r
            LEFT JOIN rsv_inspection_types it ON r.inspection_type_id = it.id
            LEFT JOIN rsv_users u ON r.user_id = u.id
            WHERE r.user_id = ?
            ORDER BY r.created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user['id']]);
    $personalReservations = $stmt->fetchAll();

    // 個人カレンダー用イベント
    $personalEvents = [];
    foreach ($personalReservations as $r) {
        $date = $r['confirmed_date'] ?? $r['preferred_date_1'];
        $personalEvents[] = [
            'id' => $r['id'],
            'title' => $r['property_name'],
            'start' => $date,
            'extendedProps' => ['status' => $r['status'], 'userName' => $r['user_name']],
        ];
    }

    // ===== 全グループの予約 =====
    $allGroupsReservations = [];
    $allGroupsEvents = [];
    if ($hasCompanyGroups) {
        $placeholders = implode(',', array_fill(0, count($companyIds), '?'));
        $sql = "SELECT DISTINCT r.*, it.name as inspection_type_name, u.name as user_name
                FROM rsv_reservations r
                LEFT JOIN rsv_inspection_types it ON r.inspection_type_id = it.id
                LEFT JOIN rsv_users u ON r.user_id = u.id
                WHERE u.company_id IN ($placeholders)
                   OR u.company_id_2 IN ($placeholders)
                   OR u.company_id_3 IN ($placeholders)
                ORDER BY r.created_at DESC";
        $stmt = $pdo->prepare($sql);
        $params = array_merge($companyIds, $companyIds, $companyIds);
        $stmt->execute($params);
        $allGroupsReservations = $stmt->fetchAll();

        foreach ($allGroupsReservations as $r) {
            $date = $r['confirmed_date'] ?? $r['preferred_date_1'];
            $allGroupsEvents[] = [
                'id' => $r['id'],
                'title' => $r['property_name'] . ' (' . ($r['user_name'] ?? '不明') . ')',
                'start' => $date,
                'extendedProps' => ['status' => $r['status'], 'userName' => $r['user_name']],
            ];
        }
    }

    // ===== 各グループの予約 =====
    $groupReservations = [];
    $groupEvents = [];
    foreach ($companyGroups as $group) {
        $sql = "SELECT r.*, it.name as inspection_type_name, u.name as user_name
                FROM rsv_reservations r
                LEFT JOIN rsv_inspection_types it ON r.inspection_type_id = it.id
                LEFT JOIN rsv_users u ON r.user_id = u.id
                WHERE u.company_id = ? OR u.company_id_2 = ? OR u.company_id_3 = ?
                ORDER BY r.created_at DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$group['id'], $group['id'], $group['id']]);
        $groupReservations[$group['id']] = $stmt->fetchAll();

        $groupEvents[$group['id']] = [];
        foreach ($groupReservations[$group['id']] as $r) {
            $date = $r['confirmed_date'] ?? $r['preferred_date_1'];
            $groupEvents[$group['id']][] = [
                'id' => $r['id'],
                'title' => $r['property_name'] . ' (' . ($r['user_name'] ?? '不明') . ')',
                'start' => $date,
                'extendedProps' => ['status' => $r['status'], 'userName' => $r['user_name']],
            ];
        }
    }

    // 現在のタブに応じてデータ設定
    if ($calendarTab === 'personal') {
        $reservations = $personalReservations;
        $calendarEvents = $personalEvents;
        $stats = $personalStats;
    } elseif ($calendarTab === 'all_groups' && $hasCompanyGroups) {
        $reservations = $allGroupsReservations;
        $calendarEvents = $allGroupsEvents;
        $stats = $allGroupsStats;
    } elseif (preg_match('/^group_(\d+)$/', $calendarTab, $m) && isset($groupReservations[(int)$m[1]])) {
        $groupId = (int)$m[1];
        $reservations = $groupReservations[$groupId];
        $calendarEvents = $groupEvents[$groupId];
        $stats = $groupStats[$groupId];
    } else {
        $reservations = $personalReservations;
        $calendarEvents = $personalEvents;
        $stats = $personalStats;
    }

    $totalCount = count($reservations);

    // ページネーション情報（クライアント側フィルタのため不使用）
    $pagination = [
        'current' => 1,
        'total' => 1,
        'perPage' => $totalCount,
        'totalCount' => $totalCount,
    ];

    $message = $_SESSION['message'] ?? null;
    unset($_SESSION['message']);
    include APP_ROOT . '/templates/client/dashboard.php';
    exit;
}

// 予約一覧（工務店）→ダッシュボードにリダイレクト
if ($path === '/client/reservations') {
    header("Location: {$reservationUrl}/client/dashboard");
    exit;
}

// POST: 予約ステータス更新（クライアント）
if ($method === 'POST' && preg_match('#^/client/reservations/(\d+)/update$#', $path, $matches)) {
    requireLogin($reservationUrl);

    if (!verifyCsrf()) {
        $_SESSION['message'] = '不正なリクエストです';
        header("Location: {$reservationUrl}/client/reservations/{$matches[1]}");
        exit;
    }

    $user = getCurrentUser();
    $reservationId = (int)$matches[1];
    $pdo = getDb();

    // 自分の予約かチェック（同じ会社グループの予約も可）
    $canEdit = false;
    $stmt = $pdo->prepare("
        SELECT r.*, u.company_id as owner_company_id, u.company_id_2 as owner_company_id_2, u.company_id_3 as owner_company_id_3
        FROM rsv_reservations r
        LEFT JOIN rsv_users u ON r.user_id = u.id
        WHERE r.id = ?
    ");
    $stmt->execute([$reservationId]);
    $reservation = $stmt->fetch();

    if (!$reservation) {
        $_SESSION['message'] = '予約が見つかりません';
        header("Location: {$reservationUrl}/client/dashboard");
        exit;
    }

    // 編集権限チェック
    if ($reservation['user_id'] == $user['id']) {
        $canEdit = true; // 自分の予約
    } elseif ($user['role'] === 'admin') {
        $canEdit = true; // システム管理者
    } else {
        // 会社グループが一致するか確認
        $userCompanyIds = array_filter([
            $user['company_id'] ?? null,
            $user['company_id_2'] ?? null,
            $user['company_id_3'] ?? null
        ]);
        $ownerCompanyIds = array_filter([
            $reservation['owner_company_id'] ?? null,
            $reservation['owner_company_id_2'] ?? null,
            $reservation['owner_company_id_3'] ?? null
        ]);
        // 共通する会社グループがあれば編集可能
        if (!empty(array_intersect($userCompanyIds, $ownerCompanyIds))) {
            $canEdit = true;
        }
    }

    if (!$canEdit) {
        $_SESSION['message'] = 'この予約を編集する権限がありません';
        header("Location: {$reservationUrl}/client/dashboard");
        exit;
    }

    $status = $_POST['status'] ?? '';
    $statusComment = trim($_POST['status_comment'] ?? '');
    $confirmedDate = $_POST['confirmed_date'] ?? null;
    $confirmedTime = $_POST['confirmed_time'] ?? null;
    $oldStatus = $reservation['status'];

    // バリデーション
    $validStatuses = ['pending', 'arranged', 'confirmed', 'completed', 'done'];
    if (!in_array($status, $validStatuses)) {
        $_SESSION['message'] = '無効なステータスです';
        header("Location: {$reservationUrl}/client/reservations/{$reservationId}");
        exit;
    }

    // 日時確定ステータスの場合は日時必須
    if ($status === 'confirmed' && empty($confirmedDate)) {
        $_SESSION['message'] = '日時確定ステータスの場合は確定日を入力してください';
        header("Location: {$reservationUrl}/client/reservations/{$reservationId}");
        exit;
    }

    // 更新実行
    $stmt = $pdo->prepare("UPDATE rsv_reservations SET status = ?, confirmed_date = ?, confirmed_time = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$status, $confirmedDate ?: null, $confirmedTime ?: null, $reservationId]);

    // コメントがあれば保存
    if (!empty($statusComment)) {
        // コメントテーブルが存在しない場合は作成
        try {
            $pdo->query("SELECT 1 FROM rsv_comments LIMIT 1");
        } catch (PDOException $e) {
            $pdo->exec("
                CREATE TABLE rsv_comments (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    reservation_id INT UNSIGNED NOT NULL,
                    user_id INT UNSIGNED NOT NULL,
                    comment TEXT NOT NULL,
                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    INDEX idx_reservation_id (reservation_id),
                    INDEX idx_created_at (created_at)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }
        $stmt = $pdo->prepare("INSERT INTO rsv_comments (reservation_id, user_id, comment, context, status_at_post, created_at) VALUES (?, ?, ?, 'status_update', ?, NOW())");
        $stmt->execute([$reservationId, $user['id'], $statusComment, $status]);
    }

    // 複数ファイルアップロード処理
    $uploadedFiles = [];
    if (!empty($_FILES['status_attachments']['name'][0])) {
        $uploadDir = APP_ROOT . '/uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $allowedTypes = ['application/pdf', 'image/jpeg', 'image/png', 'image/gif',
                         'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                         'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];
        $maxSize = 10 * 1024 * 1024;

        foreach ($_FILES['status_attachments']['name'] as $index => $originalName) {
            if ($_FILES['status_attachments']['error'][$index] !== UPLOAD_ERR_OK) continue;
            if (empty($originalName)) continue;

            $tmpName = $_FILES['status_attachments']['tmp_name'][$index];
            $fileSize = $_FILES['status_attachments']['size'][$index];
            $mimeType = $_FILES['status_attachments']['type'][$index];

            if ($fileSize > $maxSize) continue;
            if (!in_array($mimeType, $allowedTypes)) continue;

            $ext = pathinfo($originalName, PATHINFO_EXTENSION);
            $storedName = 'rsv_' . $reservationId . '_' . uniqid() . '.' . $ext;

            if (move_uploaded_file($tmpName, $uploadDir . $storedName)) {
                $stmt = $pdo->prepare("
                    INSERT INTO rsv_attachments (reservation_id, original_name, stored_name, mime_type, file_size, upload_context, uploaded_by, status_at_post)
                    VALUES (?, ?, ?, ?, ?, 'status_update', ?, ?)
                ");
                $stmt->execute([$reservationId, $originalName, $storedName, $mimeType, $fileSize, $user['id'], $status]);
                $uploadedFiles[] = ['original' => $originalName, 'stored' => $storedName];
            }
        }
    }

    // メール通知処理（ステータス変更時は常に送信、変更者自身は除外）
    $notificationSent = false;
    if ($oldStatus !== $status) {
        $notificationSent = sendStatusChangeNotification($reservationId, $oldStatus, $status, $user['email'], 'client', $statusComment, $uploadedFiles);
    }

    $_SESSION['message'] = 'ステータスを更新しました' . ($notificationSent ? '（通知メールを送信しました）' : '');
    header("Location: {$reservationUrl}/client/reservations/{$reservationId}");
    exit;
}

// POST: コメント・ファイル追加（統合エンドポイント）
if ($method === 'POST' && preg_match('#^/(client|admin)/reservations/(\d+)/activity$#', $path, $matches)) {
    requireLogin($reservationUrl);

    if (!verifyCsrf()) {
        $_SESSION['message'] = '不正なリクエストです';
        header("Location: {$reservationUrl}/{$matches[1]}/reservations/{$matches[2]}");
        exit;
    }

    $userType = $matches[1];
    $user = getCurrentUser();
    $reservationId = (int)$matches[2];
    $comment = trim($_POST['comment'] ?? '');

    // 複数ファイル対応（attachments[] または 旧形式 attachment）
    $hasFiles = !empty($_FILES['attachments']['name'][0]) || !empty($_FILES['attachment']['name']);

    // コメントもファイルもない場合
    if (empty($comment) && !$hasFiles) {
        $_SESSION['message'] = 'コメントまたはファイルを入力してください';
        header("Location: {$reservationUrl}/{$userType}/reservations/{$reservationId}");
        exit;
    }

    $pdo = getDb();

    // 予約の存在確認とアクセス権チェック
    $stmt = $pdo->prepare("
        SELECT r.*, u.company_id as owner_company_id
        FROM rsv_reservations r
        LEFT JOIN rsv_users u ON r.user_id = u.id
        WHERE r.id = ?
    ");
    $stmt->execute([$reservationId]);
    $reservation = $stmt->fetch();

    if (!$reservation) {
        $_SESSION['message'] = '予約が見つかりません';
        header("Location: {$reservationUrl}/{$userType}/dashboard");
        exit;
    }

    // アクセス権チェック（クライアントの場合）
    if ($userType === 'client' && $user['role'] !== 'admin') {
        $canAccess = ($reservation['user_id'] == $user['id']) ||
                     ($user['role'] === 'company_admin' && $user['company_id'] && $reservation['owner_company_id'] == $user['company_id']);
        if (!$canAccess) {
            $_SESSION['message'] = 'アクセス権限がありません';
            header("Location: {$reservationUrl}/client/dashboard");
            exit;
        }
    }

    $addedComment = false;
    $addedFiles = [];

    // コメントとファイル両方ある場合はbatch_idでグループ化
    $batchId = null;
    if (!empty($comment) || $hasFiles) {
        $batchId = sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,
            mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
        );
    }

    // コメント保存
    if (!empty($comment)) {
        $stmt = $pdo->prepare("INSERT INTO rsv_comments (reservation_id, user_id, comment, context, batch_id, status_at_post, created_at) VALUES (?, ?, ?, 'general', ?, ?, NOW())");
        $stmt->execute([$reservationId, $user['id'], $comment, $batchId, $reservation['status']]);
        $addedComment = true;
    }

    // 複数ファイルアップロード処理
    if ($hasFiles) {
        $uploadDir = APP_ROOT . '/uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $allowedTypes = ['application/pdf', 'image/jpeg', 'image/png', 'image/gif',
                         'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                         'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];
        $maxSize = 10 * 1024 * 1024;

        // 複数ファイル形式（attachments[]）または単一ファイル形式（attachment）を処理
        $files = [];
        if (!empty($_FILES['attachments']['name'][0])) {
            // 複数ファイル形式
            foreach ($_FILES['attachments']['name'] as $index => $name) {
                if (!empty($name)) {
                    $files[] = [
                        'name' => $name,
                        'tmp_name' => $_FILES['attachments']['tmp_name'][$index],
                        'size' => $_FILES['attachments']['size'][$index],
                        'type' => $_FILES['attachments']['type'][$index],
                        'error' => $_FILES['attachments']['error'][$index],
                    ];
                }
            }
        } elseif (!empty($_FILES['attachment']['name'])) {
            // 単一ファイル形式（後方互換）
            $files[] = [
                'name' => $_FILES['attachment']['name'],
                'tmp_name' => $_FILES['attachment']['tmp_name'],
                'size' => $_FILES['attachment']['size'],
                'type' => $_FILES['attachment']['type'],
                'error' => $_FILES['attachment']['error'],
            ];
        }

        foreach ($files as $file) {
            if ($file['error'] !== UPLOAD_ERR_OK) continue;

            $originalName = $file['name'];
            $tmpName = $file['tmp_name'];
            $fileSize = $file['size'];
            $mimeType = $file['type'];

            if ($fileSize > $maxSize) continue;
            if (!in_array($mimeType, $allowedTypes)) continue;

            $ext = pathinfo($originalName, PATHINFO_EXTENSION);
            $storedName = 'rsv_' . $reservationId . '_' . uniqid() . '.' . $ext;

            if (move_uploaded_file($tmpName, $uploadDir . $storedName)) {
                $stmt = $pdo->prepare("
                    INSERT INTO rsv_attachments (reservation_id, original_name, stored_name, mime_type, file_size, upload_context, uploaded_by, batch_id, status_at_post)
                    VALUES (?, ?, ?, ?, ?, 'general', ?, ?, ?)
                ");
                $stmt->execute([$reservationId, $originalName, $storedName, $mimeType, $fileSize, $user['id'], $batchId, $reservation['status']]);
                $addedFiles[] = [
                    'name' => $originalName,
                    'url' => getAppUrl() . "/uploads/{$storedName}"
                ];
            }
        }
    }

    $addedFile = count($addedFiles) > 0;

    // 通知メール送信
    $siteUrl = getAppUrl();
    $subject = "【検査予約】";
    if ($addedComment && $addedFile) {
        $subject .= "コメント・ファイル追加";
    } elseif ($addedComment) {
        $subject .= "コメント追加";
    } else {
        $subject .= "ファイル追加";
    }
    $subject .= ": {$reservation['property_name']}";

    $body = "予約に投稿がありました。\n\n";
    $body .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    $body .= "予約番号: #{$reservation['id']}\n";
    $body .= "物件名: {$reservation['property_name']}\n";
    $body .= "投稿者: {$user['name']}\n";
    $body .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

    if ($addedComment) {
        $body .= "【コメント】\n{$comment}\n\n";
    }
    if ($addedFile) {
        $body .= "【添付ファイル】\n";
        foreach ($addedFiles as $f) {
            $body .= "- {$f['name']}\n";
            $body .= "  {$f['url']}\n";
        }
        $body .= "\n";
    }

    if ($user['role'] === 'admin') {
        // 管理者が投稿 → 通知先メールに送信
        $body .= "詳細: {$siteUrl}/client/reservations/{$reservationId}\n";
        $notifyEmails = array_filter([
            $reservation['notification_email'] ?? null,
            $reservation['notification_email_2'] ?? null,
            $reservation['notification_email_3'] ?? null
        ]);
        foreach ($notifyEmails as $email) {
            if (strtolower($email) !== strtolower($user['email'])) {
                sendNotificationEmail($email, $subject, $body);
            }
        }
    } else {
        // クライアントが投稿 → 管理者に送信
        $body .= "詳細: {$siteUrl}/admin/reservations/{$reservationId}\n";
        $adminEmails = getAdminEmails();
        foreach ($adminEmails as $email) {
            sendNotificationEmail($email, $subject, $body);
        }
    }

    // 成功メッセージ
    $msg = '';
    if ($addedComment && $addedFile) {
        $msg = 'コメントとファイルを追加しました';
    } elseif ($addedComment) {
        $msg = 'コメントを追加しました';
    } else {
        $msg = 'ファイルを追加しました';
    }
    $_SESSION['message'] = $msg;
    header("Location: {$reservationUrl}/{$userType}/reservations/{$reservationId}");
    exit;
}

// POST: コメント追加（クライアント・管理者共通）- 後方互換用
if ($method === 'POST' && preg_match('#^/(client|admin)/reservations/(\d+)/comment$#', $path, $matches)) {
    requireLogin($reservationUrl);

    if (!verifyCsrf()) {
        $_SESSION['message'] = '不正なリクエストです';
        header("Location: {$reservationUrl}/{$matches[1]}/reservations/{$matches[2]}");
        exit;
    }

    $userType = $matches[1]; // 'client' or 'admin'
    $user = getCurrentUser();
    $reservationId = (int)$matches[2];
    $comment = trim($_POST['comment'] ?? '');

    if (empty($comment)) {
        $_SESSION['message'] = 'コメントを入力してください';
        header("Location: {$reservationUrl}/{$userType}/reservations/{$reservationId}");
        exit;
    }

    $pdo = getDb();

    // 予約の存在確認とアクセス権チェック
    $stmt = $pdo->prepare("
        SELECT r.*, u.company_id as owner_company_id
        FROM rsv_reservations r
        LEFT JOIN rsv_users u ON r.user_id = u.id
        WHERE r.id = ?
    ");
    $stmt->execute([$reservationId]);
    $reservation = $stmt->fetch();

    if (!$reservation) {
        $_SESSION['message'] = '予約が見つかりません';
        header("Location: {$reservationUrl}/{$userType}/dashboard");
        exit;
    }

    // アクセス権チェック（クライアントの場合）
    if ($userType === 'client' && $user['role'] !== 'admin') {
        $canAccess = ($reservation['user_id'] == $user['id']) ||
                     ($user['role'] === 'company_admin' && $user['company_id'] && $reservation['owner_company_id'] == $user['company_id']);
        if (!$canAccess) {
            $_SESSION['message'] = 'アクセス権限がありません';
            header("Location: {$reservationUrl}/client/dashboard");
            exit;
        }
    }

    // コメントテーブルが存在しない場合は作成
    try {
        $pdo->query("SELECT 1 FROM rsv_comments LIMIT 1");
    } catch (PDOException $e) {
        $pdo->exec("
            CREATE TABLE rsv_comments (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                reservation_id INT UNSIGNED NOT NULL,
                user_id INT UNSIGNED NOT NULL,
                comment TEXT NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_reservation_id (reservation_id),
                INDEX idx_created_at (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }

    // コメント保存
    $stmt = $pdo->prepare("INSERT INTO rsv_comments (reservation_id, user_id, comment, context, created_at) VALUES (?, ?, ?, 'general', NOW())");
    $stmt->execute([$reservationId, $user['id'], $comment]);

    // 通知メール送信
    $siteUrl = getAppUrl();
    $subject = "【検査予約】コメント追加: {$reservation['property_name']}";
    $body = "予約にコメントが追加されました。\n\n";
    $body .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    $body .= "予約番号: #{$reservation['id']}\n";
    $body .= "物件名: {$reservation['property_name']}\n";
    $body .= "投稿者: {$user['name']}\n";
    $body .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";
    $body .= "【コメント内容】\n{$comment}\n\n";
    $body .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";

    if ($user['role'] === 'admin') {
        // 管理者が投稿 → 通知先メールに送信
        $body .= "詳細: {$siteUrl}/client/reservations/{$reservationId}\n";
        $notifyEmails = array_filter([
            $reservation['notification_email'] ?? null,
            $reservation['notification_email_2'] ?? null,
            $reservation['notification_email_3'] ?? null
        ]);
        foreach ($notifyEmails as $email) {
            if (strtolower($email) !== strtolower($user['email'])) {
                sendNotificationEmail($email, $subject, $body);
            }
        }
    } else {
        // クライアントが投稿 → 管理者に送信
        $body .= "詳細: {$siteUrl}/admin/reservations/{$reservationId}\n";
        $adminEmails = getAdminEmails();
        foreach ($adminEmails as $email) {
            sendNotificationEmail($email, $subject, $body);
        }
    }

    $_SESSION['message'] = 'コメントを追加しました';
    header("Location: {$reservationUrl}/{$userType}/reservations/{$reservationId}");
    exit;
}

// POST: 追加ファイルアップロード（クライアント・管理者共通）
if ($method === 'POST' && preg_match('#^/(client|admin)/reservations/(\d+)/upload$#', $path, $matches)) {
    requireLogin($reservationUrl);

    if (!verifyCsrf()) {
        $_SESSION['message'] = '不正なリクエストです';
        header("Location: {$reservationUrl}/{$matches[1]}/reservations/{$matches[2]}");
        exit;
    }

    $userType = $matches[1];
    $user = getCurrentUser();
    $reservationId = (int)$matches[2];
    $pdo = getDb();

    // 予約の存在確認
    $stmt = $pdo->prepare("
        SELECT r.*, u.company_id as owner_company_id
        FROM rsv_reservations r
        LEFT JOIN rsv_users u ON r.user_id = u.id
        WHERE r.id = ?
    ");
    $stmt->execute([$reservationId]);
    $reservation = $stmt->fetch();

    if (!$reservation) {
        $_SESSION['message'] = '予約が見つかりません';
        header("Location: {$reservationUrl}/{$userType}/dashboard");
        exit;
    }

    // アクセス権チェック（クライアントの場合）
    if ($userType === 'client' && $user['role'] !== 'admin') {
        $canAccess = ($reservation['user_id'] == $user['id']) ||
                     ($user['role'] === 'company_admin' && $user['company_id'] && $reservation['owner_company_id'] == $user['company_id']);
        if (!$canAccess) {
            $_SESSION['message'] = 'アクセス権限がありません';
            header("Location: {$reservationUrl}/client/dashboard");
            exit;
        }
    }

    // ファイルアップロード処理
    if (empty($_FILES['attachment']['name'])) {
        $_SESSION['message'] = 'ファイルを選択してください';
        header("Location: {$reservationUrl}/{$userType}/reservations/{$reservationId}");
        exit;
    }

    $uploadDir = APP_ROOT . '/uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $allowedTypes = ['application/pdf', 'image/jpeg', 'image/png', 'image/gif',
                     'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                     'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];
    $maxSize = 10 * 1024 * 1024;

    $originalName = $_FILES['attachment']['name'];
    $tmpName = $_FILES['attachment']['tmp_name'];
    $fileSize = $_FILES['attachment']['size'];
    $mimeType = $_FILES['attachment']['type'];

    if ($fileSize > $maxSize) {
        $_SESSION['message'] = 'ファイルサイズは10MB以下にしてください';
        header("Location: {$reservationUrl}/{$userType}/reservations/{$reservationId}");
        exit;
    }

    if (!in_array($mimeType, $allowedTypes)) {
        $_SESSION['message'] = '許可されていないファイル形式です';
        header("Location: {$reservationUrl}/{$userType}/reservations/{$reservationId}");
        exit;
    }

    $ext = pathinfo($originalName, PATHINFO_EXTENSION);
    $storedName = 'rsv_' . $reservationId . '_' . uniqid() . '.' . $ext;

    if (move_uploaded_file($tmpName, $uploadDir . $storedName)) {
        $stmt = $pdo->prepare("
            INSERT INTO rsv_attachments (reservation_id, original_name, stored_name, mime_type, file_size, upload_context, uploaded_by)
            VALUES (?, ?, ?, ?, ?, 'general', ?)
        ");
        $stmt->execute([$reservationId, $originalName, $storedName, $mimeType, $fileSize, $user['id']]);

        // 通知メール送信
        $siteUrl = getAppUrl();
        $subject = "【検査予約】ファイル追加: {$reservation['property_name']}";
        $body = "予約にファイルが追加されました。\n\n";
        $body .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
        $body .= "予約番号: #{$reservation['id']}\n";
        $body .= "物件名: {$reservation['property_name']}\n";
        $body .= "投稿者: {$user['name']}\n";
        $body .= "ファイル名: {$originalName}\n";
        $body .= "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

        if ($user['role'] === 'admin') {
            // 管理者が追加 → 通知先メールに送信
            $body .= "詳細: {$siteUrl}/client/reservations/{$reservationId}\n";
            $notifyEmails = array_filter([
                $reservation['notification_email'] ?? null,
                $reservation['notification_email_2'] ?? null,
                $reservation['notification_email_3'] ?? null
            ]);
            foreach ($notifyEmails as $email) {
                if (strtolower($email) !== strtolower($user['email'])) {
                    sendNotificationEmail($email, $subject, $body);
                }
            }
        } else {
            // クライアントが追加 → 管理者に送信
            $body .= "詳細: {$siteUrl}/admin/reservations/{$reservationId}\n";
            $adminEmails = getAdminEmails();
            foreach ($adminEmails as $email) {
                sendNotificationEmail($email, $subject, $body);
            }
        }

        $_SESSION['message'] = 'ファイルをアップロードしました';
    } else {
        $_SESSION['message'] = 'ファイルのアップロードに失敗しました';
    }

    header("Location: {$reservationUrl}/{$userType}/reservations/{$reservationId}");
    exit;
}

// 予約詳細（クライアント）
if (preg_match('#^/client/reservations/(\d+)$#', $path, $matches)) {
    requireLogin($reservationUrl);
    $user = getCurrentUser();
    $reservationId = (int)$matches[1];

    $pdo = getDb();

    // 予約取得（権限チェックは後で行う）
    $stmt = $pdo->prepare("
        SELECT r.*, it.name as inspection_type_name, u.name as user_name, u.email as user_email, u.company_name,
               u.company_id as owner_company_id, u.company_id_2 as owner_company_id_2, u.company_id_3 as owner_company_id_3
        FROM rsv_reservations r
        LEFT JOIN rsv_inspection_types it ON r.inspection_type_id = it.id
        LEFT JOIN rsv_users u ON r.user_id = u.id
        WHERE r.id = ?
    ");
    $stmt->execute([$reservationId]);
    $reservation = $stmt->fetch();

    if (!$reservation) {
        http_response_code(404);
        echo "予約が見つかりません";
        exit;
    }

    // 閲覧権限チェック
    $canView = false;
    if ($user['role'] === 'admin') {
        $canView = true; // システム管理者は全て閲覧可能
    } elseif ($reservation['user_id'] == $user['id']) {
        $canView = true; // 自分の予約
    } else {
        // 会社グループが一致するか確認
        $userCompanyIds = array_filter([
            $user['company_id'] ?? null,
            $user['company_id_2'] ?? null,
            $user['company_id_3'] ?? null
        ]);
        $ownerCompanyIds = array_filter([
            $reservation['owner_company_id'] ?? null,
            $reservation['owner_company_id_2'] ?? null,
            $reservation['owner_company_id_3'] ?? null
        ]);
        // 共通する会社グループがあれば閲覧可能
        if (!empty(array_intersect($userCompanyIds, $ownerCompanyIds))) {
            $canView = true;
        }
    }

    if (!$canView) {
        http_response_code(404);
        echo "予約が見つかりません";
        exit;
    }

    // 添付ファイル取得（アップロード者情報を含む）
    $stmt = $pdo->prepare("
        SELECT a.*, u.name as uploader_name, u.role as uploader_role
        FROM rsv_attachments a
        LEFT JOIN rsv_users u ON a.uploaded_by = u.id
        WHERE a.reservation_id = ?
        ORDER BY a.created_at ASC
    ");
    $stmt->execute([$reservationId]);
    $attachments = $stmt->fetchAll();

    // コメント取得（テーブルが存在しない場合は空配列）
    $comments = [];
    try {
        $stmt = $pdo->prepare("
            SELECT c.*, u.name as user_name, u.role as user_role
            FROM rsv_comments c
            LEFT JOIN rsv_users u ON c.user_id = u.id
            WHERE c.reservation_id = ?
            ORDER BY c.created_at ASC
        ");
        $stmt->execute([$reservationId]);
        $comments = $stmt->fetchAll();
    } catch (PDOException $e) {
        // テーブルが存在しない場合は空配列のまま
    }

    $message = $_SESSION['message'] ?? null;
    unset($_SESSION['message']);

    include APP_ROOT . '/templates/client/reservation-detail.php';
    exit;
}

// 新規予約フォーム（管理者もアクセス可能）
if ($path === '/client/reservations/create') {
    requireLogin($reservationUrl);
    $user = getCurrentUser();
    $pdo = getDb();
    $inspectionTypes = getInspectionTypes();

    // 会社メンバー取得（通知先選択用）
    $companyMembers = [];
    $companyId = $user['company_id'] ?? null;
    if ($companyId) {
        $stmt = $pdo->prepare("SELECT id, name, email FROM rsv_users WHERE company_id = ? AND is_active = 1 ORDER BY name");
        $stmt->execute([$companyId]);
        $companyMembers = $stmt->fetchAll();
    }

    $old = $_SESSION['old'] ?? [];
    $errors = $_SESSION['errors'] ?? [];
    $message = $_SESSION['message'] ?? null;
    unset($_SESSION['old'], $_SESSION['errors'], $_SESSION['message']);
    include APP_ROOT . '/templates/client/create.php';
    exit;
}

// ========== クライアント プロフィール編集 ==========

// POST: プロフィール更新
if ($method === 'POST' && $path === '/client/profile/update') {
    requireLogin($reservationUrl);

    if (!verifyCsrf()) {
        $_SESSION['errors'] = ['不正なリクエストです'];
        header("Location: {$reservationUrl}/client/profile");
        exit;
    }

    $user = getCurrentUser();
    $errors = [];

    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';

    // バリデーション
    if (empty($name)) $errors[] = '名前を入力してください';
    if (empty($email)) $errors[] = 'メールアドレスを入力してください';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = '有効なメールアドレスを入力してください';

    // パスワードが入力された場合のみチェック
    if (!empty($password)) {
        if (strlen($password) < 8) $errors[] = 'パスワードは8文字以上で入力してください';
        if ($password !== $passwordConfirm) $errors[] = 'パスワードが一致しません';
    }

    // メール重複チェック（自分以外）
    if (empty($errors)) {
        $pdo = getDb();
        $stmt = $pdo->prepare("SELECT id FROM rsv_users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $user['id']]);
        if ($stmt->fetch()) {
            $errors[] = 'このメールアドレスは既に使用されています';
        }
    }

    if (!empty($errors)) {
        $_SESSION['errors'] = $errors;
        $_SESSION['old'] = $_POST;
        header("Location: {$reservationUrl}/client/profile");
        exit;
    }

    // 更新
    $pdo = getDb();
    if (!empty($password)) {
        $stmt = $pdo->prepare("
            UPDATE rsv_users
            SET name = ?, phone = ?, email = ?, password = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([
            $name,
            $phone ?: null,
            $email,
            password_hash($password, PASSWORD_DEFAULT),
            $user['id']
        ]);
    } else {
        $stmt = $pdo->prepare("
            UPDATE rsv_users
            SET name = ?, phone = ?, email = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([
            $name,
            $phone ?: null,
            $email,
            $user['id']
        ]);
    }

    $_SESSION['message'] = 'プロフィールを更新しました';
    header("Location: {$reservationUrl}/client/profile");
    exit;
}

// GET: プロフィール編集フォーム
if ($path === '/client/profile') {
    requireLogin($reservationUrl);
    $user = getCurrentUser();
    $profileUser = $user;

    $old = $_SESSION['old'] ?? [];
    $errors = $_SESSION['errors'] ?? [];
    $message = $_SESSION['message'] ?? null;
    unset($_SESSION['old'], $_SESSION['errors'], $_SESSION['message']);

    include APP_ROOT . '/templates/client/profile.php';
    exit;
}

// ========== 会社管理（管理者） ==========

// 会社一覧取得関数
function getCompanies() {
    $pdo = getDb();
    return $pdo->query("
        SELECT c.*, COUNT(u.id) as user_count
        FROM rsv_companies c
        LEFT JOIN rsv_users u ON c.id = u.company_id
        GROUP BY c.id
        ORDER BY c.id ASC
    ")->fetchAll();
}

// POST: 会社作成
if ($method === 'POST' && $path === '/admin/companies') {
    requireAdmin($reservationUrl);

    if (!verifyCsrf()) {
        $_SESSION['errors'] = ['不正なリクエストです'];
        header("Location: {$reservationUrl}/admin/companies/create");
        exit;
    }

    $errors = [];
    $name = trim($_POST['name'] ?? '');

    if (empty($name)) $errors[] = '会社名を入力してください';

    // 重複チェック
    if (empty($errors)) {
        $pdo = getDb();
        $stmt = $pdo->prepare("SELECT id FROM rsv_companies WHERE name = ?");
        $stmt->execute([$name]);
        if ($stmt->fetch()) {
            $errors[] = 'この会社名は既に登録されています';
        }
    }

    if (!empty($errors)) {
        $_SESSION['errors'] = $errors;
        $_SESSION['old'] = $_POST;
        header("Location: {$reservationUrl}/admin/companies/create");
        exit;
    }

    // 作成
    $pdo = getDb();
    $stmt = $pdo->prepare("INSERT INTO rsv_companies (name) VALUES (?)");
    $stmt->execute([$name]);

    $_SESSION['message'] = '会社を作成しました';
    header("Location: {$reservationUrl}/admin/companies");
    exit;
}

// 会社一覧
if ($path === '/admin/companies') {
    requireAdmin($reservationUrl);
    $user = getCurrentUser();

    $companies = getCompanies();

    $message = $_SESSION['message'] ?? null;
    unset($_SESSION['message']);

    include APP_ROOT . '/templates/admin/companies.php';
    exit;
}

// 会社新規作成フォーム
if ($path === '/admin/companies/create') {
    requireAdmin($reservationUrl);
    $user = getCurrentUser();

    $old = $_SESSION['old'] ?? [];
    $errors = $_SESSION['errors'] ?? [];
    unset($_SESSION['old'], $_SESSION['errors']);

    include APP_ROOT . '/templates/admin/company-form.php';
    exit;
}

// POST: 会社更新
if ($method === 'POST' && preg_match('#^/admin/companies/(\d+)/update$#', $path, $matches)) {
    requireAdmin($reservationUrl);

    if (!verifyCsrf()) {
        $_SESSION['errors'] = ['不正なリクエストです'];
        header("Location: {$reservationUrl}/admin/companies/{$matches[1]}/edit");
        exit;
    }

    $companyId = (int)$matches[1];
    $errors = [];
    $name = trim($_POST['name'] ?? '');

    if (empty($name)) $errors[] = '会社名を入力してください';

    // 重複チェック（自分以外）
    if (empty($errors)) {
        $pdo = getDb();
        $stmt = $pdo->prepare("SELECT id FROM rsv_companies WHERE name = ? AND id != ?");
        $stmt->execute([$name, $companyId]);
        if ($stmt->fetch()) {
            $errors[] = 'この会社名は既に登録されています';
        }
    }

    if (!empty($errors)) {
        $_SESSION['errors'] = $errors;
        $_SESSION['old'] = $_POST;
        header("Location: {$reservationUrl}/admin/companies/{$companyId}/edit");
        exit;
    }

    // 更新
    $pdo = getDb();
    $stmt = $pdo->prepare("UPDATE rsv_companies SET name = ? WHERE id = ?");
    $stmt->execute([$name, $companyId]);

    $_SESSION['message'] = '会社情報を更新しました';
    header("Location: {$reservationUrl}/admin/companies");
    exit;
}

// POST: 会社削除
if ($method === 'POST' && preg_match('#^/admin/companies/(\d+)/delete$#', $path, $matches)) {
    requireAdmin($reservationUrl);

    if (!verifyCsrf()) {
        header("Location: {$reservationUrl}/admin/companies");
        exit;
    }

    $companyId = (int)$matches[1];
    $pdo = getDb();

    // 所属ユーザーのcompany_idをNULLに
    $stmt = $pdo->prepare("UPDATE rsv_users SET company_id = NULL WHERE company_id = ?");
    $stmt->execute([$companyId]);

    // 会社削除
    $stmt = $pdo->prepare("DELETE FROM rsv_companies WHERE id = ?");
    $stmt->execute([$companyId]);

    $_SESSION['message'] = '会社を削除しました';
    header("Location: {$reservationUrl}/admin/companies");
    exit;
}

// 会社編集フォーム
if (preg_match('#^/admin/companies/(\d+)/edit$#', $path, $matches)) {
    requireAdmin($reservationUrl);
    $user = getCurrentUser();

    $companyId = (int)$matches[1];
    $pdo = getDb();

    $stmt = $pdo->prepare("SELECT * FROM rsv_companies WHERE id = ?");
    $stmt->execute([$companyId]);
    $editCompany = $stmt->fetch();

    if (!$editCompany) {
        http_response_code(404);
        echo "会社が見つかりません";
        exit;
    }

    // 所属ユーザー取得
    $stmt = $pdo->prepare("SELECT id, name, email, role FROM rsv_users WHERE company_id = ? ORDER BY role DESC, id ASC");
    $stmt->execute([$companyId]);
    $companyUsers = $stmt->fetchAll();

    $old = $_SESSION['old'] ?? [];
    $errors = $_SESSION['errors'] ?? [];
    unset($_SESSION['old'], $_SESSION['errors']);

    include APP_ROOT . '/templates/admin/company-form.php';
    exit;
}

// ========== ユーザー管理（管理者） ==========

// POST: ユーザー作成（GETより先に判定）
if ($method === 'POST' && $path === '/admin/users') {
    requireAdmin($reservationUrl);

    if (!verifyCsrf()) {
        $_SESSION['errors'] = ['不正なリクエストです'];
        header("Location: {$reservationUrl}/admin/users/create");
        exit;
    }

    $errors = [];

    $role = $_POST['role'] ?? 'client';
    $name = trim($_POST['name'] ?? '');
    $companyId = !empty($_POST['company_id']) ? (int)$_POST['company_id'] : null;
    $companyId2 = !empty($_POST['company_id_2']) ? (int)$_POST['company_id_2'] : null;
    $companyId3 = !empty($_POST['company_id_3']) ? (int)$_POST['company_id_3'] : null;
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';
    $isActive = 1; // 常に有効

    // バリデーション
    if (!in_array($role, ['admin', 'company_admin', 'client'])) $errors[] = '無効な権限です';
    if (empty($name)) $errors[] = '名前を入力してください';
    if (empty($email)) $errors[] = 'メールアドレスを入力してください';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = '有効なメールアドレスを入力してください';
    if (empty($password)) $errors[] = 'パスワードを入力してください';
    if (strlen($password) < 8) $errors[] = 'パスワードは8文字以上で入力してください';
    if ($password !== $passwordConfirm) $errors[] = 'パスワードが一致しません';

    // システム管理者の場合はcompany_idをnullに
    if ($role === 'admin') {
        $companyId = null;
        $companyId2 = null;
        $companyId3 = null;
    }

    // メール重複チェック
    if (empty($errors)) {
        $pdo = getDb();
        $stmt = $pdo->prepare("SELECT id FROM rsv_users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'このメールアドレスは既に登録されています';
        }
    }

    if (!empty($errors)) {
        $_SESSION['errors'] = $errors;
        $_SESSION['old'] = $_POST;
        header("Location: {$reservationUrl}/admin/users/create");
        exit;
    }

    // 保存
    $pdo = getDb();
    $stmt = $pdo->prepare("
        INSERT INTO rsv_users (email, password, name, company_id, company_id_2, company_id_3, phone, role, is_active)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $email,
        password_hash($password, PASSWORD_DEFAULT),
        $name,
        $companyId,
        $companyId2,
        $companyId3,
        $phone ?: null,
        $role,
        $isActive
    ]);

    $_SESSION['message'] = 'ユーザーを追加しました';
    header("Location: {$reservationUrl}/admin/users");
    exit;
}

// ユーザー一覧
if ($path === '/admin/users') {
    requireAdmin($reservationUrl);
    $user = getCurrentUser();

    $pdo = getDb();
    $users = $pdo->query("
        SELECT u.*,
               c1.name as company_name_1,
               c2.name as company_name_2,
               c3.name as company_name_3
        FROM rsv_users u
        LEFT JOIN rsv_companies c1 ON u.company_id = c1.id
        LEFT JOIN rsv_companies c2 ON u.company_id_2 = c2.id
        LEFT JOIN rsv_companies c3 ON u.company_id_3 = c3.id
        ORDER BY u.role DESC, u.id ASC
    ")->fetchAll();

    $message = $_SESSION['message'] ?? null;
    unset($_SESSION['message']);

    include APP_ROOT . '/templates/admin/users.php';
    exit;
}

// ユーザー新規作成フォーム
if ($path === '/admin/users/create') {
    requireAdmin($reservationUrl);
    $user = getCurrentUser();

    $companies = getCompanies();

    $old = $_SESSION['old'] ?? [];
    $errors = $_SESSION['errors'] ?? [];
    unset($_SESSION['old'], $_SESSION['errors']);

    include APP_ROOT . '/templates/admin/user-create.php';
    exit;
}

// POST: ユーザー更新
if ($method === 'POST' && preg_match('#^/admin/users/(\d+)/update$#', $path, $matches)) {
    requireAdmin($reservationUrl);

    if (!verifyCsrf()) {
        $_SESSION['errors'] = ['不正なリクエストです'];
        header("Location: {$reservationUrl}/admin/users/{$matches[1]}/edit");
        exit;
    }

    $userId = (int)$matches[1];
    $errors = [];

    $role = $_POST['role'] ?? 'client';
    $name = trim($_POST['name'] ?? '');
    $companyId = !empty($_POST['company_id']) ? (int)$_POST['company_id'] : null;
    $companyId2 = !empty($_POST['company_id_2']) ? (int)$_POST['company_id_2'] : null;
    $companyId3 = !empty($_POST['company_id_3']) ? (int)$_POST['company_id_3'] : null;
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';
    $isActive = 1; // 常に有効

    // バリデーション
    if (!in_array($role, ['admin', 'company_admin', 'client'])) $errors[] = '無効な権限です';
    if (empty($name)) $errors[] = '名前を入力してください';
    if (empty($email)) $errors[] = 'メールアドレスを入力してください';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = '有効なメールアドレスを入力してください';

    // システム管理者の場合はcompany_idをnullに
    if ($role === 'admin') {
        $companyId = null;
        $companyId2 = null;
        $companyId3 = null;
    }

    // パスワードが入力された場合のみチェック
    if (!empty($password)) {
        if (strlen($password) < 8) $errors[] = 'パスワードは8文字以上で入力してください';
        if ($password !== $passwordConfirm) $errors[] = 'パスワードが一致しません';
    }

    // メール重複チェック（自分以外）
    if (empty($errors)) {
        $pdo = getDb();
        $stmt = $pdo->prepare("SELECT id FROM rsv_users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $userId]);
        if ($stmt->fetch()) {
            $errors[] = 'このメールアドレスは既に他のユーザーに使用されています';
        }
    }

    if (!empty($errors)) {
        $_SESSION['errors'] = $errors;
        $_SESSION['old'] = $_POST;
        header("Location: {$reservationUrl}/admin/users/{$userId}/edit");
        exit;
    }

    // 更新
    $pdo = getDb();
    if (!empty($password)) {
        $stmt = $pdo->prepare("
            UPDATE rsv_users
            SET email = ?, password = ?, name = ?, company_id = ?, company_id_2 = ?, company_id_3 = ?, phone = ?, role = ?, is_active = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([
            $email,
            password_hash($password, PASSWORD_DEFAULT),
            $name,
            $companyId,
            $companyId2,
            $companyId3,
            $phone ?: null,
            $role,
            $isActive,
            $userId
        ]);
    } else {
        $stmt = $pdo->prepare("
            UPDATE rsv_users
            SET email = ?, name = ?, company_id = ?, company_id_2 = ?, company_id_3 = ?, phone = ?, role = ?, is_active = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([
            $email,
            $name,
            $companyId,
            $companyId2,
            $companyId3,
            $phone ?: null,
            $role,
            $isActive,
            $userId
        ]);
    }

    $_SESSION['message'] = 'ユーザー情報を更新しました';
    header("Location: {$reservationUrl}/admin/users");
    exit;
}

// GET: ユーザー削除URLへの直接アクセスをリダイレクト
if ($method === 'GET' && preg_match('#^/admin/users/(\d+)/delete$#', $path, $matches)) {
    header("Location: {$reservationUrl}/admin/users");
    exit;
}

// POST: ユーザー削除
if ($method === 'POST' && preg_match('#^/admin/users/(\d+)/delete$#', $path, $matches)) {
    requireAdmin($reservationUrl);

    if (!verifyCsrf()) {
        $_SESSION['errors'] = ['不正なリクエストです'];
        header("Location: {$reservationUrl}/admin/users");
        exit;
    }

    $userId = (int)$matches[1];
    $currentUser = getCurrentUser();

    // 自分自身は削除できない
    if ($userId === (int)$currentUser['id']) {
        $_SESSION['errors'] = ['自分自身を削除することはできません'];
        header("Location: {$reservationUrl}/admin/users/{$userId}/edit");
        exit;
    }

    $pdo = getDb();

    // 削除実行（予約データは残る - user_idがNULLになるか参照が切れるだけ）
    $stmt = $pdo->prepare("DELETE FROM rsv_users WHERE id = ?");
    $stmt->execute([$userId]);

    $_SESSION['message'] = 'ユーザーを削除しました';
    header("Location: {$reservationUrl}/admin/users");
    exit;
}

// ユーザー編集フォーム
if (preg_match('#^/admin/users/(\d+)/edit$#', $path, $matches)) {
    requireAdmin($reservationUrl);
    $user = getCurrentUser();
    $userId = (int)$matches[1];

    $pdo = getDb();
    $stmt = $pdo->prepare("SELECT * FROM rsv_users WHERE id = ?");
    $stmt->execute([$userId]);
    $editUser = $stmt->fetch();

    if (!$editUser) {
        http_response_code(404);
        echo "ユーザーが見つかりません";
        exit;
    }

    $companies = getCompanies();

    $old = $_SESSION['old'] ?? [];
    $errors = $_SESSION['errors'] ?? [];
    unset($_SESSION['old'], $_SESSION['errors']);

    include APP_ROOT . '/templates/admin/user-edit.php';
    exit;
}

// 管理者ダッシュボード
if ($path === '/admin/dashboard') {
    requireAdmin($reservationUrl);
    $user = getCurrentUser();
    $stats = getStats();
    $reservations = getReservations(null, 20);

    // カレンダー用イベント
    $calendarEvents = [];
    foreach ($reservations as $r) {
        $date = $r['confirmed_date'] ?? $r['preferred_date_1'];
        $calendarEvents[] = [
            'id' => $r['id'],
            'title' => $r['property_name'],
            'start' => $date,
            'extendedProps' => ['status' => $r['status']],
        ];
    }

    include APP_ROOT . '/templates/admin/dashboard.php';
    exit;
}

// 予約詳細（管理者）
if (preg_match('#^/admin/reservations/(\d+)$#', $path, $matches)) {
    requireAdmin($reservationUrl);
    $user = getCurrentUser();
    $reservationId = (int)$matches[1];

    $pdo = getDb();
    $stmt = $pdo->prepare("
        SELECT r.*, it.name as inspection_type_name, u.name as user_name, u.email as user_email, u.company_name
        FROM rsv_reservations r
        LEFT JOIN rsv_inspection_types it ON r.inspection_type_id = it.id
        LEFT JOIN rsv_users u ON r.user_id = u.id
        WHERE r.id = ?
    ");
    $stmt->execute([$reservationId]);
    $reservation = $stmt->fetch();

    if (!$reservation) {
        http_response_code(404);
        echo "予約が見つかりません";
        exit;
    }

    // 添付ファイル取得（アップロード者情報を含む）
    $stmt = $pdo->prepare("
        SELECT a.*, u.name as uploader_name, u.role as uploader_role
        FROM rsv_attachments a
        LEFT JOIN rsv_users u ON a.uploaded_by = u.id
        WHERE a.reservation_id = ?
        ORDER BY a.created_at ASC
    ");
    $stmt->execute([$reservationId]);
    $attachments = $stmt->fetchAll();

    // コメント取得（テーブルが存在しない場合は空配列）
    $comments = [];
    try {
        $stmt = $pdo->prepare("
            SELECT c.*, u.name as user_name, u.role as user_role
            FROM rsv_comments c
            LEFT JOIN rsv_users u ON c.user_id = u.id
            WHERE c.reservation_id = ?
            ORDER BY c.created_at ASC
        ");
        $stmt->execute([$reservationId]);
        $comments = $stmt->fetchAll();
    } catch (PDOException $e) {
        // テーブルが存在しない場合は空配列のまま
    }

    $message = $_SESSION['message'] ?? null;
    $errors = $_SESSION['errors'] ?? [];
    unset($_SESSION['message'], $_SESSION['errors']);

    include APP_ROOT . '/templates/admin/reservation-detail.php';
    exit;
}

// ファイルダウンロード
if (preg_match('#^/uploads/(.+)$#', $path, $matches)) {
    requireLogin($reservationUrl);

    $filename = basename($matches[1]); // セキュリティ: パストラバーサル防止
    $filepath = APP_ROOT . '/uploads/' . $filename;

    if (!file_exists($filepath)) {
        http_response_code(404);
        echo "ファイルが見つかりません";
        exit;
    }

    // ファイル情報取得
    $pdo = getDb();
    $stmt = $pdo->prepare("SELECT * FROM rsv_attachments WHERE stored_name = ?");
    $stmt->execute([$filename]);
    $file = $stmt->fetch();

    if (!$file) {
        http_response_code(404);
        echo "ファイルが見つかりません";
        exit;
    }

    // ダウンロード
    header('Content-Type: ' . $file['mime_type']);
    header('Content-Disposition: inline; filename="' . $file['original_name'] . '"');
    header('Content-Length: ' . $file['file_size']);
    readfile($filepath);
    exit;
}

// 404
http_response_code(404);
echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>404</title></head>';
echo '<body style="font-family:sans-serif;text-align:center;padding:50px;">';
echo '<h1>404 - Page Not Found</h1>';
echo '<p>Path: ' . htmlspecialchars($path) . '</p>';
echo '<p><a href="' . $reservationUrl . '/login">ログイン</a></p>';
echo '</body></html>';
