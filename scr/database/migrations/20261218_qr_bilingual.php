<?php
/** CLI only; reuse gioi_thieu_en, add only the missing QR title and optional metadata. */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../../api/config/database.php';
$pdo = getDB();
$columns = $pdo->query('SHOW COLUMNS FROM tu_lieu')->fetchAll(PDO::FETCH_COLUMN);
foreach (['ten_tu_lieu_en' => 'VARCHAR(255) NULL', 'qr_metadata_en' => 'JSON NULL'] as $name => $type) {
    if (!in_array($name, $columns, true)) $pdo->exec("ALTER TABLE tu_lieu ADD COLUMN `$name` $type");
}
echo "QR bilingual schema ready.\n";
