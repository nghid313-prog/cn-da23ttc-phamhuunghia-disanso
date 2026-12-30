<?php
/**
 * Hàm dùng chung: trả JSON, kiểm tra method, xử lý CORS
 */

function setCorsHeaders(): void {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-CSRF-Token');
    header('Content-Type: application/json; charset=utf-8');
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}

function jsonOk(array $data, int $code = 200): void {
    http_response_code($code);
    echo json_encode(array_merge(['success' => true], $data), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function jsonError(string $message, int $code = 400, array $extra = []): void {
    http_response_code($code);
    echo json_encode(array_merge([
        'success' => false,
        'error'   => $message,
        'code'    => $code,
    ], $extra), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function requireMethod(string ...$methods): void {
    if (!in_array($_SERVER['REQUEST_METHOD'], $methods, true)) {
        jsonError('Phương thức ' . $_SERVER['REQUEST_METHOD'] . ' không được hỗ trợ.', 405);
    }
}

function getJsonBody(): array {
    $raw = file_get_contents('php://input');
    if (empty($raw)) return [];
    $data = json_decode($raw, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        jsonError('Body JSON không hợp lệ.', 400);
    }
    return $data ?? [];
}

function paginate(int $total, int $page, int $perPage): array {
    $lastPage = max(1, (int) ceil($total / $perPage));
    return [
        'total'      => $total,
        'per_page'   => $perPage,
        'page'       => $page,
        'last_page'  => $lastPage,
        'has_more'   => $page < $lastPage,
    ];
}
