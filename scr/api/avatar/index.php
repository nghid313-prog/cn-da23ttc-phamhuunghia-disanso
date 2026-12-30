<?php
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/avatar.php';

setCorsHeaders();
header('Cache-Control: no-store');
$pdo = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? 'status';
$user = requireAuth();
$userId = (int)$user['id'];

if ($method === 'GET' && $action === 'status') {
    $stmt = $pdo->prepare('SELECT status, submitted_at, reviewed_at, rejection_reason FROM avatar_requests WHERE user_id = ?');
    $stmt->execute([$userId]);
    $request = $stmt->fetch() ?: null;
    $stmt = $pdo->prepare('SELECT anh_dai_dien FROM nguoi_dung WHERE id = ?');
    $stmt->execute([$userId]);
    jsonOk(['data' => ['approved' => $stmt->fetchColumn() ?: null, 'request' => $request]]);
}

if ($method === 'GET' && $action === 'preview') {
    requireSuperAdmin();
    $target = filter_input(INPUT_GET, 'user_id', FILTER_VALIDATE_INT);
    if (!$target) jsonError('Thiếu tài khoản cần xem ảnh.', 422);
    $stmt = $pdo->prepare("SELECT private_name FROM avatar_requests WHERE user_id = ? AND status = 'pending'");
    $stmt->execute([$target]);
    $name = avatarSafePrivateName($stmt->fetchColumn() ?: null);
    $path = $name ? avatarPrivateDir() . '/' . $name : '';
    if (!$name || !is_file($path)) jsonError('Ảnh chờ duyệt không tồn tại.', 404);
    header('Content-Type: image/webp');
    header('Content-Length: ' . filesize($path));
    header('X-Content-Type-Options: nosniff');
    header('Content-Security-Policy: default-src \'none\'');
    readfile($path);
    exit;
}

if ($method === 'GET' && $action === 'pending') {
    requireSuperAdmin();
    $stmt = $pdo->query("SELECT r.user_id, u.ho_ten, u.email, r.submitted_at
        FROM avatar_requests r JOIN nguoi_dung u ON u.id = r.user_id
        WHERE r.status = 'pending' ORDER BY r.submitted_at ASC LIMIT 100");
    jsonOk(['data' => $stmt->fetchAll()]);
}

if ($method !== 'POST') jsonError('Phương thức không được hỗ trợ.', 405);
requireAvatarCsrf($userId);

if ($action === 'upload') {
    // Row lock prevents concurrent requests from bypassing the five attempts/hour limit.
    $pdo->beginTransaction();
    try {
        $pdo->prepare('INSERT IGNORE INTO avatar_upload_limits (user_id, window_started, attempts) VALUES (?, NOW(), 0)')->execute([$userId]);
        $stmt = $pdo->prepare('SELECT window_started, attempts FROM avatar_upload_limits WHERE user_id = ? FOR UPDATE');
        $stmt->execute([$userId]);
        $limit = $stmt->fetch();
        $freshWindow = strtotime($limit['window_started']) <= time() - 3600;
        if (!$freshWindow && (int)$limit['attempts'] >= 5) {
            $pdo->rollBack();
            jsonError('Bạn đã tải ảnh quá 5 lần trong một giờ. Hãy thử lại sau.', 429);
        }
        $pdo->prepare('UPDATE avatar_upload_limits SET window_started = IF(?, NOW(), window_started), attempts = ? WHERE user_id = ?')
            ->execute([$freshWindow ? 1 : 0, $freshWindow ? 1 : (int)$limit['attempts'] + 1, $userId]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('Avatar rate limit failed: ' . $e->getMessage());
        jsonError('Không thể kiểm tra giới hạn tải ảnh. Hãy thử lại.', 500);
    }
    $name = avatarProcessUpload($_FILES['avatar'] ?? []);
    $oldName = null;
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('SELECT private_name FROM avatar_requests WHERE user_id = ? FOR UPDATE');
        $stmt->execute([$userId]);
        $oldName = avatarSafePrivateName($stmt->fetchColumn() ?: null);
        $pdo->prepare("INSERT INTO avatar_requests (user_id, private_name, status, submitted_at, reviewed_at, reviewer_id, rejection_reason)
            VALUES (?, ?, 'pending', NOW(), NULL, NULL, NULL)
            ON DUPLICATE KEY UPDATE private_name=VALUES(private_name), status='pending', submitted_at=NOW(),
                reviewed_at=NULL, reviewer_id=NULL, rejection_reason=NULL")->execute([$userId, $name]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        @unlink(avatarPrivateDir() . '/' . $name);
        error_log('Avatar upload DB failed: ' . $e->getMessage());
        jsonError('Không thể lưu ảnh chờ duyệt. Hãy thử lại.', 500);
    }
    if ($oldName && $oldName !== $name) @unlink(avatarPrivateDir() . '/' . $oldName);
    jsonOk(['message' => 'Ảnh đã tải lên và đang chờ quản trị viên duyệt. Ảnh hiện tại vẫn được hiển thị.'], 201);
}

if ($action === 'remove') {
    $oldPath = null; $pendingName = null;
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('SELECT anh_dai_dien FROM nguoi_dung WHERE id = ? FOR UPDATE');
        $stmt->execute([$userId]);
        $oldPath = $stmt->fetchColumn() ?: null;
        $stmt = $pdo->prepare('SELECT private_name FROM avatar_requests WHERE user_id = ? FOR UPDATE');
        $stmt->execute([$userId]);
        $pendingName = avatarSafePrivateName($stmt->fetchColumn() ?: null);
        $pdo->prepare('UPDATE nguoi_dung SET anh_dai_dien = NULL WHERE id = ?')->execute([$userId]);
        $pdo->prepare('DELETE FROM avatar_requests WHERE user_id = ?')->execute([$userId]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('Avatar removal failed: ' . $e->getMessage());
        jsonError('Không thể gỡ ảnh. Hãy thử lại.', 500);
    }
    if ($pendingName) @unlink(avatarPrivateDir() . '/' . $pendingName);
    avatarDeleteOldPublic($pdo, $oldPath);
    jsonOk(['message' => 'Đã gỡ ảnh đại diện và ảnh chờ duyệt của bạn.']);
}

if ($action === 'approve' || $action === 'reject') {
    requireSuperAdmin();
    $target = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
    if (!$target) jsonError('Thiếu tài khoản cần duyệt.', 422);
    $reason = trim((string)($_POST['reason'] ?? ''));
    if ($action === 'reject' && ($reason === '' || mb_strlen($reason) > 255))
        jsonError('Hãy nhập lý do từ chối (tối đa 255 ký tự).', 422);
    $oldPath = null; $name = null; $newPath = null;
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("SELECT private_name FROM avatar_requests WHERE user_id = ? AND status = 'pending' FOR UPDATE");
        $stmt->execute([$target]);
        $name = avatarSafePrivateName($stmt->fetchColumn() ?: null);
        if (!$name) { $pdo->rollBack(); jsonError('Không còn ảnh chờ duyệt cho tài khoản này.', 404); }
        $source = avatarPrivateDir() . '/' . $name;
        if (!is_file($source)) { $pdo->rollBack(); jsonError('Tệp ảnh chờ duyệt không tồn tại.', 404); }
        if ($action === 'approve') {
            $stmt = $pdo->prepare('SELECT anh_dai_dien FROM nguoi_dung WHERE id = ? FOR UPDATE');
            $stmt->execute([$target]);
            $oldPath = $stmt->fetchColumn() ?: null;
            $newName = bin2hex(random_bytes(20)) . '.webp';
            $newPath = avatarPublicDir() . '/' . $newName;
            if (!copy($source, $newPath)) throw new RuntimeException('Cannot copy approved avatar');
            chmod($newPath, 0644);
            $pdo->prepare('UPDATE nguoi_dung SET anh_dai_dien = ? WHERE id = ?')
                ->execute(['uploads/avatars/approved/' . $newName, $target]);
        }
        $pdo->prepare('UPDATE avatar_requests SET private_name=NULL, status=?, reviewed_at=NOW(), reviewer_id=?, rejection_reason=? WHERE user_id=?')
            ->execute([$action === 'approve' ? 'approved' : 'rejected', $userId, $action === 'reject' ? $reason : null, $target]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($newPath) @unlink($newPath);
        error_log('Avatar review failed: ' . $e->getMessage());
        jsonError('Không thể xử lý ảnh. Hãy thử lại.', 500);
    }
    @unlink(avatarPrivateDir() . '/' . $name);
    if ($action === 'approve') avatarDeleteOldPublic($pdo, $oldPath);
    jsonOk(['message' => $action === 'approve' ? 'Đã duyệt ảnh đại diện.' : 'Đã từ chối và xóa ảnh chờ duyệt.']);
}

jsonError('Thao tác không tồn tại.', 404);
