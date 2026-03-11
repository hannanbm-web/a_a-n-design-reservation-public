-- 003_create_reservations_table.sql
-- 予約テーブル

CREATE TABLE IF NOT EXISTS rsv_reservations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    inspection_type_id INT UNSIGNED NOT NULL,

    -- 物件情報
    property_name VARCHAR(200) NOT NULL COMMENT '物件名称',
    property_address VARCHAR(500) NOT NULL COMMENT '物件住所',

    -- 希望日
    preferred_date_1 DATE NOT NULL COMMENT '第1希望日',
    preferred_date_2 DATE NULL COMMENT '第2希望日',

    -- 確定日時
    confirmed_date DATE NULL COMMENT '確定日',
    confirmed_time VARCHAR(10) NULL COMMENT '確定時間',

    -- ステータス: pending(申請中) → arranged(役所手配済) → confirmed(日時確定) → completed(完了)
    status ENUM('pending', 'arranged', 'confirmed', 'completed') NOT NULL DEFAULT 'pending',

    -- 備考
    notes TEXT NULL COMMENT '顧客からの備考',
    admin_notes TEXT NULL COMMENT '管理者メモ（顧客非公開）',

    -- タイムスタンプ
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    -- 外部キー
    FOREIGN KEY (user_id) REFERENCES rsv_users(id) ON DELETE RESTRICT,
    FOREIGN KEY (inspection_type_id) REFERENCES rsv_inspection_types(id) ON DELETE RESTRICT,

    -- インデックス
    INDEX idx_user_id (user_id),
    INDEX idx_status (status),
    INDEX idx_preferred_date_1 (preferred_date_1),
    INDEX idx_confirmed_date (confirmed_date),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
