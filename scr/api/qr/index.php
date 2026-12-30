<?php
/** QR động gắn với tư liệu. URL công khai được dựng từ SITE_BASE_URL và token. */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/qr_url.php';
require_once __DIR__ . '/../helpers/qr_publication.php';
require_once __DIR__ . '/../helpers/delete_guard.php';

setCorsHeaders();
$pdo = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$id = (int)($_GET['id'] ?? 0);
$token = $_GET['token'] ?? '';

if ($method === 'GET' && array_key_exists('token', $_GET)) {
    if (!is_string($token) || $token === '' || strlen($token) > 64)
        jsonError('Mã QR không hợp lệ.', 404);
    $stmt = $pdo->prepare('SELECT q.id, q.tu_lieu_id, q.ma_accession, q.ma_qr_token, q.kieu_tem, q.trang_thai_in, q.revoked_at,
        t.ten_tu_lieu, t.ten_ban_dia, t.anh_chinh, t.dc_description, t.cap_do_truy_cap, t.trang_thai,
        d.ten_dan_toc, c.ten_chu_de FROM qr_registry q
        JOIN tu_lieu t ON t.id = q.tu_lieu_id JOIN dan_toc d ON d.id = t.dan_toc_id
        JOIN chu_de c ON c.id = t.chu_de_id WHERE q.ma_qr_token = ? LIMIT 1');
    $stmt->execute([$token]);
    $qr = $stmt->fetch();
    if (!$qr) {
        $deleted = $pdo->prepare('SELECT 1 FROM qr_tu_lieu_da_xoa WHERE ma_qr_token=?');
        $deleted->execute([$token]);
        if ($deleted->fetchColumn()) jsonError('Tư liệu không còn tồn tại. Mã QR này thuộc tư liệu đã được xóa.', 410);
    }
    if ($qr && $qr['revoked_at'] !== null) jsonError('Mã QR đã được thu hồi.',410);
    if (!$qr || $qr['trang_thai'] !== 'da_xuat_ban') jsonError('Mã QR không hợp lệ hoặc tư liệu chưa xuất bản.', 404);
    if (!checkFpicAccess($qr['cap_do_truy_cap'], getAuthUser()))
        jsonError('Tư liệu này được bảo vệ theo quy định FPIC. Vui lòng đăng nhập với cấp độ phù hợp.', 403);
    qrLogScan($pdo, (int)$qr['id']);
    unset($qr['trang_thai']);
    $qr['duong_dan_dich'] = qrPublicUrl($qr['ma_qr_token']);
    $qr['chi_tiet_url'] = rtrim(SITE_BASE_URL, '/') . '/chi-tiet-tu-lieu.php?id=' . $qr['tu_lieu_id'];
    jsonOk(['data' => $qr]);
}

if ($method === 'GET') {
    requireSuperAdmin();
    if ($action === 'stats') {
        $stats = $pdo->query("SELECT COUNT(*) AS tong_ma,
            COALESCE(SUM(trang_thai_in = 'da_in_tem'), 0) AS da_in_tem,
            COALESCE(SUM(trang_thai_in = 'da_dan_hien_truong'), 0) AS da_dan_hien_truong,
            COALESCE(SUM(luot_quet), 0) AS tong_luot_quet FROM qr_registry")->fetch();
        $stats['quet_30_ngay'] = (int)$pdo->query('SELECT COUNT(*) FROM nhat_ky_quet_qr WHERE thoi_gian_quet >= NOW() - INTERVAL 30 DAY')->fetchColumn();
        jsonOk(['data' => $stats]);
    }
    if ($action === 'logs') {
        if ($id <= 0) jsonError('Thiếu id QR.', 422);
        $exists = $pdo->prepare('SELECT id FROM qr_registry WHERE id = ?');
        $exists->execute([$id]);
        if (!$exists->fetchColumn()) jsonError('Không tìm thấy QR.', 404);
        $stmt = $pdo->prepare('SELECT id, thiet_bi, ngon_ngu_trinh_duyet, thoi_gian_quet FROM nhat_ky_quet_qr WHERE qr_id = ? ORDER BY id DESC LIMIT 100');
        $stmt->execute([$id]);
        jsonOk(['data' => $stmt->fetchAll()]);
    }

    $where = ['1=1']; $params = [];
    foreach (['tu_lieu_id' => 'q.tu_lieu_id', 'dan_toc_id' => 't.dan_toc_id'] as $key => $column) {
        if (isset($_GET[$key]) && (int)$_GET[$key] > 0) { $where[] = "$column = ?"; $params[] = (int)$_GET[$key]; }
    }
    foreach (['trang_thai_in' => 'q.trang_thai_in', 'kieu_tem' => 'q.kieu_tem'] as $key => $column) {
        if (!empty($_GET[$key])) { $where[] = "$column = ?"; $params[] = $_GET[$key]; }
    }
    if (($_GET['scan'] ?? '') === 'high') $where[] = 'q.luot_quet >= 1000';
    $keyword = trim((string)($_GET['q'] ?? ''));
    if ($keyword !== '') {
        $where[] = '(q.ma_accession LIKE ? OR q.ma_qr_token LIKE ? OR t.ten_tu_lieu LIKE ?)';
        array_push($params, "%$keyword%", "%$keyword%", "%$keyword%");
    }
    $whereSql = implode(' AND ', $where);
    $count = $pdo->prepare("SELECT COUNT(*) FROM qr_registry q JOIN tu_lieu t ON t.id = q.tu_lieu_id WHERE $whereSql");
    $count->execute($params);
    $total = (int)$count->fetchColumn();
    $page = max(1, (int)($_GET['page'] ?? 1));
    $perPage = min(100, max(1, (int)($_GET['per_page'] ?? 20)));
    $offset = ($page - 1) * $perPage;
    $stmt = $pdo->prepare("SELECT q.id, q.tu_lieu_id, q.ma_accession, q.ma_qr_token, q.kieu_tem,
        q.kich_thuoc_tem, q.trang_thai_in, q.luot_quet, q.ngay_quet_cuoi, q.created_at, q.revoked_at,
        t.ten_tu_lieu, t.trang_thai AS trang_thai_tu_lieu, t.cap_do_truy_cap,
        d.ten_dan_toc FROM qr_registry q JOIN tu_lieu t ON t.id = q.tu_lieu_id
        JOIN dan_toc d ON d.id = t.dan_toc_id WHERE $whereSql ORDER BY q.created_at DESC, q.id DESC LIMIT $perPage OFFSET $offset");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
    foreach ($rows as &$row) $row['duong_dan_dich'] = qrPublicUrl($row['ma_qr_token']);
    unset($row);
    jsonOk(['data' => $rows, 'pagination' => paginate($total, $page, $perPage)]);
}

if ($method === 'POST') {
    requireSuperAdmin();
    $body = getJsonBody();
    if ($action === 'batch') {
        $ids = $body['tu_lieu_ids'] ?? null;
        if (!is_array($ids) || count($ids) < 1 || count($ids) > 50) jsonError('Chọn từ 1 đến 50 tư liệu.', 422);
        $kind = qrValidateKind($body['kieu_tem'] ?? 'tem_bao_tang');
        $size = qrValidateSize($body['kich_thuoc_tem'] ?? '60x90mm');
        $created = []; $skipped = [];
        foreach (array_unique($ids) as $archiveId) {
            $archive = qrPublishedArchive($pdo, (int)$archiveId);
            if (!$archive) { $skipped[] = $archiveId; continue; }
            $existing = $pdo->prepare('SELECT id FROM qr_registry WHERE tu_lieu_id = ? AND kieu_tem = ? AND revoked_at IS NULL LIMIT 1');
            $existing->execute([$archive['id'], $kind]);
            if ($existing->fetchColumn()) { $skipped[] = $archiveId; continue; }
            $created[] = qrCreate($pdo, $archive, $kind, $size);
        }
        jsonOk(['message' => count($created) . ' mã QR đã được tạo.', 'created' => $created, 'skipped' => $skipped], 201);
    }
    $archiveId = filter_var($body['tu_lieu_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$archiveId || $archiveId <= 0) jsonError('tu_lieu_id không hợp lệ.', 422);
    $archive = qrPublishedArchive($pdo, $archiveId);
    if (!$archive) jsonError('Không tìm thấy tư liệu đã xuất bản.', 404);
    $kind = qrValidateKind($body['kieu_tem'] ?? 'tem_bao_tang');
    $size = qrValidateSize($body['kich_thuoc_tem'] ?? '60x90mm');
    $new = qrCreate($pdo, $archive, $kind, $size);
    jsonOk(['message' => 'Tạo mã QR thành công.', 'id' => $new['id'],
        'ma_qr_token' => $new['ma_qr_token'], 'duong_dan_dich' => $new['duong_dan_dich']], 201);
}

if ($method === 'PUT') {
    requireSuperAdmin();
    if ($id <= 0) jsonError('Thiếu id QR.', 422);
    $stmt = $pdo->prepare('SELECT id, tu_lieu_id FROM qr_registry WHERE id = ?');
    $stmt->execute([$id]);
    $current = $stmt->fetch();
    if (!$current) jsonError('Không tìm thấy QR.', 404);
    $body = getJsonBody();
    $sets = []; $params = [];
    if (array_key_exists('tu_lieu_id', $body)) {
        $archiveId = filter_var($body['tu_lieu_id'], FILTER_VALIDATE_INT);
        if (!$archiveId || $archiveId <= 0) jsonError('tu_lieu_id không hợp lệ.', 422);
        $archive = qrPublishedArchive($pdo, $archiveId);
        if (!$archive) jsonError('Không tìm thấy tư liệu đã xuất bản.', 404);
        $sets[] = 'tu_lieu_id = ?'; $params[] = $archive['id'];
        $sets[] = 'ma_accession = ?'; $params[] = $archive['ma_tiep_nhan'];
    }
    if (array_key_exists('kieu_tem', $body)) { $sets[] = 'kieu_tem = ?'; $params[] = qrValidateKind($body['kieu_tem']); }
    if (array_key_exists('kich_thuoc_tem', $body)) { $sets[] = 'kich_thuoc_tem = ?'; $params[] = qrValidateSize($body['kich_thuoc_tem']); }
    if (array_key_exists('trang_thai_in', $body)) {
        if (!in_array($body['trang_thai_in'], ['chua_in','da_in_tem','da_dan_hien_truong'], true))
            jsonError('trang_thai_in không hợp lệ.', 422);
        $sets[] = 'trang_thai_in = ?'; $params[] = $body['trang_thai_in'];
    }
    if (!$sets) jsonError('Không có dữ liệu cần cập nhật.', 422);
    $params[] = $id;
    $pdo->prepare('UPDATE qr_registry SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($params);
    jsonOk(['message' => 'Cập nhật QR thành công.']);
}

if ($method === 'DELETE') {
    requireDeletePermission();
    if ($id<=0) jsonError('Thiếu ID QR.',422);
    $q=$pdo->prepare('SELECT id FROM qr_registry WHERE id=?');$q->execute([$id]);
    if (!$q->fetchColumn()) jsonError('Không tìm thấy QR.',404);
    $pdo->prepare('UPDATE qr_registry SET revoked_at=COALESCE(revoked_at,NOW()) WHERE id=?')->execute([$id]);
    jsonOk(['message'=>'Đã thu hồi QR; token, trạng thái in và nhật ký được giữ.']);
}

jsonError('Phương thức không hỗ trợ.', 405);

