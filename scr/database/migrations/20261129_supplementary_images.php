<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once dirname(__DIR__, 2) . '/api/config/database.php';
$pdo = getDB();
$columns = $pdo->query('SHOW COLUMNS FROM tep_dinh_kem')->fetchAll(PDO::FETCH_UNIQUE);
if (!isset($columns['vai_tro_anh'])) $pdo->exec("ALTER TABLE tep_dinh_kem ADD vai_tro_anh VARCHAR(20) NULL DEFAULT NULL");
if (!isset($columns['nguon_anh'])) $pdo->exec("ALTER TABLE tep_dinh_kem ADD nguon_anh VARCHAR(1000) NULL DEFAULT NULL");
// Keep existing ranks and roles; no old attachment is automatically marked as supplementary.
if (!str_starts_with(strtolower($columns['thu_tu']['Type']), 'int '))
    $pdo->exec('ALTER TABLE tep_dinh_kem MODIFY thu_tu INT UNSIGNED DEFAULT 0');
echo "Supplementary image columns ready; old attachments unchanged.\n";
