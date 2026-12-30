<?php
require_once __DIR__ . '/../config/database.php';

function requirePageRole(array $roles): array {
    $token = $_COOKIE['heritage_session'] ?? '';
    $user = null;
    if (is_string($token) && $token !== '') {
        $stmt = getDB()->prepare("SELECT id, email, ho_ten, vai_tro FROM nguoi_dung
            WHERE api_token = ? AND trang_thai = 'active'
            AND (token_het_han IS NULL OR token_het_han > NOW()) LIMIT 1");
        $stmt->execute([$token]);
        $user = $stmt->fetch() ?: null;
    }
    if (!$user) {
        http_response_code(401);
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><html lang="vi"><meta charset="utf-8"><title>Yêu cầu đăng nhập</title><p>Vui lòng <a href="/du_an_van_hoa/dang-nhap.php">đăng nhập</a> để xem trang này.</p></html>';
        exit;
    }
    if (!in_array($user['vai_tro'], $roles, true)) {
        http_response_code(403);
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><html lang="vi"><meta charset="utf-8"><title>Không có quyền</title><p>Bạn không có quyền truy cập trang này.</p></html>';
        exit;
    }
    return $user;
}
