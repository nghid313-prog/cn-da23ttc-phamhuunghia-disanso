<?php
/** CLI, idempotent: fill missing translations only, never overwrite editorial changes. */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../api/config/database.php';
$pdo = getDB();
$items = json_decode(file_get_contents(__DIR__ . '/seeds/qr-english-20261218.json'), true, 512, JSON_THROW_ON_ERROR);
$select = $pdo->prepare('SELECT * FROM tu_lieu WHERE id=? FOR UPDATE');
$updated = []; $skipped = [];
$pdo->beginTransaction();
try {
    foreach ($items as $item) {
        $select->execute([$item['id']]); $row = $select->fetch();
        if (!$row || $row['trang_thai'] !== 'da_xuat_ban' || $row['cap_do_truy_cap'] !== 'open_access' ||
            !hash_equals($item['source_sha256'], hash('sha256', $row['ten_tu_lieu'] . "\n" . $row['dc_description']))) {
            $skipped[] = $item['id']; continue;
        }
        $fields = []; $values = [];
        foreach (['ten_tu_lieu_en' => $item['title'], 'gioi_thieu_en' => $item['text'] ?? null,
            'qr_metadata_en' => json_encode($item['metadata'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)] as $field => $value) {
            if ($value !== null && trim((string)($row[$field] ?? '')) === '') {
                $fields[] = "`$field`=?"; $values[] = $value;
            }
        }
        if ($fields) {
            $values[] = $row['id'];
            $pdo->prepare('UPDATE tu_lieu SET ' . implode(',', $fields) . ' WHERE id=?')->execute($values);
            $updated[] = $row['id'];
        }
    }
    $pdo->commit();
} catch (Throwable $e) { $pdo->rollBack(); throw $e; }
echo json_encode(['updated' => $updated, 'skipped_source_or_access_changed' => $skipped], JSON_UNESCAPED_UNICODE) . "\n";
