-- =============================================================================
-- 建物完了検査予約システム - データベーススキーマ
-- =============================================================================
-- NOTE: このスキーマはWordPressとは完全に独立しています。
-- テーブルプレフィックス 'rsv_' はWordPressの 'wp_' と衝突しません。
-- =============================================================================

-- -----------------------------------------------------------------------------
-- ユーザーテーブル（工務店 + 管理者）
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS rsv_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(100) NOT NULL,
    company_name VARCHAR(200),
    role ENUM('client', 'admin') DEFAULT 'client',
    status ENUM('active', 'inactive') DEFAULT 'active',
    login_attempts INT DEFAULT 0,
    locked_until DATETIME NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_email (email),
    INDEX idx_role (role),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 検査種類マスタ
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS rsv_inspection_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    sort_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_active (is_active),
    INDEX idx_sort (sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 予約テーブル
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS rsv_reservations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    inspection_type_id INT NOT NULL,
    property_name VARCHAR(200) NOT NULL,
    property_address TEXT NOT NULL,
    preferred_date_1 DATE NOT NULL,
    preferred_date_2 DATE,
    confirmed_date DATE,
    confirmed_time TIME,
    status ENUM('pending', 'arranged', 'confirmed', 'completed') DEFAULT 'pending',
    notes TEXT,
    admin_notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id) REFERENCES rsv_users(id) ON DELETE CASCADE,
    FOREIGN KEY (inspection_type_id) REFERENCES rsv_inspection_types(id),

    INDEX idx_user (user_id),
    INDEX idx_status (status),
    INDEX idx_preferred_date (preferred_date_1),
    INDEX idx_confirmed_date (confirmed_date),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 添付ファイルテーブル
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS rsv_attachments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reservation_id INT NOT NULL,
    filename VARCHAR(255) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_size INT NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (reservation_id) REFERENCES rsv_reservations(id) ON DELETE CASCADE,

    INDEX idx_reservation (reservation_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- メール送信ログ
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS rsv_email_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reservation_id INT,
    to_email VARCHAR(255) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    body TEXT NOT NULL,
    status ENUM('sent', 'failed') NOT NULL,
    error_message TEXT,
    sent_at DATETIME DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (reservation_id) REFERENCES rsv_reservations(id) ON DELETE SET NULL,

    INDEX idx_reservation (reservation_id),
    INDEX idx_status (status),
    INDEX idx_sent_at (sent_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- CSRFトークン管理
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS rsv_csrf_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    token VARCHAR(64) NOT NULL UNIQUE,
    user_id INT,
    expires_at DATETIME NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_token (token),
    INDEX idx_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- 初期データ
-- =============================================================================

-- 検査種類の初期データ（後で調整可能）
INSERT INTO rsv_inspection_types (name, description, sort_order) VALUES
('完了検査', '建物完了検査', 1),
('中間検査', '建物中間検査', 2);

-- 管理者アカウント（パスワードは seed.php で作成するか、手動で設定してください）
-- INSERT INTO rsv_users (email, password, name, company_name, role, status) VALUES
-- ('admin@example.com', '$2y$10$YOUR_HASH_HERE', '管理者', '管理会社名', 'admin', 'active');
