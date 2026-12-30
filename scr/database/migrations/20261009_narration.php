<?php
/** Run once inside the web container: php database/migrations/20261009_narration.php */
require_once __DIR__ . '/../../api/config/database.php';
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

$pdo = getDB();
$columns = [
    'gioi_thieu_en' => 'TEXT DEFAULT NULL',
    'thuyet_minh_vi' => 'VARCHAR(500) DEFAULT NULL',
    'thuyet_minh_en' => 'VARCHAR(500) DEFAULT NULL',
];
foreach ($columns as $name => $definition) {
    $check = $pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
    $check->execute(['tu_lieu', $name]);
    if ((int)$check->fetchColumn() === 0) {
        $pdo->exec("ALTER TABLE tu_lieu ADD COLUMN `$name` $definition");
        echo "Added $name\n";
    } else {
        echo "Already exists: $name\n";
    }
}
