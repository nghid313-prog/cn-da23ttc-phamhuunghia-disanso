<?php
/** Run once from CLI after backup; safely rerunnable. */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$projectRoot = $projectRoot ?? dirname(__DIR__, 2);
require_once $projectRoot . '/api/config/database.php';
$pdo = getDB();
$columns = $pdo->query('SHOW COLUMNS FROM tu_lieu')->fetchAll(PDO::FETCH_COLUMN);
if (!in_array('video_lien_ket', $columns, true)) {
    $pdo->exec('ALTER TABLE tu_lieu ADD COLUMN video_lien_ket JSON NULL');
}
$legacy = json_decode(file_get_contents($projectRoot . '/assets/video-sources.json'), true, 512, JSON_THROW_ON_ERROR);
$pdo->beginTransaction();
try {
    $rows = $pdo->query('SELECT id,dc_relation,video_lien_ket FROM tu_lieu ORDER BY id FOR UPDATE')->fetchAll();
    $migrated = [];
    foreach ($rows as $row) {
        $url = trim((string)($row['dc_relation'] ?? ''));
        $meta = $legacy[$url] ?? null;
        $host = strtolower((string)parse_url($url, PHP_URL_HOST));
        $isRequestedFacebook = (int)$row['id'] === 23 &&
            ($host === 'facebook.com' || str_ends_with($host, '.facebook.com') || $host === 'fb.watch');
        if (!$meta && !$isRequestedFacebook) continue;
        if (!filter_var($url, FILTER_VALIDATE_URL) || strtolower((string)parse_url($url, PHP_URL_SCHEME)) !== 'https')
            throw new RuntimeException('Legacy video URL is not valid HTTPS; migration stopped.');
        $videos = json_decode($row['video_lien_ket'] ?? '[]', true) ?: [];
        if (!array_filter($videos, static fn($v) => ($v['url'] ?? '') === $url)) {
            $videos[] = ['url'=>$url, 'title'=>$meta['title'] ?? '',
                'source'=>$meta['publisher'] ?? 'Facebook',
                'published_date'=>$meta['published_date'] ?? null,
                'caption'=>$meta['scope'] ?? '',
                'legacy_metadata'=>['original_relation'=>$row['dc_relation'], 'metadata'=>$meta]];
        }
        $q = $pdo->prepare('UPDATE tu_lieu SET video_lien_ket=?,dc_relation=NULL WHERE id=?');
        $q->execute([json_encode($videos, JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$row['id']]);
        $migrated[] = ['id'=>(int)$row['id'],'videos'=>count($videos),'has_title'=>($meta['title'] ?? '') !== ''];
    }
    $pdo->commit();
    echo json_encode(['migrated'=>$migrated], JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT);
} catch (Throwable $e) { $pdo->rollBack(); throw $e; }
