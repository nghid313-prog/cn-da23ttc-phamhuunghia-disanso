<?php
require_once __DIR__ . '/qr_url.php';

function qrValidateKind($value): string {
    if (!is_string($value) || !in_array($value, ['tem_bao_tang','the_thuyet_minh','sach_so','bang_di_tich'], true)) jsonError('Kiểu tem QR không hợp lệ.',422);
    return $value;
}
function qrValidateSize($value): string {
    if (!is_string($value) || trim($value)==='' || mb_strlen($value)>50) jsonError('Kích thước tem không hợp lệ.',422);
    return trim($value);
}
function qrPublishedArchive(PDO $pdo, int $id): ?array {
    $q=$pdo->prepare("SELECT id,ma_tiep_nhan FROM tu_lieu WHERE id=? AND trang_thai='da_xuat_ban'");$q->execute([$id]);return $q->fetch() ?: null;
}
function qrResult(array $row, bool $reused): array {
    return ['id'=>(int)$row['id'],'ma_qr_token'=>$row['ma_qr_token'],'duong_dan_dich'=>qrPublicUrl($row['ma_qr_token']),'reused'=>$reused];
}
/** Every automatic/manual creation takes the same parent-row lock before looking for an existing QR. */
function qrCreate(PDO $pdo, array $archive, string $kind, string $size): array {
    $own=!$pdo->inTransaction();
    if ($own) $pdo->beginTransaction();
    try {
        $lock=$pdo->prepare("SELECT id,ma_tiep_nhan FROM tu_lieu WHERE id=? AND trang_thai='da_xuat_ban' FOR UPDATE");$lock->execute([$archive['id']]);
        $current=$lock->fetch();if (!$current) throw new RuntimeException('Tư liệu không ở trạng thái đã xuất bản.');
        $existing=$pdo->prepare('SELECT id,ma_qr_token FROM qr_registry WHERE tu_lieu_id=? AND kieu_tem=? AND kich_thuoc_tem=? AND revoked_at IS NULL ORDER BY id ASC LIMIT 1 FOR UPDATE');
        $existing->execute([$current['id'],$kind,$size]);$row=$existing->fetch();
        if ($row) $result=qrResult($row,true);
        else {
            $token='qr_'.bin2hex(random_bytes(16));
            $insert=$pdo->prepare("INSERT INTO qr_registry(tu_lieu_id,ma_accession,ma_qr_token,kieu_tem,duong_dan_dich,file_svg_qr,kich_thuoc_tem,trang_thai_in)VALUES(?,?,?,?,?,NULL,?,'chua_in')");
            $insert->execute([$current['id'],$current['ma_tiep_nhan'],$token,$kind,qrRelativeUrl($token),$size]);
            $result=qrResult(['id'=>(int)$pdo->lastInsertId(),'ma_qr_token'=>$token],false);
        }
        if ($own) $pdo->commit();return $result;
    } catch (Throwable $e) { if ($own && $pdo->inTransaction()) $pdo->rollBack();throw $e; }
}
function qrEnsureDefault(PDO $pdo, array $archive): array {
    if (!$pdo->inTransaction()) throw new LogicException('QR mặc định phải được cấp trong transaction.');
    // Existing museum-label sizes remain valid; never rewrite an old token, print status or scan log.
    $q=$pdo->prepare("SELECT id,ma_qr_token FROM qr_registry WHERE tu_lieu_id=? AND kieu_tem='tem_bao_tang' AND revoked_at IS NULL ORDER BY id ASC LIMIT 1 FOR UPDATE");
    $q->execute([$archive['id']]);$row=$q->fetch();
    return $row ? qrResult($row,true) : qrCreate($pdo,$archive,'tem_bao_tang','60x90mm');
}
/** Can join a create/update transaction, so the archive and its default QR commit or roll back together. */
function publishArchive(PDO $pdo, int $id, int $actorId, string $action='xuat_ban', ?string $note=null): array {
    $own=!$pdo->inTransaction();if ($own) $pdo->beginTransaction();
    try {
        $q=$pdo->prepare('SELECT * FROM tu_lieu WHERE id=? FOR UPDATE');$q->execute([$id]);$archive=$q->fetch();
        if (!$archive) throw new RuntimeException('Không tìm thấy tư liệu.');
        if ($archive['trang_thai']!=='da_xuat_ban') {
            $pdo->prepare("UPDATE tu_lieu SET trang_thai='da_xuat_ban',ngay_xuat_ban=COALESCE(ngay_xuat_ban,NOW()),nguoi_duyet_id=? WHERE id=?")->execute([$actorId,$id]);
            $pdo->prepare('INSERT INTO nhat_ky_kiem_duyet(tu_lieu_id,nguoi_thuc_hien_id,hanh_dong,ghi_chu_bien_ban)VALUES(?,?,?,?)')->execute([$id,$actorId,$action,$note]);
        }
        $qr=qrEnsureDefault($pdo,$archive);
        if ($own) $pdo->commit();return $qr;
    } catch (Throwable $e) {if ($own && $pdo->inTransaction()) $pdo->rollBack();throw $e;}
}
