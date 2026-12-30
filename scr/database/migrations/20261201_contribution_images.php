<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require_once dirname(__DIR__,2).'/api/config/database.php';
$pdo=getDB();$columns=$pdo->query('SHOW COLUMNS FROM dong_gop')->fetchAll(PDO::FETCH_UNIQUE);
if(!isset($columns['nguon_anh']))$pdo->exec('ALTER TABLE dong_gop ADD nguon_anh VARCHAR(1000) NULL DEFAULT NULL');
$pdo->exec("CREATE TABLE IF NOT EXISTS dong_gop_anh (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 dong_gop_id BIGINT UNSIGNED NOT NULL,
 ten_file_goc VARCHAR(255) NOT NULL, duong_dan VARCHAR(500) NOT NULL,
 mime VARCHAR(50) NOT NULL, dung_luong_bytes INT UNSIGNED NOT NULL,
 chieu_rong INT UNSIGNED NOT NULL, chieu_cao INT UNSIGNED NOT NULL,
 thu_tu TINYINT UNSIGNED NOT NULL DEFAULT 0,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_contribution_images(dong_gop_id,thu_tu),
 CONSTRAINT fk_contribution_image_parent FOREIGN KEY(dong_gop_id) REFERENCES dong_gop(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
$pdo->exec("CREATE TABLE IF NOT EXISTS dong_gop_upload_limits (
 bucket_key CHAR(64) NOT NULL PRIMARY KEY,
 window_start DATETIME NOT NULL, bytes_received BIGINT UNSIGNED NOT NULL DEFAULT 0,
 requests INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
echo "Private contribution images and upload budget ready; old contributions unchanged.\n";
