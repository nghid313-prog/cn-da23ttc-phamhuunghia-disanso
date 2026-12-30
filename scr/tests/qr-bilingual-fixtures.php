<?php
/** Temporary local QA records. Run via CLI; never serves data or secrets over HTTP. */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require '/var/www/html/du_an_van_hoa/api/config/database.php';
$p=getDB(); $state='/tmp/qr-bilingual-fixtures.json'; $action=$argv[1]??'';
if ($action==='setup') {
    if (is_file($state)) throw new RuntimeException('Clean up the previous QA fixture first.');
    $token=bin2hex(random_bytes(32)); $prefix='QRQA-'.bin2hex(random_bytes(5));
    $p->beginTransaction();
    try {
        $p->prepare("INSERT INTO nguoi_dung(email,mat_khau_hash,ho_ten,vai_tro,cap_fpic_duoc_phep,trang_thai,api_token,token_het_han) VALUES(?,?,?,'admin','level_3_sacred','active',?,DATE_ADD(NOW(),INTERVAL 2 HOUR))")
            ->execute([strtolower($prefix).'@example.invalid',password_hash(bin2hex(random_bytes(32)),PASSWORD_DEFAULT),'Temporary QR QA',$token]);
        $user=(int)$p->lastInsertId(); $items=[];
        $sample=$p->query('SELECT dan_toc_id,chu_de_id,anh_chinh,video_lien_ket FROM tu_lieu WHERE id=18')->fetch();
        foreach(['translated','missing','draft','restricted','revoked'] as $kind) {
            $accession=$prefix.'-'.$kind; $qr='qa_'.bin2hex(random_bytes(16));
            $p->prepare('INSERT INTO tu_lieu(ma_tiep_nhan,ten_tu_lieu,dan_toc_id,chu_de_id,loai_dinh_dang,nguoi_tao_id,trang_thai,cap_do_truy_cap,dc_description,ten_tu_lieu_en,gioi_thieu_en,anh_chinh,video_lien_ket) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([$accession,'Tư liệu kiểm thử QR',$sample['dan_toc_id'],$sample['chu_de_id'],'hinh_anh',$user,
                    $kind==='draft'?'nhap':'da_xuat_ban',$kind==='restricted'?'sacred_restricted':'open_access',
                    'Nội dung tiếng Việt để kiểm thử.','QR test material',$kind==='missing'?'':'This is the English test content.',$sample['anh_chinh'],$sample['video_lien_ket']]);
            $id=(int)$p->lastInsertId();
            $p->prepare("INSERT INTO qr_registry(tu_lieu_id,ma_accession,ma_qr_token,kieu_tem,duong_dan_dich,revoked_at) VALUES(?,?,?,'tem_bao_tang',?,?)")
                ->execute([$id,$accession,$qr,'tra-cuu-qr.php?token='.$qr,$kind==='revoked'?date('Y-m-d H:i:s'):null]);
            $items[$kind]=['id'=>$id,'token'=>$qr,'qr_id'=>(int)$p->lastInsertId()];
        }
        $p->commit();
    } catch(Throwable $e) { $p->rollBack(); throw $e; }
    file_put_contents($state,json_encode(['user'=>$user,'auth'=>$token,'prefix'=>$prefix,'items'=>$items],JSON_THROW_ON_ERROR));
    chmod($state,0600); echo "Temporary QA records created.\n";
} elseif ($action==='stats') {
    echo json_encode(['qr'=>$p->query('SELECT id,tu_lieu_id,ma_qr_token,duong_dan_dich,luot_quet FROM qr_registry ORDER BY id')->fetchAll(),
        'logs'=>(int)$p->query('SELECT COUNT(*) FROM nhat_ky_quet_qr')->fetchColumn()]);
} elseif ($action==='cleanup' && is_file($state)) {
    $data=json_decode(file_get_contents($state),true,512,JSON_THROW_ON_ERROR);
    $p->beginTransaction();
    foreach($data['items'] as $item) $p->prepare('DELETE FROM tu_lieu WHERE id=? AND ma_tiep_nhan LIKE ?')->execute([$item['id'],$data['prefix'].'-%']);
    $p->prepare('DELETE FROM nguoi_dung WHERE id=? AND email=?')->execute([$data['user'],strtolower($data['prefix']).'@example.invalid']);
    $p->commit(); unlink($state); echo "Temporary QA records removed.\n";
} else { throw new InvalidArgumentException('Expected setup, stats or cleanup.'); }
