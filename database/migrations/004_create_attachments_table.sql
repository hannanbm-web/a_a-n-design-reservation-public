-- 004_create_attachments_table.sql
-- 添付ファイルテーブル

CREATE TABLE IF NOT EXISTS rsv_attachments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reservation_id INT UNSIGNED NOT NULL,

    original_name VARCHAR(255) NOT NULL COMMENT '元のファイル名',
    stored_name VARCHAR(255) NOT NULL COMMENT '保存時のファイル名',
    mime_type VARCHAR(100) NOT NULL,
    file_size INT UNSIGNED NOT NULL COMMENT 'バイト数',

    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (reservation_id) REFERENCES rsv_reservations(id) ON DELETE CASCADE,
    INDEX idx_reservation_id (reservation_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
