<?php
/**
 * API: Hồ sơ người dùng & bộ sưu tập yêu thích (admin + cá nhân)
 *
 * --- Admin quản lý người dùng ---
 * GET  /api/nguoi-dung/                  - Danh sách người dùng (admin)
 * GET  /api/nguoi-dung/?id=<id>          - Chi tiết người dùng (admin)
 * PUT  /api/nguoi-dung/?id=<id>          - Cập nhật vai trò / FPIC / trạng thái (admin)
 * DELETE /api/nguoi-dung/?id=<id>        - Khóa tài khoản (admin)
 *
 * --- Bộ sưu tập yêu thích (người dùng tự quản lý) ---
 * GET  /api/nguoi-dung/?action=bookmarks           - Danh sách yêu thích của tôi
 * POST /api/nguoi-dung/?action=bookmarks           - Thêm đánh dấu
 * DELETE /api/nguoi-dung/?action=bookmarks&bid=<id> - Xóa đánh dấu
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/auth.php';

setCorsHeaders();

$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id'])  ? (int)$_GET['id']  : 0;
$action = $_GET['action'] ?? '';
$pdo    = getDB();

// ══════════════════════════════════════════════════════════════════════
// Bộ sưu tập yêu thích
// ══════════════════════════════════════════════════════════════════════
if ($action === 'bookmarks') {
    $user = requireAuth();

    // GET: Danh sách yêu thích của tôi
    if ($method === 'GET') {
        $stmt = $pdo->prepare("
            SELECT y.id, y.ten_bo_suu_tap, y.ghi_chu_hoc_thuat, y.created_at,
                   t.id AS tu_lieu_id, t.ten_tu_lieu, t.ma_tiep_nhan,
                   t.anh_chinh, t.loai_dinh_dang, t.cap_do_truy_cap,
                   d.ten_dan_toc, c.ten_chu_de
            FROM tu_lieu_yeu_thich y
            JOIN tu_lieu t ON t.id = y.tu_lieu_id
            JOIN dan_toc d ON d.id = t.dan_toc_id
            JOIN chu_de  c ON c.id = t.chu_de_id
            WHERE y.nguoi_dung_id = ?
            ORDER BY y.created_at DESC
        ");
        $stmt->execute([$user['id']]);
        jsonOk(['data' => $stmt->fetchAll()]);
    }

    // POST: Thêm đánh dấu
    if ($method === 'POST') {
        $body     = getJsonBody();
        $tuLieuId = (int)($body['tu_lieu_id'] ?? 0);
        if ($tuLieuId <= 0) jsonError('Thiếu tu_lieu_id.', 422);

        // Kiểm tra tư liệu tồn tại
        $chk = $pdo->prepare("SELECT id FROM tu_lieu WHERE id = ? LIMIT 1");
        $chk->execute([$tuLieuId]);
        if (!$chk->fetchColumn()) jsonError('Tư liệu không tồn tại.', 404);

        try {
            $stmt = $pdo->prepare("
                INSERT INTO tu_lieu_yeu_thich (nguoi_dung_id, tu_lieu_id, ten_bo_suu_tap, ghi_chu_hoc_thuat)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([
                $user['id'], $tuLieuId,
                $body['ten_bo_suu_tap']      ?? 'Mặc định',
                $body['ghi_chu_hoc_thuat']   ?? null,
            ]);
            jsonOk(['message' => 'Đã thêm vào bộ sưu tập.', 'id' => (int)$pdo->lastInsertId()], 201);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') jsonError('Tư liệu này đã có trong bộ sưu tập của bạn.', 409);
            jsonError('Lỗi CSDL: ' . $e->getMessage(), 500);
        }
    }

    // DELETE: Xóa đánh dấu
    if ($method === 'DELETE') {
        $bid = (int)($_GET['bid'] ?? 0);
        if ($bid <= 0) jsonError('Thiếu tham số bid.', 422);
        $stmt = $pdo->prepare("DELETE FROM tu_lieu_yeu_thich WHERE id = ? AND nguoi_dung_id = ?");
        $stmt->execute([$bid, $user['id']]);
        if ($stmt->rowCount() === 0) jsonError('Không tìm thấy bộ sưu tập hoặc bạn không có quyền xóa.', 404);
        jsonOk(['message' => 'Đã xóa khỏi bộ sưu tập.']);
    }

    jsonError('Phương thức không hỗ trợ.', 405);
}

// ══════════════════════════════════════════════════════════════════════
// Admin quản lý người dùng
// ══════════════════════════════════════════════════════════════════════

// GET: Danh sách người dùng
if ($method === 'GET') {
    requireAdmin();

    if ($id > 0) {
        // Chi tiết người dùng
        $stmt = $pdo->prepare("
            SELECT u.id, u.email, u.ho_ten, u.hoc_ham_hoc_vi, u.don_vi_cong_tac,
                   u.khoa_ban_chuyen_mon, u.ma_orcid, u.anh_dai_dien, u.vai_tro,
                   u.cap_fpic_duoc_phep, u.linh_vuc_chuyen_mon, u.cam_ket_fpic,
                   u.xac_thuc_2fa, u.trang_thai, u.ngay_kich_hoat, u.created_at,
                   COUNT(t.id) AS so_tu_lieu_bien_muc
            FROM nguoi_dung u
            LEFT JOIN tu_lieu t ON t.nguoi_tao_id = u.id
            WHERE u.id = ?
            GROUP BY u.id
            LIMIT 1
        ");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) jsonError('Không tìm thấy người dùng.', 404);

        // RBAC
        $rbac = $pdo->prepare("SELECT * FROM phan_quyen_he_thong WHERE nguoi_dung_id = ?");
        $rbac->execute([$id]);
        $row['phan_quyen'] = $rbac->fetchAll();

        jsonOk(['data' => $row]);
    }

    // Danh sách
    $vaiTro    = $_GET['vai_tro']    ?? '';
    $trangThai = $_GET['trang_thai'] ?? '';
    $keyword   = trim($_GET['q']     ?? '');
    $page      = max(1, (int)($_GET['page']     ?? 1));
    $perPage   = min(100, max(1, (int)($_GET['per_page'] ?? 20)));
    $offset    = ($page - 1) * $perPage;

    $where  = ['1=1'];
    $params = [];

    $validVT = ['admin','reviewer','scholar','reader'];
    if ($vaiTro && in_array($vaiTro, $validVT, true)) {
        $where[] = 'u.vai_tro = ?'; $params[] = $vaiTro;
    }
    $validTT = ['active','pending','locked'];
    if ($trangThai && in_array($trangThai, $validTT, true)) {
        $where[] = 'u.trang_thai = ?'; $params[] = $trangThai;
    }
    if ($keyword) {
        $where[] = '(u.ho_ten LIKE ? OR u.email LIKE ? OR u.don_vi_cong_tac LIKE ?)';
        $params[] = "%$keyword%"; $params[] = "%$keyword%"; $params[] = "%$keyword%";
    }

    $whereStr = implode(' AND ', $where);
    $cnt = $pdo->prepare("SELECT COUNT(*) FROM nguoi_dung u WHERE $whereStr");
    $cnt->execute($params);
    $total = (int)$cnt->fetchColumn();

    $stmt = $pdo->prepare("
        SELECT u.id, u.email, u.ho_ten, u.hoc_ham_hoc_vi, u.don_vi_cong_tac,
               u.anh_dai_dien, u.vai_tro, u.cap_fpic_duoc_phep, u.trang_thai,
               u.ngay_kich_hoat, u.created_at,
               COUNT(t.id) AS so_tu_lieu_bien_muc
        FROM nguoi_dung u
        LEFT JOIN tu_lieu t ON t.nguoi_tao_id = u.id
        WHERE $whereStr
        GROUP BY u.id
        ORDER BY u.created_at DESC, u.id DESC
        LIMIT $perPage OFFSET $offset
    ");
    $stmt->execute($params);
    jsonOk(['data' => $stmt->fetchAll(), 'pagination' => paginate($total, $page, $perPage)]);
}

// PUT: Cập nhật vai trò / trạng thái / FPIC (admin)
if ($method === 'PUT') {
    requireSuperAdmin();
    if ($id <= 0) jsonError('Thiếu tham số id.', 422);
    $exists = $pdo->prepare('SELECT id FROM nguoi_dung WHERE id = ?');
    $exists->execute([$id]);
    if (!$exists->fetchColumn()) jsonError('Không tìm thấy người dùng.', 404);
    $body = getJsonBody();

    $allowed = ['vai_tro','trang_thai','cap_fpic_duoc_phep','cam_ket_fpic','xac_thuc_2fa'];
    $fields  = []; $params = [];

    foreach ($allowed as $f) {
        if (array_key_exists($f, $body)) {
            // Validate enum values
            if ($f === 'vai_tro' && !in_array($body[$f], ['admin','reviewer','scholar','reader'], true))
                jsonError('vai_tro không hợp lệ.', 422);
            if ($f === 'trang_thai' && !in_array($body[$f], ['active','pending','locked'], true))
                jsonError('trang_thai không hợp lệ.', 422);
            if ($f === 'cap_fpic_duoc_phep' && !in_array($body[$f], ['level_1_open','level_2_academic','level_3_sacred'], true))
                jsonError('cap_fpic_duoc_phep không hợp lệ.', 422);
            $fields[] = "`$f` = ?";
            $params[] = $body[$f];
        }
    }
    if (empty($fields)) jsonError('Không có dữ liệu cần cập nhật.', 422);

    // Cập nhật RBAC nếu có
    if (!empty($body['phan_quyen']) && is_array($body['phan_quyen'])) {
        $validPH    = ['audio_video','han_nom_ancient_script','qr_code_management','fpic_sacred_level3','dublin_core_export'];
        $validQuyens = ['quyen_xem','quyen_bien_tap','quyen_duyet','quyen_xuat_ban'];
        foreach ($body['phan_quyen'] as $pq) {
            if (!isset($pq['phan_he']) || !in_array($pq['phan_he'], $validPH, true)) continue;
            $setQ = [];
            $parQ = [];
            foreach ($validQuyens as $q) {
                if (array_key_exists($q, $pq)) { $setQ[] = "`$q` = ?"; $parQ[] = (int)$pq[$q]; }
            }
            if (empty($setQ)) continue;
            $parQ[] = $id; $parQ[] = $pq['phan_he'];
            $pdo->prepare("UPDATE phan_quyen_he_thong SET " . implode(', ', $setQ) . " WHERE nguoi_dung_id = ? AND phan_he = ?")
                ->execute($parQ);
        }
    }

    $params[] = $id;
    $pdo->prepare("UPDATE nguoi_dung SET " . implode(', ', $fields) . " WHERE id = ?")->execute($params);
    jsonOk(['message' => 'Cập nhật tài khoản thành công.']);
}

// DELETE: Khóa tài khoản (xóa mềm)
if ($method === 'DELETE') {
    requireSuperAdmin();
    if ($id <= 0) jsonError('Thiếu tham số id.', 422);

    // Không cho phép tự khóa chính mình
    $caller = requireSuperAdmin();
    if ($caller['id'] === $id) jsonError('Bạn không thể khóa chính tài khoản của mình.', 400);

    $stmt = $pdo->prepare("UPDATE nguoi_dung SET trang_thai = 'locked', api_token = NULL WHERE id = ?");
    $stmt->execute([$id]);
    if ($stmt->rowCount() === 0) jsonError('Không tìm thấy người dùng.', 404);
    jsonOk(['message' => 'Đã khóa tài khoản người dùng.']);
}

jsonError('Phương thức không hỗ trợ.', 405);
