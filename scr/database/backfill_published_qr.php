<?php
if (PHP_SAPI !== 'cli') {http_response_code(403);exit;}
require_once __DIR__.'/../api/config/database.php';
require_once __DIR__.'/../api/helpers/qr_publication.php';
$pdo=getDB();$report=['created'=>[],'reused'=>[],'failed'=>[]];
foreach ($pdo->query("SELECT id FROM tu_lieu WHERE trang_thai='da_xuat_ban' ORDER BY id")->fetchAll(PDO::FETCH_COLUMN) as $id) {
    try {
        $pdo->beginTransaction();$q=$pdo->prepare("SELECT id,ma_tiep_nhan FROM tu_lieu WHERE id=? AND trang_thai='da_xuat_ban' FOR UPDATE");$q->execute([$id]);$archive=$q->fetch();
        if (!$archive) {$pdo->rollBack();continue;}
        $qr=qrEnsureDefault($pdo,$archive);$pdo->commit();
        $report[$qr['reused']?'reused':'created'][]=['archive_id'=>(int)$id,'qr_id'=>$qr['id']];
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$report['failed'][]=['archive_id'=>(int)$id,'error'=>$e->getMessage()];}
}
echo json_encode($report,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT).PHP_EOL;
if($report['failed'])exit(1);
