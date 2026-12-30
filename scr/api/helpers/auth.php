<?php
/**
 * Xác thực & phân quyền bằng API Token (Bearer) lưu trong bảng nguoi_dung.api_token
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/response.php';

/**
 * Lấy token từ header Authorization: Bearer <token>
 */
function getBearerToken(): ?string {
    $headers = '';
    if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
        $headers = $_SERVER['HTTP_AUTHORIZATION'];
    } elseif (function_exists('apache_request_headers')) {
        $req = apache_request_headers();
        $headers = $req['Authorization'] ?? $req['authorization'] ?? '';
    }
    if (preg_match('/^Bearer\s+(.+)$/i', trim($headers), $m)) {
        return trim($m[1]);
    }
    return null;
}

/**
 * Xác thực token - trả về thông tin người dùng hoặc null nếu không hợp lệ
 */
function getAuthUser(): ?array {
    $token = getBearerToken();
    if (!$token) return null;

    $pdo = getDB();
    $stmt = $pdo->prepare("
        SELECT id, email, ho_ten, vai_tro, cap_fpic_duoc_phep, trang_thai, token_het_han
        FROM nguoi_dung
        WHERE api_token = ? AND trang_thai = 'active'
          AND (token_het_han IS NULL OR token_het_han > NOW())
        LIMIT 1
    ");
    $stmt->execute([$token]);
    $user = $stmt->fetch();
    if (!$user) return null;

    return $user;
}

/**
 * Bắt buộc đăng nhập, trả 401 nếu không có token hợp lệ
 */
function requireAuth(): array {
    $user = getAuthUser();
    if (!$user) {
        jsonError('Bạn chưa đăng nhập hoặc phiên làm việc đã hết hạn.', 401);
    }
    return $user;
}

/**
 * Bắt buộc quyền admin hoặc reviewer
 */
function requireAdmin(): array {
    $user = requireAuth();
    if (!in_array($user['vai_tro'], ['admin', 'reviewer'], true)) {
        jsonError('Bạn không có quyền thực hiện thao tác này.', 403);
    }
    return $user;
}

/**
 * Bắt buộc chỉ admin
 */
function requireSuperAdmin(): array {
    $user = requireAuth();
    if ($user['vai_tro'] !== 'admin') {
        jsonError('Chỉ Quản trị viên mới có quyền thực hiện thao tác này.', 403);
    }
    return $user;
}

/**
 * Kiểm tra quyền truy cập tư liệu theo FPIC
 */
function checkFpicAccess(string $capDoTuLieu, ?array $user): bool {
    if ($capDoTuLieu === 'open_access') return true;
    if (!$user) return false;
    if ($capDoTuLieu === 'academic_only') {
        return in_array($user['cap_fpic_duoc_phep'], ['level_2_academic', 'level_3_sacred'], true);
    }
    if ($capDoTuLieu === 'sacred_restricted') {
        return $user['cap_fpic_duoc_phep'] === 'level_3_sacred';
    }
    return false;
}
