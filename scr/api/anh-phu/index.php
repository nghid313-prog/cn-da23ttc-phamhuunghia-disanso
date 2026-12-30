<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/delete_guard.php';
require_once __DIR__ . '/../helpers/supplementary_images.php';
setCorsHeaders();
$pdo = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$id = (int)($_GET['id'] ?? 0);
$fid = (int)($_GET['fid'] ?? 0);
$action = $_GET['action'] ?? '';

if (in_array($method, ['GET','HEAD'], true) && $action === 'image') {
    $query = $pdo->prepare("SELECT * FROM tep_dinh_kem WHERE id=? AND vai_tro_anh='anh_phu' AND loai_file='image'");
    $query->execute([$fid]); $file = $query->fetch();
    if (!$file) jsonError('Không tìm thấy ảnh phụ.', 404);
    supplementaryArchiveAccess($pdo, (int)$file['tu_lieu_id'], supplementaryViewer($pdo));
    $path = $file['duong_dan_luu_tru'];
    if (!preg_match('~^uploads/supplementary/[a-f0-9]{32}\.(?:jpg|png|webp)$~D', $path)) jsonError('Không tìm thấy ảnh phụ.', 404);
    $root = realpath(dirname(__DIR__,2) . '/uploads/supplementary');
    $absolute = realpath(dirname(__DIR__,2) . '/' . $path);
    if (!$root || !$absolute || !str_starts_with($absolute, $root . DIRECTORY_SEPARATOR) || !is_file($absolute)) jsonError('Ảnh không còn trên máy chủ.', 404);
    if (!in_array($file['dinh_dang_mime'], ['image/jpeg','image/png','image/webp'], true)) jsonError('Tệp ảnh không hợp lệ.', 404);
    header('Content-Type: ' . $file['dinh_dang_mime']);
    header('Content-Length: ' . filesize($absolute));
    header('Content-Disposition: inline');
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    if ($method !== 'HEAD') readfile($absolute);
    exit;
}
if ($method === 'GET') {
    supplementaryArchiveAccess($pdo, $id, supplementaryViewer($pdo));
    jsonOk(['data'=>supplementaryImages($pdo, $id)]);
}
if (!in_array($method, ['POST','PUT','DELETE'], true)) jsonError('Phương thức không hỗ trợ.', 405);
// Reuse the existing admin/session/Origin CSRF mechanism for every gallery mutation.
requireDeletePermission();
if ($id <= 0) jsonError('Lưu tư liệu trước khi thêm ảnh phụ.', 422);
if ($method === 'POST') {
    if ($action !== 'upload') jsonError('Thao tác không hợp lệ.', 422);
    if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > videoIniBytes((string)ini_get('post_max_size')))
        jsonError('Yêu cầu tải ảnh vượt giới hạn máy chủ. Hãy tải mỗi lần một ảnh.', 413);
    if (!isset($_FILES['file']) || !is_array($_FILES['file'])) jsonError('Vui lòng chọn một ảnh.', 422);
    [$extension,$mime,$size] = supplementaryUpload($_FILES['file']);
    $dir = dirname(__DIR__,2) . '/uploads/supplementary';
    if (!is_dir($dir) && !mkdir($dir,0755,true)) jsonError('Không tạo được thư mục ảnh phụ.', 500);
    $relative = 'uploads/supplementary/' . bin2hex(random_bytes(16)) . '.' . $extension;
    $absolute = dirname(__DIR__,2) . '/' . $relative;
    try {
        $pdo->beginTransaction();
        $lock = $pdo->prepare('SELECT id FROM tu_lieu WHERE id=? FOR UPDATE'); $lock->execute([$id]);
        if (!$lock->fetchColumn()) { $pdo->rollBack(); jsonError('Không tìm thấy tư liệu.',404); }
        $rank = $pdo->prepare("SELECT COALESCE(MAX(thu_tu),0)+1 FROM tep_dinh_kem WHERE tu_lieu_id=? AND vai_tro_anh='anh_phu'");$rank->execute([$id]);
        if (!move_uploaded_file($_FILES['file']['tmp_name'], $absolute)) throw new RuntimeException('Move failed');
        $insert = $pdo->prepare("INSERT INTO tep_dinh_kem(tu_lieu_id,ten_file_goc,duong_dan_luu_tru,loai_file,dinh_dang_mime,dung_luong_bytes,checksum_sha256,la_master_file,thu_tu,vai_tro_anh)
            VALUES(?,?,?,'image',?,?,?,0,?,'anh_phu')");
        $name = mb_substr(basename(str_replace('\\','/',$_FILES['file']['name'])),0,255,'UTF-8');
        $insert->execute([$id,$name,$relative,$mime,$size,hash_file('sha256',$absolute),(int)$rank->fetchColumn()]);
        $newId = (int)$pdo->lastInsertId();$pdo->commit();
        jsonOk(['message'=>'Đã tải ảnh phụ.','id'=>$newId],201);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if (is_file($absolute)) unlink($absolute);
        error_log('Supplementary upload failed: '.$e->getMessage());jsonError('Không thể lưu ảnh phụ.',500);
    }
}
if ($method === 'PUT') {
    $body = getJsonBody();$items = $body['images'] ?? null;
    if (!is_array($items) || !array_is_list($items)) jsonError('Danh sách ảnh không hợp lệ.',422);
    $clean = [];
    foreach ($items as $image) {
        if (!is_array($image) || filter_var($image['id'] ?? null,FILTER_VALIDATE_INT) === false || (int)$image['id'] <= 0) jsonError('ID ảnh không hợp lệ.',422);
        $imageId = (int)$image['id'];
        if (isset($clean[$imageId])) jsonError('Ảnh bị lặp.',422);
        $values = [];
        foreach (['chu_thich_file'=>255,'nguon_anh'=>1000] as $key=>$limit) {
            $value = $image[$key] ?? '';
            if (!is_string($value) || mb_strlen($value,'UTF-8') > $limit) jsonError('Chú thích hoặc nguồn ảnh không hợp lệ.',422);
            $values[$key] = trim($value) ?: null;
        }
        $clean[$imageId] = $values;
    }
    try {
        $pdo->beginTransaction();
        $lock = $pdo->prepare('SELECT id FROM tu_lieu WHERE id=? FOR UPDATE');$lock->execute([$id]);
        if (!$lock->fetchColumn()) { $pdo->rollBack();jsonError('Không tìm thấy tư liệu.',404); }
        $existing = array_column(supplementaryImages($pdo,$id),'id');$incoming = array_keys($clean);
        sort($existing);sort($incoming);
        if ($existing !== $incoming) { $pdo->rollBack();jsonError('Danh sách ảnh đã thay đổi. Hãy tải lại danh sách trước khi lưu.',409); }
        $update = $pdo->prepare("UPDATE tep_dinh_kem SET chu_thich_file=?,nguon_anh=?,thu_tu=? WHERE id=? AND tu_lieu_id=? AND vai_tro_anh='anh_phu'");
        $rank = 0;foreach ($clean as $imageId=>$value) $update->execute([$value['chu_thich_file'],$value['nguon_anh'],++$rank,$imageId,$id]);
        $pdo->commit();jsonOk(['message'=>'Đã lưu chú thích, nguồn và thứ tự ảnh phụ.']);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();error_log('Supplementary save failed: '.$e->getMessage());jsonError('Không thể lưu ảnh phụ.',500);
    }
}
if ($method === 'DELETE') {
    try {
        $pdo->beginTransaction();
        $lock = $pdo->prepare('SELECT id FROM tu_lieu WHERE id=? FOR UPDATE');$lock->execute([$id]);
        if (!$lock->fetchColumn()) { $pdo->rollBack();jsonError('Không tìm thấy tư liệu.',404); }
        $file = $pdo->prepare("SELECT duong_dan_luu_tru FROM tep_dinh_kem WHERE id=? AND tu_lieu_id=? AND vai_tro_anh='anh_phu' FOR UPDATE");$file->execute([$fid,$id]);$path = $file->fetchColumn();
        if (!$path) { $pdo->rollBack();jsonError('Không tìm thấy ảnh phụ.',404); }
        $pdo->prepare("DELETE FROM tep_dinh_kem WHERE id=? AND tu_lieu_id=? AND vai_tro_anh='anh_phu'")->execute([$fid,$id]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('Supplementary delete failed: '.$e->getMessage());
        jsonError('Không thể xóa ảnh phụ.',500);
    }
    try { deleteUnusedMedia($pdo,$path); } catch (Throwable $e) { error_log('Supplementary file retained: '.$e->getMessage()); }
    jsonOk(['message'=>'Đã xóa ảnh phụ. Ảnh chính được giữ nguyên.']);
}
