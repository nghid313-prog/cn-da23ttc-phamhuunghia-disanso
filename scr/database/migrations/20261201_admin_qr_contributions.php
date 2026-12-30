<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once dirname(__DIR__,2) . '/api/config/database.php';
$pdo = getDB();
// Existing created_at columns already have server defaults; never backfill historical dates.
$columns = $pdo->query('SHOW COLUMNS FROM qr_registry')->fetchAll(PDO::FETCH_UNIQUE);
if (!isset($columns['revoked_at'])) $pdo->exec('ALTER TABLE qr_registry ADD revoked_at DATETIME NULL DEFAULT NULL');
$pdo->exec("CREATE TABLE IF NOT EXISTS dong_gop (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 ho_ten VARCHAR(100) NULL, email VARCHAR(254) NULL,
 tieu_de VARCHAR(200) NOT NULL, noi_dung TEXT NOT NULL, nguon_url VARCHAR(2048) NULL,
 trang_thai ENUM('cho_xem','da_xem','da_xu_ly') NOT NULL DEFAULT 'cho_xem',
 request_key CHAR(64) NOT NULL UNIQUE, payload_hash CHAR(64) NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX idx_dong_gop_newest(created_at,id), INDEX idx_dong_gop_state(trang_thai)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
$pdo->exec("CREATE TABLE IF NOT EXISTS dong_gop_limits (
 bucket_key CHAR(64) NOT NULL PRIMARY KEY,
 window_start DATETIME NOT NULL, attempts INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
echo "QR revocation and private contributions ready; existing dates untouched.\n";
