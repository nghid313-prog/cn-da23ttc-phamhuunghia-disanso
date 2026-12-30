<?php
/**
 * API: Tư liệu di sản văn hóa
 *
 * GET  /api/tu-lieu/                - Danh sách, phân trang, lọc, tìm kiếm (công khai/FPIC)
 * GET  /api/tu-lieu/?id=<id>        - Chi tiết tư liệu (kèm tệp đính kèm, QR, audit log)
 * POST /api/tu-lieu/                - Thêm mới (admin/reviewer/scholar)
 * PUT  /api/tu-lieu/?id=<id>        - Sửa (admin/reviewer)
 * DELETE /api/tu-lieu/?id=<id>      - Xóa mềm (admin)
 *
 * Nhóm tệp đính kèm (action=files):
 * GET  /api/tu-lieu/?id=<id>&action=files   - Lấy danh sách tệp của tư liệu
 * POST /api/tu-lieu/?action=add-file        - Thêm tệp (admin, multipart/form-data)
 * DELETE /api/tu-lieu/?action=del-file&fid= - Xóa tệp (admin)
 *
 * Hành động thẩm định (action=review):
 * POST /api/tu-lieu/?action=submit          - Gửi thẩm định (scholar)
 * POST /api/tu-lieu/?action=approve&id=     - Phê duyệt (reviewer/admin)
 * POST /api/tu-lieu/?action=reject&id=      - Từ chối (reviewer/admin)
 * POST /api/tu-lieu/?action=publish&id=     - Xuất bản (admin)
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/qr_url.php';
require_once __DIR__ . '/../helpers/qr_publication.php';
require_once __DIR__ . '/../helpers/qr_translation.php';
require_once __DIR__ . '/../helpers/video.php';
require_once __DIR__ . '/../helpers/linked_videos.php';
require_once __DIR__ . '/../helpers/supplementary_images.php';

require_once __DIR__ . '/../helpers/delete_guard.php';
setCorsHeaders();

$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id'])  ? (int)$_GET['id']  : 0;
$action = $_GET['action'] ?? '';
$pdo    = getDB();
$user   = getAuthUser(); // nullable – công khai có thể xem open_access

// <video> không gửi Bearer header. Dùng cùng cookie HttpOnly của phiên đăng nhập.
if (in_array($method, ['GET', 'HEAD'], true) && $action === 'stream-video') {
    $fileId = (int)($_GET['fid'] ?? 0);
    if ($fileId <= 0) jsonError('Mã video không hợp lệ.', 422);
    $stmt = $pdo->prepare("SELECT f.duong_dan_luu_tru, f.la_master_file,
        t.trang_thai, t.cap_do_truy_cap, t.nguoi_tao_id
        FROM tep_dinh_kem f JOIN tu_lieu t ON t.id = f.tu_lieu_id
        WHERE f.id = ? AND f.loai_file = 'video' AND f.dinh_dang_mime = 'video/mp4' LIMIT 1");
    $stmt->execute([$fileId]);
    $video = $stmt->fetch();
    if (!$video) jsonError('Không tìm thấy video.', 404);
    $viewer = videoSessionUser($pdo, $user);
    if ($video['trang_thai'] !== 'da_xuat_ban' &&
        (!$viewer || (!in_array($viewer['vai_tro'], ['admin', 'reviewer'], true) &&
        (int)$video['nguoi_tao_id'] !== (int)$viewer['id']))) {
        jsonError('Không tìm thấy video.', 404);
    }
    if (!checkFpicAccess($video['cap_do_truy_cap'], $viewer))
        jsonError('Bạn không đủ quyền xem video này.', 403);
    if ((int)$video['la_master_file'] === 1 &&
        (!$viewer || !in_array($viewer['vai_tro'], ['admin', 'reviewer'], true)))
        jsonError('Bản gốc không được phát công khai.', 403);

    $relative = $video['duong_dan_luu_tru'];
    if (!preg_match('~^uploads/video/[a-f0-9]{32}\.mp4$~', $relative)) jsonError('Không tìm thấy video.', 404);
    $path = realpath(__DIR__ . '/../../' . $relative);
    $dir = realpath(__DIR__ . '/../../uploads/video');
    if (!$path || !$dir || !str_starts_with($path, $dir . DIRECTORY_SEPARATOR) || !is_file($path))
        jsonError('Tệp video không còn trên máy chủ.', 404);
    $size = filesize($path);
    if ($size === false || $size <= 0) jsonError('Tệp video không hợp lệ.', 404);
    $handle = fopen($path, 'rb');
    if (!$handle) jsonError('Không thể mở tệp video.', 500);
    $start = 0;
    $end = $size - 1;
    $range = $_SERVER['HTTP_RANGE'] ?? '';
    if ($range !== '') {
        if (!preg_match('/^bytes=(\d*)-(\d*)$/', $range, $matches) || ($matches[1] === '' && $matches[2] === '')) {
            fclose($handle); header("Content-Range: bytes */$size"); jsonError('Khoảng byte không hợp lệ.', 416);
        }
        if ($matches[1] === '') {
            $suffix = (int)$matches[2];
            $start = max(0, $size - $suffix);
        } else {
            $start = (int)$matches[1];
            if ($matches[2] !== '') $end = min($end, (int)$matches[2]);
        }
        if ($start >= $size || $end < $start) {
            fclose($handle); header("Content-Range: bytes */$size"); jsonError('Khoảng byte không hợp lệ.', 416);
        }
        http_response_code(206);
        header("Content-Range: bytes $start-$end/$size");
    }
    header('Content-Type: video/mp4');
    header('Content-Disposition: inline');
    header('Accept-Ranges: bytes');
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    header('Content-Length: ' . ($end - $start + 1));
    if ($method !== 'HEAD') {
        fseek($handle, $start);
        for ($remaining = $end - $start + 1; $remaining > 0 && !connection_aborted();) {
            $chunk = fread($handle, min(1024 * 1024, $remaining));
            if ($chunk === false || $chunk === '') break;
            echo $chunk;
            $remaining -= strlen($chunk);
            flush();
        }
    }
    fclose($handle);
    exit;
}

// ══════════════════════════════════════════════════════════════════════
// GET
// ══════════════════════════════════════════════════════════════════════
if ($method === 'GET') {

    // Danh sách tệp đính kèm của một tư liệu
    if ($action === 'files' && $id > 0) {
        $tu = fetchTuLieu($pdo, $id);
        if (!$tu) jsonError('Không tìm thấy tư liệu.', 404);
        if ($tu['trang_thai'] !== 'da_xuat_ban' && (!$user || !in_array($user['vai_tro'], ['admin','reviewer'], true) && $tu['nguoi_tao_id'] != $user['id']))
            jsonError('Không tìm thấy tư liệu.', 404);
        if (!checkFpicAccess($tu['cap_do_truy_cap'], $user))
            jsonError('Bạn không đủ quyền truy cập tư liệu này (FPIC).', 403);

        $stmt = $pdo->prepare("
            SELECT id, ten_file_goc, loai_file, dinh_dang_mime, dung_luong_bytes,
                   la_master_file, chu_thich_file, thu_tu, created_at
            FROM tep_dinh_kem WHERE tu_lieu_id = ? AND COALESCE(vai_tro_anh,'') <> 'anh_phu' ORDER BY thu_tu ASC, id ASC
        ");
        $stmt->execute([$id]);
        jsonOk(['data' => $stmt->fetchAll()]);
    }

    // Chi tiết 1 tư liệu
    if ($id > 0) {
        $tu = fetchTuLieuFull($pdo, $id);
        if (!$tu) jsonError('Không tìm thấy tư liệu.', 404);
        if ($tu['trang_thai'] !== 'da_xuat_ban' && (!$user || !in_array($user['vai_tro'], ['admin','reviewer'], true) && $tu['nguoi_tao_id'] != $user['id']))
            jsonError('Không tìm thấy tư liệu.', 404);
        if (!checkFpicAccess($tu['cap_do_truy_cap'], $user))
            jsonError('Tư liệu này được bảo vệ theo quy định FPIC. Vui lòng đăng nhập với cấp độ truy cập phù hợp.', 403);

        $tu['video_lien_ket'] = linkedVideosDecode($tu['video_lien_ket'] ?? null);

        // Tăng lượt xem
        $pdo->prepare("UPDATE tu_lieu SET luot_xem = luot_xem + 1 WHERE id = ?")->execute([$id]);

        // Lấy tệp đính kèm
        $stmtF = $pdo->prepare("SELECT * FROM tep_dinh_kem WHERE tu_lieu_id = ? AND COALESCE(vai_tro_anh,'') <> 'anh_phu' ORDER BY thu_tu ASC");
        $stmtF->execute([$id]);
        $tu['tep_dinh_kem'] = $stmtF->fetchAll();
        $tu['anh_phu'] = supplementaryImages($pdo, $id);

        // Lấy QR Code
        $stmtQ = $pdo->prepare("
            SELECT id, ma_qr_token, kieu_tem, duong_dan_dich, kich_thuoc_tem,
                   trang_thai_in, luot_quet, ngay_quet_cuoi, revoked_at
            FROM qr_registry WHERE tu_lieu_id = ?
        ");
        $stmtQ->execute([$id]);
        $tu['qr_codes'] = $stmtQ->fetchAll();
        foreach ($tu['qr_codes'] as &$qrCode) {
            $qrCode['duong_dan_dich'] = qrPublicUrl($qrCode['ma_qr_token']);
        }
        unset($qrCode);

        // Lấy audit log (nếu là admin/reviewer)
        if ($user && in_array($user['vai_tro'], ['admin','reviewer'], true)) {
            $stmtA = $pdo->prepare("
                SELECT n.hanh_dong, n.ghi_chu_bien_ban, n.created_at,
                       u.ho_ten, u.vai_tro
                FROM nhat_ky_kiem_duyet n
                JOIN nguoi_dung u ON u.id = n.nguoi_thuc_hien_id
                WHERE n.tu_lieu_id = ? ORDER BY n.created_at ASC
            ");
            $stmtA->execute([$id]);
            $tu['audit_log'] = $stmtA->fetchAll();
        }

        jsonOk(['data' => $tu]);
    }

    // ── Danh sách có lọc, phân trang ─────────────────────────────────────
    $page      = max(1, (int)($_GET['page'] ?? 1));
    $perPage   = min(50, max(1, (int)($_GET['per_page'] ?? 12)));
    $danTocId  = (int)($_GET['dan_toc_id'] ?? 0);
    $chuDeId   = (int)($_GET['chu_de_id']  ?? 0);
    $loaiDinhDang = $_GET['loai_dinh_dang'] ?? '';
    $capDoTruyCapFilter = $_GET['cap_do'] ?? '';
    $trangThaiFilter    = $_GET['trang_thai'] ?? 'da_xuat_ban';
    $keyword   = trim($_GET['q'] ?? '');
    $sortBy    = in_array($_GET['sort'] ?? '', ['luot_xem','luot_tai','ngay_xuat_ban','ten_tu_lieu']) ? $_GET['sort'] : 'ngay_xuat_ban';
    $sortDir   = strtoupper($_GET['dir'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC';
    $adminNewest = ($_GET['admin_order'] ?? '') === 'created';
    if ($adminNewest) requireAdmin();
    $orderSql = $adminNewest ? 't.created_at DESC, t.id DESC' : "t.`$sortBy` $sortDir";

    $where  = ['1=1'];
    $params = [];

    // Người dùng thường chỉ thấy tư liệu đã xuất bản
    if (!$user || in_array($user['vai_tro'], ['reader','scholar'], true)) {
        $where[] = "t.trang_thai = 'da_xuat_ban'";
    } elseif ($trangThaiFilter && $trangThaiFilter !== 'all') {
        $where[] = "t.trang_thai = ?";
        $params[] = $trangThaiFilter;
    }

    // Lọc theo cấp FPIC mà user có thể thấy
    if (!$user) {
        $where[] = "t.cap_do_truy_cap = 'open_access'";
    } elseif ($user['cap_fpic_duoc_phep'] === 'level_1_open') {
        $where[] = "t.cap_do_truy_cap = 'open_access'";
    } elseif ($user['cap_fpic_duoc_phep'] === 'level_2_academic') {
        $where[] = "t.cap_do_truy_cap IN ('open_access', 'academic_only')";
    }
    // level_3_sacred hoặc admin – thấy tất cả

    if ($danTocId) { $where[] = 't.dan_toc_id = ?';   $params[] = $danTocId; }
    if ($chuDeId)  { $where[] = 't.chu_de_id = ?';    $params[] = $chuDeId;  }
    if ($loaiDinhDang) {
        $validLD = ['audio_lossless','scan_8k','doc_manuscript','video_field_4k','3d_mesh','hinh_anh'];
        if (!in_array($loaiDinhDang, $validLD, true)) jsonError('loai_dinh_dang không hợp lệ.', 422);
        $where[] = 't.loai_dinh_dang = ?'; $params[] = $loaiDinhDang;
    }

    if ($keyword !== '') {
        // Literal words also find short Vietnamese names and hyphenated names.
        // Boolean full-text operators and minimum token lengths hid valid records.
        foreach (preg_split('/\s+/u', $keyword, -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $where[] = "CONCAT_WS(' ', t.ten_tu_lieu, t.ten_ban_dia, t.dc_title,
                t.dc_subject, t.dc_description, t.dc_creator, t.ma_tiep_nhan) LIKE ? ESCAPE '!'";
            $params[] = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $word) . '%';
        }
    }

    $whereStr = implode(' AND ', $where);
    $offset   = ($page - 1) * $perPage;

    $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM tu_lieu t WHERE $whereStr");
    $cntStmt->execute($params);
    $total = (int)$cntStmt->fetchColumn();

    $stmt = $pdo->prepare("
        SELECT t.id, t.ma_tiep_nhan, t.ten_tu_lieu, t.ten_ban_dia,
               t.loai_dinh_dang, t.cap_do_truy_cap, t.trang_thai,
               t.anh_chinh, t.dc_creator, t.dc_date, t.dc_coverage_spatial,
               LEFT(t.dc_description, 600) AS dc_description, t.dan_toc_id, t.chu_de_id,
               t.luot_xem, t.luot_tai, t.ngay_xuat_ban, t.created_at,
               d.ten_dan_toc, d.ma_dan_toc,
               c.ten_chu_de, c.ma_chu_de, c.icon AS chu_de_icon
        FROM tu_lieu t
        JOIN dan_toc d ON d.id = t.dan_toc_id
        JOIN chu_de  c ON c.id = t.chu_de_id
        WHERE $whereStr
        ORDER BY $orderSql
        LIMIT $perPage OFFSET $offset
    ");
    $stmt->execute($params);

    jsonOk([
        'data'       => $stmt->fetchAll(),
        'pagination' => paginate($total, $page, $perPage),
        'filters'    => compact('danTocId','chuDeId','loaiDinhDang','keyword','sortBy','sortDir'),
    ]);
}

// ══════════════════════════════════════════════════════════════════════
// POST – Thêm mới / Các action đặc biệt
// ══════════════════════════════════════════════════════════════════════
if ($method === 'POST') {

    // Gửi thẩm định
    if ($action === 'submit') {
        $user = requireAuth();
        if ($id <= 0) jsonError('Thiếu tham số id.', 422);
        $tu = fetchTuLieu($pdo, $id);
        if (!$tu) jsonError('Không tìm thấy tư liệu.', 404);
        if ($tu['nguoi_tao_id'] != $user['id'] && $user['vai_tro'] !== 'admin')
            jsonError('Bạn không có quyền gửi thẩm định tư liệu này.', 403);
        if ($tu['trang_thai'] !== 'nhap')
            jsonError("Tư liệu phải ở trạng thái 'nháp' để gửi thẩm định.", 409);

        $pdo->prepare("UPDATE tu_lieu SET trang_thai = 'cho_duyet' WHERE id = ?")->execute([$id]);
        logAudit($pdo, $id, $user['id'], 'gui_tham_dinh', 'Người biên mục gửi hồ sơ lên Hội đồng thẩm định.');
        jsonOk(['message' => 'Đã gửi hồ sơ lên Hội đồng thẩm định thành công.']);
    }

    // Approval and publish share one atomic server-side path, including default QR.
    if ($action === 'approve' || $action === 'publish') {
        $user = $action === 'publish' ? requireSuperAdmin() : requireAdmin();
        if ($id <= 0) jsonError('Thiếu ID tư liệu.',422);
        if (!fetchTuLieu($pdo,$id)) jsonError('Không tìm thấy tư liệu.',404);
        $body=getJsonBody();
        try {
            $qr=publishArchive($pdo,$id,(int)$user['id'],$action==='approve'?'phe_duyet':'xuat_ban',is_string($body['ghi_chu']??null)?$body['ghi_chu']:null);
            jsonOk(['message'=>'Đã xuất bản tư liệu và bảo đảm có QR mặc định.','qr'=>$qr]);
        } catch(Throwable $e) {
            error_log('Publish and QR failed: '.$e->getMessage());
            jsonError('Không thể hoàn tất xuất bản và cấp QR. Thay đổi đã được hoàn tác; hãy thử lại.',500);
        }
    }

    // Từ chối
    if ($action === 'reject') {
        $user = requireAdmin();
        if ($id <= 0) jsonError('Thiếu tham số id.', 422);
        if (!fetchTuLieu($pdo, $id)) jsonError('Không tìm thấy tư liệu.', 404);
        $body = getJsonBody();
        $lyDo = trim($body['ly_do'] ?? '');
        if (!$lyDo) jsonError('Cần nhập lý do từ chối.', 422);
        $pdo->prepare("UPDATE tu_lieu SET trang_thai = 'tu_choi', ly_do_tu_choi = ? WHERE id = ?")->execute([$lyDo, $id]);
        logAudit($pdo, $id, $user['id'], 'tu_choi', $lyDo);
        jsonOk(['message' => 'Đã từ chối tư liệu.']);
    }

    // Thêm tệp đính kèm (multipart/form-data)
    if ($action === 'add-file') {
        $user = requireSuperAdmin();
        $postLimit = iniSizeBytes((string)ini_get('post_max_size'));
        if ($postLimit > 0 && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > $postLimit)
            jsonError('Yêu cầu vượt post_max_size của PHP (' . ini_get('post_max_size') . '). Video tối đa ' .
                round(videoUploadLimitBytes() / 1048576, 1) . ' MB.', 413);
        $tuLieuId = (int)($_POST['tu_lieu_id'] ?? 0);
        if ($tuLieuId <= 0) jsonError('Thiếu tu_lieu_id.', 422);
        $archive = fetchTuLieu($pdo, $tuLieuId);
        if (!$archive) jsonError('Không tìm thấy tư liệu.', 404);
        if (!isset($_FILES['file'])) jsonError('Vui lòng chọn tệp để tải lên.', 422);
        $uploadError = (int)$_FILES['file']['error'];
        if (in_array($uploadError, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true))
            jsonError('Tệp vượt upload_max_filesize của PHP (' . ini_get('upload_max_filesize') . ').', 413);
        if ($uploadError !== UPLOAD_ERR_OK) jsonError('Tải tệp thất bại. Vui lòng thử lại.', 422);
        if (!is_string($_FILES['file']['name'] ?? null) ||
            !is_string($_FILES['file']['tmp_name'] ?? null) ||
            !is_uploaded_file($_FILES['file']['tmp_name']))
            jsonError('Tệp tải lên không hợp lệ.', 422);

        $loaiFile = $_POST['loai_file'] ?? 'document';
        if (!is_string($loaiFile)) jsonError('Loại tệp không hợp lệ.', 422);
        $masterValue = $_POST['la_master_file'] ?? '0';
        if (!in_array($masterValue, ['0', '1'], true)) jsonError('Lựa chọn tệp gốc không hợp lệ.', 422);
        $isMasterFile = $masterValue === '1';
        $allowedExtensions = [
            'audio' => ['flac','wav','mp3'], 'image' => ['tiff','tif','jpg','jpeg','png','webp'],
            'video' => ['mp4'], 'document' => ['pdf'], 'model_3d' => ['glb'],
        ];
        if (!isset($allowedExtensions[$loaiFile])) jsonError('Loại tệp không hợp lệ.', 422);
        $origName = basename((string)$_FILES['file']['name']);
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExtensions[$loaiFile], true)) jsonError('Định dạng tệp không phù hợp.', 422);
        if ($loaiFile === 'video') {
            $videoLimit = videoUploadLimitBytes();
            if ((int)$_FILES['file']['size'] <= 0 || (int)$_FILES['file']['size'] > $videoLimit)
                jsonError('Video MP4 phải nhỏ hơn hoặc bằng ' . round($videoLimit / 1048576, 1) .
                    ' MB theo cấu hình PHP hiện tại.', 413);
        } elseif ((int)$_FILES['file']['size'] <= 0 || (int)$_FILES['file']['size'] > 50 * 1024 * 1024) {
            jsonError('Tệp phải có dung lượng từ 1 byte đến 50 MB.', 422);
        }
        $isMainImage = $loaiFile === 'image' && ($_POST['set_as_main'] ?? '') === '1';
        if ($isMainImage && ((int)$_FILES['file']['size'] > 10 * 1024 * 1024 ||
            !in_array($ext, ['jpg','jpeg','png','webp'], true)))
            jsonError('Ảnh chính phải là JPEG, PNG hoặc WebP, dung lượng tối đa 10 MB.', 422);

        $uploadDir = __DIR__ . '/../../uploads/' . $loaiFile . '/';
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) jsonError('Không thể tạo thư mục lưu tệp.', 500);

        $safeName = bin2hex(random_bytes(16)) . '.' . $ext;
        $destPath = $uploadDir . $safeName;

        if (!move_uploaded_file($_FILES['file']['tmp_name'], $destPath))
            jsonError('Không thể lưu file.', 500);

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($destPath) ?: 'application/octet-stream';
        $audioMimes = [
            'mp3' => ['audio/mpeg', 'audio/mp3'],
            'wav' => ['audio/x-wav', 'audio/wav', 'audio/wave', 'audio/vnd.wave'],
            'flac' => ['audio/flac', 'audio/x-flac'],
        ];
        if (($loaiFile === 'image' && !str_starts_with($mime, 'image/')) ||
            ($loaiFile === 'document' && $mime !== 'application/pdf') ||
            ($loaiFile === 'audio' && (!in_array($mime, $audioMimes[$ext], true) || !hasAudioSignature($destPath, $ext))) ||
            ($loaiFile === 'video' && (!in_array($mime, ['video/mp4', 'application/mp4'], true) || !isBrowserPlayableMp4($destPath)))) {
            unlink($destPath);
            jsonError($loaiFile === 'video'
                ? 'Video phải là MP4 có hình H.264 và âm thanh AAC (nếu có); tệp này không phát được trên trình duyệt.'
                : 'Nội dung tệp không đúng định dạng đã chọn.', 422);
        }
        if ($isMainImage) {
            $imageMimes = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
                'png' => 'image/png', 'webp' => 'image/webp'];
            $dimensions = @getimagesize($destPath);
            if ($mime !== $imageMimes[$ext] || !is_array($dimensions) ||
                ($dimensions[0] ?? 0) < 1 || ($dimensions[1] ?? 0) < 1 ||
                ($dimensions['mime'] ?? '') !== $imageMimes[$ext]) {
                unlink($destPath);
                jsonError('Nội dung ảnh không đúng định dạng JPEG, PNG hoặc WebP đã chọn.', 422);
            }
        }
        if ($loaiFile === 'video') $mime = 'video/mp4';
        $size     = filesize($destPath);
        $checksum = hash_file('sha256', $destPath);
        $relPath  = 'uploads/' . $loaiFile . '/' . $safeName;

        $stmt = $pdo->prepare("
            INSERT INTO tep_dinh_kem
                (tu_lieu_id, ten_file_goc, duong_dan_luu_tru, loai_file, dinh_dang_mime,
                 dung_luong_bytes, checksum_sha256, la_master_file, chu_thich_file, thu_tu)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $isPreview = $loaiFile === 'audio' && !$isMasterFile;
        try {
            $pdo->beginTransaction();
            $stmt->execute([
                $tuLieuId, $origName, $relPath, $loaiFile, $mime, $size, $checksum,
                $isMasterFile ? 1 : 0,
                $_POST['chu_thich_file'] ?? null,
                (int)($_POST['thu_tu'] ?? 0),
            ]);
            $fileId = (int)$pdo->lastInsertId();
            if ($isPreview) {
                $pdo->prepare('UPDATE tu_lieu SET audio_preview = ? WHERE id = ?')->execute([$relPath, $tuLieuId]);
            }
            if ($isMainImage) {
                $update = $pdo->prepare('UPDATE tu_lieu SET anh_chinh = ? WHERE id = ? AND anh_chinh <=> ?');
                $update->execute([$relPath, $tuLieuId, $archive['anh_chinh']]);
                if ($update->rowCount() !== 1) throw new RuntimeException('Ảnh chính đã thay đổi trong phiên khác.');
                // Giữ ảnh cũ trong tệp đính kèm; không xóa tệp có thể còn được tham chiếu.
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            unlink($destPath);
            error_log('Archive upload failed: ' . $e->getMessage());
            jsonError('Không thể lưu thông tin tệp. Vui lòng thử lại.', 500);
        }
        jsonOk(['message' => 'Đã tải tệp lên thành công.', 'id' => $fileId,
            'audio_preview' => $isPreview ? $relPath : null,
            'anh_chinh' => $isMainImage ? $relPath : null], 201);
    }

    // ── Thêm mới tư liệu ─────────────────────────────────────────────────
    $user = requireAuth();
    if (!in_array($user['vai_tro'], ['admin','reviewer','scholar'], true))
        jsonError('Chỉ học giả trở lên mới có thể thêm tư liệu.', 403);

    $body = getJsonBody();
    $publishNow = ($body['publish_now'] ?? false) === true || ($body['trang_thai'] ?? '') === 'da_xuat_ban';
    if ($publishNow) requireSuperAdmin();
    if (isset($body['trang_thai']) && !in_array($body['trang_thai'],['nhap','da_xuat_ban'],true)) jsonError('Trạng thái tạo mới không hợp lệ.',422);
    foreach (['ten_tu_lieu','dan_toc_id','chu_de_id','loai_dinh_dang'] as $f)
        if (empty($body[$f])) jsonError("Thiếu trường bắt buộc: $f", 422);
    validateArchiveFields($pdo, $body);
    if (array_key_exists('video_lien_ket', $body)) {
        try { $body['video_lien_ket'] = json_encode(linkedVideosValidate($body['video_lien_ket']), JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR); }
        catch (InvalidArgumentException $e) { jsonError($e->getMessage(), 422); }
    }

    // Tạo mã tiếp nhận tự động
    $maTiepNhan = generateMaTiepNhan($pdo, (int)$body['dan_toc_id']);

    $dcFields = ['dc_title','dc_creator','dc_contributor','dc_publisher','dc_date','dc_format',
                 'dc_identifier','dc_language','dc_coverage_spatial','dc_rights','dc_subject',
                 'dc_source','dc_description','gioi_thieu_en','ten_tu_lieu_en','qr_metadata_en','dc_type','dc_relation'];
    $extras   = ['toa_do_gps','thiet_bi_so_hoa','don_vi_luu_tru_goc','trich_loi_nghe_nhan',
                 'y_nghia_nghe_thuat','cap_do_truy_cap','anh_chinh','audio_preview','mo_hinh_3d_url',
                 'ten_ban_dia','video_lien_ket'];
    $allFields = array_merge($dcFields, $extras);

    $setCols = ['ma_tiep_nhan','ten_tu_lieu','dan_toc_id','chu_de_id','loai_dinh_dang','nguoi_tao_id','trang_thai'];
    $setVals = [$maTiepNhan, trim($body['ten_tu_lieu']), (int)$body['dan_toc_id'],
                (int)$body['chu_de_id'], $body['loai_dinh_dang'], $user['id'], 'nhap'];

    foreach ($allFields as $f) {
        if (array_key_exists($f, $body)) {
            $setCols[] = $f;
            $setVals[] = $body[$f];
        }
    }

    $placeholders = implode(', ', array_fill(0, count($setCols), '?'));
    $colNames     = implode(', ', array_map(fn($c) => "`$c`", $setCols));

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("INSERT INTO tu_lieu ($colNames) VALUES ($placeholders)");
        $stmt->execute($setVals);
        $newId = (int)$pdo->lastInsertId();
        logAudit($pdo, $newId, $user['id'], 'tao_moi', 'Tạo hồ sơ tư liệu mới.');
        $qr=$publishNow ? publishArchive($pdo,$newId,(int)$user['id']) : null;
        $pdo->commit();
        jsonOk(['message'=>$publishNow?'Đã tạo, xuất bản tư liệu và cấp QR.':'Thêm tư liệu thành công.','id'=>$newId,'ma_tiep_nhan'=>$maTiepNhan,'trang_thai'=>$publishNow?'da_xuat_ban':'nhap','qr'=>$qr],201);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('Create/publish archive failed: '.$e->getMessage());
        jsonError('Không thể tạo hoặc xuất bản tư liệu và cấp QR. Không có thay đổi nào được lưu.',500);
    }
}

// ══════════════════════════════════════════════════════════════════════
// PUT – Sửa tư liệu
// ══════════════════════════════════════════════════════════════════════
if ($method === 'PUT') {
    $user = requireAdmin();
    if ($id <= 0) jsonError('Thiếu tham số id.', 422);
    $existingArchive = fetchTuLieu($pdo, $id);
    if (!$existingArchive) jsonError('Không tìm thấy tư liệu.', 404);
    $body = getJsonBody();
    $nextState=$body['trang_thai']??null;
    if ($nextState!==null) {
        requireSuperAdmin();
        if (!in_array($nextState,['nhap','da_xuat_ban'],true)) jsonError('Trạng thái không hợp lệ.',422);
    }
    validateArchiveFields($pdo, $body, $existingArchive);
    if (array_key_exists('video_lien_ket', $body)) {
        try { $body['video_lien_ket'] = json_encode(linkedVideosValidate($body['video_lien_ket'], linkedVideosDecode($existingArchive['video_lien_ket'] ?? null)), JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR); }
        catch (InvalidArgumentException $e) { jsonError($e->getMessage(), 422); }
    }

    $allowed = ['ten_tu_lieu','ten_ban_dia','dan_toc_id','chu_de_id','loai_dinh_dang',
                'dc_title','dc_creator','dc_contributor','dc_publisher','dc_date','dc_format',
                'dc_identifier','dc_language','dc_coverage_spatial','dc_rights','dc_subject',
                'dc_source','dc_description','gioi_thieu_en','ten_tu_lieu_en','qr_metadata_en','dc_type','dc_relation',
                'toa_do_gps','thiet_bi_so_hoa','don_vi_luu_tru_goc','trich_loi_nghe_nhan',
                'y_nghia_nghe_thuat','cap_do_truy_cap','anh_chinh','audio_preview','mo_hinh_3d_url','video_lien_ket'];

    $fields = []; $params = [];
    foreach ($allowed as $f) {
        if (array_key_exists($f, $body)) {
            $fields[] = "`$f` = ?";
            $params[] = $body[$f];
        }
    }
    if (empty($fields) && $nextState===null) jsonError('Không có dữ liệu cần cập nhật.',422);
    try {
        $pdo->beginTransaction();
        $locked=$pdo->prepare('SELECT * FROM tu_lieu WHERE id=? FOR UPDATE');$locked->execute([$id]);$current=$locked->fetch();
        if (!$current) {$pdo->rollBack();jsonError('Không tìm thấy tư liệu.',404);}
        if ($fields) {$params[]=$id;$pdo->prepare('UPDATE tu_lieu SET '.implode(', ',$fields).' WHERE id=?')->execute($params);}
        $qr=null;
        if ($nextState==='da_xuat_ban') $qr=publishArchive($pdo,$id,(int)$user['id']);
        elseif ($nextState==='nhap') $pdo->prepare("UPDATE tu_lieu SET trang_thai='nhap' WHERE id=?")->execute([$id]);
        elseif ($current['trang_thai']==='da_xuat_ban') $qr=qrEnsureDefault($pdo,$current);
        logAudit($pdo,$id,$user['id'],'sua_doi','Chỉnh sửa hồ sơ tư liệu.');
        $pdo->commit();jsonOk(['message'=>'Cập nhật tư liệu thành công.','qr'=>$qr]);
    } catch(Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();error_log('Archive update/QR failed: '.$e->getMessage());
        jsonError('Không thể lưu tư liệu và QR. Thay đổi đã được hoàn tác.',500);
    }
}

// ══════════════════════════════════════════════════════════════════════
// DELETE
// ══════════════════════════════════════════════════════════════════════
if ($method === 'DELETE') {
    requireDeletePermission();
    // Xóa tệp đính kèm
    if ($action === 'del-file') {
        requireSuperAdmin();
        $fid = (int)($_GET['fid'] ?? 0);
        if ($fid <= 0) jsonError('Thiếu tham số fid.', 422);
        $file = $pdo->prepare('SELECT tu_lieu_id, duong_dan_luu_tru, vai_tro_anh FROM tep_dinh_kem WHERE id = ?');
        $file->execute([$fid]);
        $storedFile = $file->fetch();
        if (!$storedFile) jsonError('Không tìm thấy tệp.', 404);
        if (($storedFile['vai_tro_anh'] ?? '') === 'anh_phu') jsonError('Dùng mục Ảnh phụ của tư liệu để xóa riêng ảnh này.',422);
        $stmt = $pdo->prepare("DELETE FROM tep_dinh_kem WHERE id = ?");
        $pdo->beginTransaction();
        try {
            $stmt->execute([$fid]);
            $pdo->prepare('UPDATE tu_lieu SET audio_preview = NULL WHERE id = ? AND audio_preview = ?')
                ->execute([$storedFile['tu_lieu_id'], $storedFile['duong_dan_luu_tru']]);
            $pdo->prepare('UPDATE tu_lieu SET anh_chinh = NULL WHERE id = ? AND anh_chinh = ?')
                ->execute([$storedFile['tu_lieu_id'], $storedFile['duong_dan_luu_tru']]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Archive file delete failed: ' . $e->getMessage());
            jsonError('Không thể xóa tệp. Vui lòng thử lại.', 500);
        }
        removeStoredFile($pdo, $storedFile['duong_dan_luu_tru']);
        jsonOk(['message' => 'Đã xóa tệp đính kèm.']);
    }

    if ($action !== '') jsonError('Thao tác không hợp lệ.', 422);
    if ($id <= 0) jsonError('Thiếu tham số id.', 422);
    $paths = [];
    try {
        $pdo->beginTransaction();
        $query = $pdo->prepare('SELECT * FROM tu_lieu WHERE id=? FOR UPDATE');
        $query->execute([$id]); $archive = $query->fetch();
        if (!$archive) { $pdo->rollBack(); jsonError('Không tìm thấy tư liệu.', 404); }
        $query = $pdo->prepare('SELECT duong_dan_luu_tru FROM tep_dinh_kem WHERE tu_lieu_id=? FOR UPDATE');
        $query->execute([$id]); $paths = $query->fetchAll(PDO::FETCH_COLUMN);
        foreach ($archive as $value) if (is_string($value) && str_starts_with($value, 'uploads/')) $paths[]=$value;
        $query = $pdo->prepare('SELECT ma_qr_token FROM qr_registry WHERE tu_lieu_id=? FOR UPDATE');
        $query->execute([$id]);
        $remember = $pdo->prepare('INSERT IGNORE INTO qr_tu_lieu_da_xoa (ma_qr_token) VALUES (?)');
        foreach ($query->fetchAll(PDO::FETCH_COLUMN) as $token) $remember->execute([$token]);
        // Existing FK cascades remove attachments, favorites, review logs and QR records;
        // QR scan logs cascade from qr_registry. All belong to this transaction.
        $pdo->prepare('DELETE FROM tu_lieu WHERE id=?')->execute([$id]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('Archive deletion failed: ' . $e->getMessage());
        jsonError('Không thể xóa tư liệu. Không có thay đổi DB nào được lưu.', 500);
    }
    foreach (array_unique($paths) as $path) {
        try { deleteUnusedMedia($pdo, $path); }
        catch (Throwable $e) { error_log('Media retained after delete: ' . $e->getMessage()); }
    }
    jsonOk(['message' => 'Đã xóa tư liệu.']);
}

// ══════════════════════════════════════════════════════════════════════
// Helper functions
// ══════════════════════════════════════════════════════════════════════

function validateArchiveFields(PDO $pdo, array &$body, array $existing = []): void {
    try { qrValidateEnglishFields($body); }
    catch (InvalidArgumentException $e) { jsonError($e->getMessage(), 422); }
    if (array_key_exists('gioi_thieu_en', $body) &&
        (!is_string($body['gioi_thieu_en']) || mb_strlen($body['gioi_thieu_en']) > 10000))
        jsonError('Bản giới thiệu tiếng Anh phải là văn bản tối đa 10.000 ký tự.', 422);
    if (array_key_exists('ten_tu_lieu', $body) &&
        (!is_string($body['ten_tu_lieu']) || trim($body['ten_tu_lieu']) === '' || mb_strlen($body['ten_tu_lieu']) > 255))
        jsonError('Tên tư liệu phải có từ 1 đến 255 ký tự.', 422);
    if (array_key_exists('loai_dinh_dang', $body) &&
        !in_array($body['loai_dinh_dang'], ['audio_lossless','scan_8k','doc_manuscript','video_field_4k','3d_mesh','hinh_anh'], true))
        jsonError('Loại định dạng không hợp lệ.', 422);
    if (array_key_exists('cap_do_truy_cap', $body) &&
        !in_array($body['cap_do_truy_cap'], ['open_access','academic_only','sacred_restricted'], true))
        jsonError('Cấp độ truy cập không hợp lệ.', 422);
    foreach (['dan_toc_id' => 'dan_toc', 'chu_de_id' => 'chu_de'] as $field => $table) {
        if (array_key_exists($field, $body)) {
            $id = filter_var($body[$field], FILTER_VALIDATE_INT);
            if ($id === false || $id <= 0) jsonError("$field không hợp lệ.", 422);
            if ($field === 'chu_de_id' && $id === (int)($existing[$field] ?? 0)) continue;
            $stmt = $pdo->prepare("SELECT id FROM `$table` WHERE id = ? AND trang_thai = 1");
            $stmt->execute([$id]);
            if (!$stmt->fetchColumn()) jsonError("$field không tồn tại hoặc đã bị ẩn.", 422);
        }
    }
}

function iniSizeBytes(string $value): int {
    $number = (float)$value;
    $unit = strtolower(substr(trim($value), -1));
    if ($unit === 'g') $number *= 1024 * 1024 * 1024;
    elseif ($unit === 'm') $number *= 1024 * 1024;
    elseif ($unit === 'k') $number *= 1024;
    return (int)$number;
}

function videoSessionUser(PDO $pdo, ?array $bearerUser): ?array {
    if ($bearerUser) return $bearerUser;
    $token = $_COOKIE['heritage_session'] ?? '';
    if (!is_string($token) || $token === '') return null;
    $stmt = $pdo->prepare("SELECT id, vai_tro, cap_fpic_duoc_phep FROM nguoi_dung
        WHERE api_token = ? AND trang_thai = 'active'
        AND (token_het_han IS NULL OR token_het_han > NOW()) LIMIT 1");
    $stmt->execute([$token]);
    return $stmt->fetch() ?: null;
}

function hasAudioSignature(string $path, string $extension): bool {
    $handle = fopen($path, 'rb');
    if (!$handle) return false;
    $header = fread($handle, 12);
    fclose($handle);
    if ($extension === 'flac') return str_starts_with($header, 'fLaC');
    if ($extension === 'wav') return strlen($header) >= 12 && substr($header, 0, 4) === 'RIFF' && substr($header, 8, 4) === 'WAVE';
    if ($extension === 'mp3') return str_starts_with($header, 'ID3') ||
        (strlen($header) >= 2 && ord($header[0]) === 0xff && (ord($header[1]) & 0xe0) === 0xe0);
    return false;
}

function removeStoredFile(PDO $pdo, string $path): void {
    deleteUnusedMedia($pdo, $path);
}

function fetchTuLieu(PDO $pdo, int $id): ?array {
    $stmt = $pdo->prepare("SELECT * FROM tu_lieu WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function fetchTuLieuFull(PDO $pdo, int $id): ?array {
    $stmt = $pdo->prepare("
        SELECT t.*,
               d.ten_dan_toc, d.ma_dan_toc, d.nhom_ngu_he, d.anh_dai_dien AS dan_toc_anh,
               c.ten_chu_de, c.ma_chu_de, c.loai_hinh, c.icon AS chu_de_icon,
               u.ho_ten AS nguoi_tao_ten, u.hoc_ham_hoc_vi AS nguoi_tao_hoc_vi,
               r.ho_ten AS nguoi_duyet_ten
        FROM tu_lieu t
        JOIN dan_toc d ON d.id = t.dan_toc_id
        JOIN chu_de  c ON c.id = t.chu_de_id
        LEFT JOIN nguoi_dung u ON u.id = t.nguoi_tao_id
        LEFT JOIN nguoi_dung r ON r.id = t.nguoi_duyet_id
        WHERE t.id = ? LIMIT 1
    ");
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function generateMaTiepNhan(PDO $pdo, int $danTocId): string {
    $stmt = $pdo->prepare("SELECT ma_dan_toc FROM dan_toc WHERE id = ? LIMIT 1");
    $stmt->execute([$danTocId]);
    $dt   = $stmt->fetchColumn() ?: 'xx';
    $code = strtoupper(substr($dt, 0, 2));
    $year = date('Y');

    $stmt2 = $pdo->prepare("SELECT COUNT(*) FROM tu_lieu WHERE ma_tiep_nhan LIKE ?");
    $stmt2->execute(["VN-{$code}-{$year}-%"]);
    $seq  = (int)$stmt2->fetchColumn() + 1;
    return sprintf("VN-%s-%d-%04d", $code, $year, $seq);
}

function logAudit(PDO $pdo, int $tuLieuId, int $userId, string $hanhDong, ?string $ghiChu): void {
    $pdo->prepare("
        INSERT INTO nhat_ky_kiem_duyet (tu_lieu_id, nguoi_thuc_hien_id, hanh_dong, ghi_chu_bien_ban)
        VALUES (?, ?, ?, ?)
    ")->execute([$tuLieuId, $userId, $hanhDong, $ghiChu]);
}

jsonError('Phương thức không hỗ trợ.', 405);
