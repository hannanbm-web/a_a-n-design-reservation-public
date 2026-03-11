-- 002_create_inspection_types_table.sql
-- 検査種類マスタ

CREATE TABLE IF NOT EXISTS rsv_inspection_types (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_sort_order (sort_order),
    INDEX idx_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 初期データ
INSERT INTO rsv_inspection_types (name, description, sort_order) VALUES
('中間検査', '建築工事の中間段階での検査', 1),
('完了検査', '建築工事完了時の検査', 2),
('瑕疵保険検査', '住宅瑕疵担保責任保険に基づく検査', 3);
