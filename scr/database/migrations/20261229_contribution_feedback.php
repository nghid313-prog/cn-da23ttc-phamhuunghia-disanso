<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require_once dirname(__DIR__, 2) . '/api/config/database.php';

$pdo = getDB();

$columns = $pdo->query('SHOW COLUMNS FROM dong_gop')->fetchAll(PDO::FETCH_UNIQUE);

if (!isset($columns['nguoi_dung_id'])) {
    $pdo->exec('ALTER TABLE dong_gop ADD COLUMN nguoi_dung_id INT UNSIGNED NULL DEFAULT NULL AFTER id');
}

$indexStmt = $pdo->query("SHOW INDEX FROM dong_gop WHERE Key_name = 'idx_dong_gop_user'");
if (!$indexStmt->fetch()) {
    $pdo->exec('ALTER TABLE dong_gop ADD INDEX idx_dong_gop_user (nguoi_dung_id)');
}

$fkStmt = $pdo->query("SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'dong_gop' AND CONSTRAINT_NAME = 'fk_dong_gop_nguoi_dung'");
if (!$fkStmt->fetchColumn()) {
    $pdo->exec('ALTER TABLE dong_gop ADD CONSTRAINT fk_dong_gop_nguoi_dung FOREIGN KEY (nguoi_dung_id) REFERENCES nguoi_dung(id) ON DELETE SET NULL');
}

$stateType = (string)($columns['trang_thai']['Type'] ?? '');
if (!str_contains($stateType, "'da_duyet'")) {
    $pdo->exec("ALTER TABLE dong_gop MODIFY COLUMN trang_thai ENUM('cho_xem','da_xem','da_xu_ly','da_duyet') NOT NULL DEFAULT 'cho_xem'");
}

$pdo->exec("CREATE TABLE IF NOT EXISTS dong_gop_thong_bao (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    dong_gop_id BIGINT UNSIGNED NULL DEFAULT NULL,
    dong_gop_id_goc BIGINT UNSIGNED NOT NULL,
    nguoi_dung_id INT UNSIGNED NULL DEFAULT NULL,
    admin_id INT UNSIGNED NULL DEFAULT NULL,
    email_nhan VARCHAR(254) NOT NULL,
    ho_ten_nguoi_gui VARCHAR(100) NULL DEFAULT NULL,
    tieu_de_dong_gop VARCHAR(200) NOT NULL,
    thoi_gian_gui_dong_gop TIMESTAMP NULL DEFAULT NULL,
    loai_ket_qua ENUM('da_duyet','da_xoa') NOT NULL,
    ghi_chu_phan_hoi VARCHAR(1000) NULL DEFAULT NULL,
    trang_thai_gui ENUM('pending','sending','sent','failed') NOT NULL DEFAULT 'pending',
    so_lan_thu SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    lan_thu_cuoi DATETIME NULL DEFAULT NULL,
    thoi_gian_gui_thanh_cong DATETIME NULL DEFAULT NULL,
    loi_cuoi VARCHAR(500) NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_dgtb_dong_gop_ket_qua (dong_gop_id_goc, loai_ket_qua),
    INDEX idx_dgtb_dong_gop (dong_gop_id),
    INDEX idx_dgtb_status (trang_thai_gui, created_at),
    INDEX idx_dgtb_created (created_at, id),
    CONSTRAINT fk_dgtb_dong_gop FOREIGN KEY (dong_gop_id) REFERENCES dong_gop(id) ON DELETE SET NULL,
    CONSTRAINT fk_dgtb_nguoi_dung FOREIGN KEY (nguoi_dung_id) REFERENCES nguoi_dung(id) ON DELETE SET NULL,
    CONSTRAINT fk_dgtb_admin FOREIGN KEY (admin_id) REFERENCES nguoi_dung(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

echo "Contribution feedback schema ready; existing rows untouched.\n";
