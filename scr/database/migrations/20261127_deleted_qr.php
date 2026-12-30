<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once dirname(__DIR__, 2) . '/api/config/database.php';
// Independent tombstone stores only the old public QR token, never a dangling archive ID.
getDB()->exec("CREATE TABLE IF NOT EXISTS qr_tu_lieu_da_xoa (
    ma_qr_token VARCHAR(64) NOT NULL PRIMARY KEY,
    deleted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
echo "Deleted-QR token registry ready.\n";
