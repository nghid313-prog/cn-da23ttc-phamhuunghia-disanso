<?php
/**
 * API: Dân tộc
 * GET  /api/dan-toc/              - Danh sách tất cả dân tộc (công khai)
 * GET  /api/dan-toc/?id=<id>      - Chi tiết một dân tộc (công khai)
 * POST /api/dan-toc/              - Thêm mới (admin)
 * POST /api/dan-toc/?action=upload-image&id=<id> - Tải ảnh đại diện (admin)
 * PUT  /api/dan-toc/?id=<id>      - Sửa (admin)
 * DELETE /api/dan-toc/?id=<id>   - Ẩn khi chưa có tư liệu tham chiếu (admin)
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/auth.php';

require_once __DIR__ . '/../helpers/delete_guard.php';
setCorsHeaders();

$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$action = $_GET['action'] ?? '';
$pdo    = getDB();

function ethnicInput(array $body, bool $creating): array {
    $limits = ['ma_dan_toc'=>50, 'ten_dan_toc'=>100, 'ten_goi_khac'=>255,
        'nhom_ngu_he'=>100, 'dia_ban_cu_tru'=>255, 'anh_dai_dien'=>500];
    $required = ['ma_dan_toc', 'ten_dan_toc', 'nhom_ngu_he', 'dia_ban_cu_tru'];
    $clean = [];
    foreach ($limits as $field => $limit) {
        if (!array_key_exists($field, $body)) {
            if ($creating && in_array($field, $required, true)) jsonError("Thiếu trường bắt buộc: $field", 422);
            continue;
        }
        if (!is_string($body[$field])) jsonError("Giá trị không hợp lệ: $field", 422);
        $value = trim($body[$field]);
        if ($value === '' && in_array($field, $required, true)) jsonError("Không được để trống: $field", 422);
        if (mb_strlen($value, 'UTF-8') > $limit) jsonError("Trường $field vượt quá $limit ký tự.", 422);
        $clean[$field] = $value === '' ? null : $value;
    }
    if (isset($clean['ma_dan_toc']) && !preg_match('/^[a-z0-9_-]+$/', $clean['ma_dan_toc'])) {
        jsonError('Mã dân tộc chỉ gồm chữ thường không dấu, số, dấu gạch ngang hoặc gạch dưới.', 422);
    }
    if (array_key_exists('dac_diem_van_hoa', $body)) {
        if (!is_string($body['dac_diem_van_hoa'])) jsonError('Mô tả văn hóa không hợp lệ.', 422);
        $clean['dac_diem_van_hoa'] = trim($body['dac_diem_van_hoa']) ?: null;
    }
    foreach (['dan_so_uoc_tinh'=>4294967295, 'thu_tu'=>65535] as $field => $max) {
        if (!array_key_exists($field, $body)) continue;
        if ($body[$field] === '' || $body[$field] === null) {
            $clean[$field] = $field === 'thu_tu' ? 0 : null;
        } else {
            $value = filter_var($body[$field], FILTER_VALIDATE_INT, ['options'=>['min_range'=>0, 'max_range'=>$max]]);
            if ($value === false) jsonError("Giá trị không hợp lệ: $field", 422);
            $clean[$field] = $value;
        }
    }
    if (array_key_exists('trang_thai', $body)) {
        if (!in_array($body['trang_thai'], [0, 1, '0', '1'], true)) jsonError('Trạng thái không hợp lệ.', 422);
        $clean['trang_thai'] = (int)$body['trang_thai'];
    }
    return $clean;
}

function ethnicReferenceCount(PDO $pdo, int $id): int {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM tu_lieu WHERE dan_toc_id = ?');
    $stmt->execute([$id]);
    return (int)$stmt->fetchColumn();
}

function ethnicIniBytes(string $value): int {
    if (!preg_match('/^(\d+)([KMG]?)$/i', trim($value), $match)) return 0;
    $multipliers = ['' => 1, 'K' => 1024, 'M' => 1048576, 'G' => 1073741824];
    return (int)$match[1] * $multipliers[strtoupper($match[2])];
}

// ── GET ─────────────────────────────────────────────────────────────────────
if ($method === 'GET') {
    $adminNewest = ($_GET['admin_order'] ?? '') === 'created';
    if ($adminNewest) requireSuperAdmin();
    $orderSql = $adminNewest ? 'd.created_at DESC, d.id DESC' : 'd.thu_tu ASC, d.ten_dan_toc ASC';

    // Chi tiết 1 dân tộc
    if ($id > 0) {
        $stmt = $pdo->prepare("
            SELECT d.*,
                   COUNT(t.id) AS so_luong_tu_lieu,
                   (SELECT COUNT(*) FROM tu_lieu a WHERE a.dan_toc_id = d.id) AS so_luong_tham_chieu
            FROM dan_toc d
            LEFT JOIN tu_lieu t ON t.dan_toc_id = d.id AND t.trang_thai = 'da_xuat_ban'
            WHERE d.id = ?
            GROUP BY d.id
        ");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) jsonError('Không tìm thấy dân tộc.', 404);
        $viewer = getAuthUser();
        if ((int)$row['trang_thai'] !== 1 && ($viewer['vai_tro'] ?? '') !== 'admin') jsonError('Không tìm thấy dân tộc.', 404);
        jsonOk(['data' => $row]);
    }

    // Danh sách
    $nguHe    = $_GET['ngu_he'] ?? '';
    $diaBan   = $_GET['dia_ban'] ?? '';
    $keyword  = $_GET['q'] ?? '';
    $trangThai = isset($_GET['trang_thai']) ? (int)$_GET['trang_thai'] : 1;
    if (!in_array($trangThai, [-1, 0, 1], true)) jsonError('Trạng thái lọc không hợp lệ.', 422);
    if ($trangThai !== 1) requireSuperAdmin();
    $page     = max(1, (int)($_GET['page'] ?? 1));
    $perPage  = min(100, max(1, (int)($_GET['per_page'] ?? 54)));

    $where = ['1=1'];
    $params = [];

    if ($trangThai !== -1) {
        $where[] = 'd.trang_thai = ?';
        $params[] = $trangThai;
    }
    if ($nguHe) {
        $where[] = 'd.nhom_ngu_he LIKE ?';
        $params[] = "%$nguHe%";
    }
    if ($diaBan) {
        $where[] = 'd.dia_ban_cu_tru LIKE ?';
        $params[] = "%$diaBan%";
    }
    if ($keyword) {
        $where[] = '(d.ten_dan_toc LIKE ? OR d.ten_goi_khac LIKE ?)';
        $params[] = "%$keyword%";
        $params[] = "%$keyword%";
    }

    $whereStr = implode(' AND ', $where);
    $offset   = ($page - 1) * $perPage;

    $total = $pdo->prepare("SELECT COUNT(*) FROM dan_toc d WHERE $whereStr");
    $total->execute($params);
    $totalCount = (int)$total->fetchColumn();

    $stmt = $pdo->prepare("
        SELECT d.*,
               COUNT(t.id) AS so_luong_tu_lieu,
               (SELECT COUNT(*) FROM tu_lieu a WHERE a.dan_toc_id = d.id) AS so_luong_tham_chieu
        FROM dan_toc d
        LEFT JOIN tu_lieu t ON t.dan_toc_id = d.id AND t.trang_thai = 'da_xuat_ban'
        WHERE $whereStr
        GROUP BY d.id
        ORDER BY $orderSql
        LIMIT $perPage OFFSET $offset
    ");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    jsonOk([
        'data'       => $rows,
        'pagination' => paginate($totalCount, $page, $perPage),
    ]);
}

// ── POST: Thêm mới ────────────────────────────────────────────────────────
if ($method === 'POST') {
    requireSuperAdmin();
    if ($action === 'upload-image') {
        $maxBytes = 10 * 1024 * 1024;
        $postMaxBytes = ethnicIniBytes((string)ini_get('post_max_size'));
        if ($postMaxBytes > 0 && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > $postMaxBytes)
            jsonError('Yêu cầu vượt giới hạn post_max_size của PHP (' . ini_get('post_max_size') . ').', 413);
        if ($id <= 0) jsonError('Thiếu ID dân tộc hợp lệ.', 422);
        if (!isset($_FILES['image'])) jsonError('Vui lòng chọn ảnh JPEG, PNG hoặc WebP.', 422);
        $file = $_FILES['image'];
        if (in_array((int)$file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true))
            jsonError('Ảnh vượt giới hạn upload_max_filesize của PHP (' . ini_get('upload_max_filesize') . ').', 413);
        if ((int)$file['error'] !== UPLOAD_ERR_OK) jsonError('Tải ảnh thất bại. Vui lòng chọn lại tệp.', 422);
        if (!is_string($file['name'] ?? null) || !is_string($file['tmp_name'] ?? null) ||
            !is_uploaded_file($file['tmp_name'])) jsonError('Tệp tải lên không hợp lệ.', 422);
        $size = (int)($file['size'] ?? 0);
        if ($size <= 0 || $size > $maxBytes) jsonError('Ảnh phải có dung lượng từ 1 byte đến 10 MB.', 413);
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
                    'png' => 'image/png', 'webp' => 'image/webp'];
        if (!isset($allowed[$extension])) jsonError('Chỉ hỗ trợ ảnh JPEG, PNG hoặc WebP.', 422);
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $dimensions = @getimagesize($file['tmp_name']);
        if ($mime !== $allowed[$extension] || !is_array($dimensions) ||
            ($dimensions['mime'] ?? '') !== $allowed[$extension] ||
            ($dimensions[0] ?? 0) < 1 || ($dimensions[1] ?? 0) < 1 ||
            ($dimensions[0] ?? 0) * ($dimensions[1] ?? 0) > 20000000)
            jsonError('Nội dung ảnh không đúng định dạng hoặc kích thước ảnh quá lớn.', 422);

        $uploadDir = __DIR__ . '/../../uploads/ethnic/';
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true))
            jsonError('Không thể tạo thư mục lưu ảnh.', 500);
        $storedExt = $extension === 'jpeg' ? 'jpg' : $extension;
        $relativePath = 'uploads/ethnic/' . bin2hex(random_bytes(16)) . '.' . $storedExt;
        $destination = __DIR__ . '/../../' . $relativePath;
        try {
            $pdo->beginTransaction();
            $locked = $pdo->prepare('SELECT id FROM dan_toc WHERE id = ? FOR UPDATE');
            $locked->execute([$id]);
            if (!$locked->fetchColumn()) { $pdo->rollBack(); jsonError('Không tìm thấy dân tộc.', 404); }
            if (!move_uploaded_file($file['tmp_name'], $destination))
                throw new RuntimeException('Không thể chuyển tệp tải lên.');
            $pdo->prepare('UPDATE dan_toc SET anh_dai_dien = ? WHERE id = ?')
                ->execute([$relativePath, $id]);
            $pdo->commit();
            jsonOk(['message' => 'Đã tải và lưu ảnh đại diện.', 'anh_dai_dien' => $relativePath]);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if (is_file($destination)) unlink($destination);
            error_log('Ethnic image upload failed: ' . $e->getMessage());
            jsonError('Không thể lưu ảnh đại diện. Vui lòng thử lại.', 500);
        }
    }
    if ($action !== '') jsonError('Thao tác không hợp lệ.', 404);
    $body = ethnicInput(getJsonBody(), true);

    try {
        $stmt = $pdo->prepare("
            INSERT INTO dan_toc
                (ma_dan_toc, ten_dan_toc, ten_goi_khac, nhom_ngu_he, dia_ban_cu_tru,
                 dan_so_uoc_tinh, dac_diem_van_hoa, anh_dai_dien, thu_tu, trang_thai)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $body['ma_dan_toc'],
            $body['ten_dan_toc'],
            $body['ten_goi_khac']       ?? null,
            $body['nhom_ngu_he'],
            $body['dia_ban_cu_tru'],
            $body['dan_so_uoc_tinh']    ?? null,
            $body['dac_diem_van_hoa']   ?? null,
            $body['anh_dai_dien']       ?? null,
            (int)($body['thu_tu'] ?? 0),
            (int)($body['trang_thai'] ?? 1),
        ]);
        $newId = (int)$pdo->lastInsertId();
        jsonOk(['message' => 'Thêm dân tộc thành công.', 'id' => $newId], 201);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') jsonError('Mã dân tộc đã tồn tại.', 409);
        jsonError('Không thể thêm dân tộc. Vui lòng thử lại.', 500);
    }
}

// ── PUT: Sửa ──────────────────────────────────────────────────────────────
if ($method === 'PUT') {
    requireSuperAdmin();
    if ($id <= 0) jsonError('Thiếu tham số id.', 422);
    $body = ethnicInput(getJsonBody(), false);

    $fields = [];
    $params = [];
    $allowed = ['ma_dan_toc','ten_dan_toc','ten_goi_khac','nhom_ngu_he','dia_ban_cu_tru',
                'dan_so_uoc_tinh','dac_diem_van_hoa','anh_dai_dien','thu_tu','trang_thai'];
    foreach ($allowed as $f) {
        if (array_key_exists($f, $body)) {
            $fields[] = "`$f` = ?";
            $params[] = $body[$f];
        }
    }
    if (empty($fields)) jsonError('Không có dữ liệu cần cập nhật.', 422);

    $params[] = $id;
    try {
        $pdo->beginTransaction();
        $locked = $pdo->prepare('SELECT id FROM dan_toc WHERE id = ? FOR UPDATE');
        $locked->execute([$id]);
        if (!$locked->fetchColumn()) { $pdo->rollBack(); jsonError('Không tìm thấy dân tộc.', 404); }
        if (isset($body['trang_thai']) && $body['trang_thai'] === 0 && ethnicReferenceCount($pdo, $id) > 0) {
            $pdo->rollBack();
            jsonError('Dân tộc đang được tư liệu tham chiếu nên không thể ẩn.', 409);
        }
        $stmt = $pdo->prepare("UPDATE dan_toc SET " . implode(', ', $fields) . " WHERE id = ?");
        $stmt->execute($params);
        $pdo->commit();
        jsonOk(['message' => 'Cập nhật dân tộc thành công.']);
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($e->getCode() === '23000') jsonError('Mã dân tộc đã tồn tại.', 409);
        jsonError('Không thể cập nhật dân tộc. Vui lòng thử lại.', 500);
    }
}

// ── DELETE: Xóa mềm ───────────────────────────────────────────────────────
if ($method === 'DELETE') { deleteCategory($pdo, 'dan_toc', $id, 'dân tộc'); }

jsonError('Phương thức không hỗ trợ.', 405);
