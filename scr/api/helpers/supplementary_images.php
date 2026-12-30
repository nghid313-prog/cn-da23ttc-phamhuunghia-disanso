<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/video.php';

function supplementaryViewer(PDO $pdo): ?array {
    $viewer = getAuthUser();
    if ($viewer) return $viewer;
    $token = $_COOKIE['heritage_session'] ?? '';
    if (!is_string($token) || $token === '') return null;
    $query = $pdo->prepare("SELECT id,vai_tro,cap_fpic_duoc_phep FROM nguoi_dung
        WHERE api_token=? AND trang_thai='active' AND (token_het_han IS NULL OR token_het_han>NOW()) LIMIT 1");
    $query->execute([$token]);
    return $query->fetch() ?: null;
}

function supplementaryArchiveAccess(PDO $pdo, int $id, ?array $viewer): array {
    $stmt = $pdo->prepare('SELECT * FROM tu_lieu WHERE id=?');
    $stmt->execute([$id]); $archive = $stmt->fetch();
    if (!$archive || ($archive['trang_thai'] !== 'da_xuat_ban' &&
        (!$viewer || (!in_array($viewer['vai_tro'], ['admin','reviewer'], true) && (int)$archive['nguoi_tao_id'] !== (int)$viewer['id']))))
        jsonError('Không tìm thấy tư liệu.', 404);
    if (!checkFpicAccess($archive['cap_do_truy_cap'], $viewer)) jsonError('Bạn không đủ quyền xem ảnh của tư liệu này.', 403);
    return $archive;
}

function supplementaryImages(PDO $pdo, int $id): array {
    $stmt = $pdo->prepare("SELECT id, ten_file_goc, chu_thich_file, nguon_anh, thu_tu, dung_luong_bytes,
        dinh_dang_mime FROM tep_dinh_kem WHERE tu_lieu_id=? AND vai_tro_anh='anh_phu' AND loai_file='image'
        ORDER BY thu_tu ASC, id ASC");
    $stmt->execute([$id]);
    return $stmt->fetchAll();
}

function supplementaryUpload(array $file): array {
    $error = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if (in_array($error, [UPLOAD_ERR_INI_SIZE,UPLOAD_ERR_FORM_SIZE], true)) jsonError('Ảnh vượt giới hạn 10 MB.', 413);
    if ($error !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null) || !is_uploaded_file($file['tmp_name']))
        jsonError('Tệp ảnh tải lên không hợp lệ.', 422);
    $size = (int)($file['size'] ?? 0);
    if ($size < 1 || $size > 10 * 1024 * 1024) jsonError('Mỗi ảnh phải có dung lượng từ 1 byte đến 10 MB.', 413);
    if (!is_string($file['name'] ?? null)) jsonError('Tên tệp không hợp lệ.', 422);
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $types = ['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp'];
    if (!isset($types[$extension])) jsonError('Chỉ nhận ảnh JPEG, PNG hoặc WebP.', 422);
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $info = @getimagesize($file['tmp_name']);
    if ($mime !== $types[$extension] || !$info || ($info['mime'] ?? '') !== $mime ||
        $info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > 20000000)
        jsonError('Nội dung ảnh không hợp lệ hoặc vượt 20 triệu điểm ảnh.', 422);
    // Decode the image too, rather than trusting its header or a client MIME declaration.
    $decoded = match ($mime) {
        'image/jpeg'=>@imagecreatefromjpeg($file['tmp_name']),
        'image/png'=>@imagecreatefrompng($file['tmp_name']),
        'image/webp'=>@imagecreatefromwebp($file['tmp_name']),
    };
    if (!$decoded) jsonError('Không thể đọc nội dung ảnh.', 422);
    imagedestroy($decoded);
    return [$extension === 'jpeg' ? 'jpg' : $extension, $mime, $size];
}
