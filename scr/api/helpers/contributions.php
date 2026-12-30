<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/google_auth.php';

function contributionCurrentCookieUser(): ?array {
    $token = $_COOKIE['heritage_session'] ?? '';
    if (!is_string($token) || $token === '') {
        return null;
    }
    $stmt = getDB()->prepare(
        "SELECT id, email, ho_ten, vai_tro
         FROM nguoi_dung
         WHERE api_token = ? AND trang_thai = 'active'
           AND (token_het_han IS NULL OR token_het_han > NOW())
         LIMIT 1"
    );
    $stmt->execute([$token]);
    return $stmt->fetch() ?: null;
}

function contributionNormalizeGmail(string $value): ?string {
    $value = trim($value);
    if ($value === '' || strlen($value) > 254 || preg_match('/[\x00-\x1F\x7F]/', $value)) {
        return null;
    }
    $parts = explode('@', $value);
    if (count($parts) !== 2) {
        return null;
    }
    [$local, $domain] = $parts;
    $local = strtolower($local);
    $domain = strtolower($domain);
    if ($domain !== 'gmail.com' || $local === '' || strlen($local) > 64) {
        return null;
    }
    if (str_contains($local, '..')) {
        return null;
    }
    if (!preg_match('/^[a-z0-9](?:[a-z0-9.]*[a-z0-9])?(?:\+[a-z0-9._+-]+)?$/D', $local)) {
        return null;
    }
    $normalized = $local . '@' . $domain;
    if (!filter_var($normalized, FILTER_VALIDATE_EMAIL)) {
        return null;
    }
    return $normalized;
}

function contributionForm(int $userId): array {
    googleSession();
    if (($_SESSION['contribution_user'] ?? null) !== $userId || empty($_SESSION['contribution_csrf'])) {
        $_SESSION['contribution_user'] = $userId;
        $_SESSION['contribution_csrf'] = bin2hex(random_bytes(32));
        $_SESSION['contribution_keys'] = [];
    }
    $key = bin2hex(random_bytes(32));
    $_SESSION['contribution_keys'] ??= [];
    $_SESSION['contribution_keys'][$key] = time();
    if (count($_SESSION['contribution_keys']) > 20) {
        array_shift($_SESSION['contribution_keys']);
    }
    return ['csrf' => $_SESSION['contribution_csrf'], 'submission_key' => $key];
}

function contributionGuard(array $body, int $userId): string {
    googleSession();
    $csrf = $body['csrf'] ?? null;
    $key = $body['submission_key'] ?? null;
    $origin = (googleRequestIsHttps() ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? '');
    if (
        ($_SESSION['contribution_user'] ?? null) !== $userId ||
        !is_string($csrf) || empty($_SESSION['contribution_csrf']) || !hash_equals($_SESSION['contribution_csrf'], $csrf) ||
        ($_SERVER['HTTP_ORIGIN'] ?? '') !== $origin ||
        !is_string($key) || !preg_match('/^[a-f0-9]{64}$/D', $key) || !isset($_SESSION['contribution_keys'][$key])
    ) {
        jsonError('Phiên gửi đã hết hạn hoặc yêu cầu không hợp lệ. Hãy tải lại trang.', 403);
    }
    return hash('sha256', session_id() . '|' . $userId . '|' . $key);
}

function contributionInput(array $body): array {
    $clean = [];
    foreach (['ho_ten' => 100, 'email' => 254, 'tieu_de' => 200, 'noi_dung' => 10000, 'nguon_url' => 2048, 'nguon_anh' => 1000] as $field => $max) {
        $value = $body[$field] ?? '';
        if (!is_string($value)) {
            jsonError('Dữ liệu không hợp lệ: ' . $field, 422);
        }
        $value = trim($value);
        if (mb_strlen($value, 'UTF-8') > $max) {
            jsonError('Trường ' . $field . ' vượt quá ' . $max . ' ký tự.', 422);
        }
        if ($field === 'tieu_de' && $value === '') {
            jsonError('Vui lòng nhập tiêu đề đóng góp.', 422);
        }
        if ($field === 'noi_dung' && $value === '') {
            jsonError('Vui lòng nhập nội dung đóng góp.', 422);
        }
        if ($field === 'email' && $value === '') {
            jsonError('Vui lòng nhập địa chỉ Gmail để nhận kết quả xử lý.', 422);
        }
        $clean[$field] = $value === '' ? null : $value;
    }

    $gmail = contributionNormalizeGmail((string)$clean['email']);
    if ($gmail === null) {
        jsonError('Email nhận kết quả phải là địa chỉ Gmail hợp lệ có tên miền @gmail.com (cho phép dấu +).', 422);
    }
    $clean['email'] = $gmail;

    if (
        $clean['nguon_url'] !== null &&
        (
            !filter_var($clean['nguon_url'], FILTER_VALIDATE_URL) ||
            !in_array(strtolower((string)parse_url($clean['nguon_url'], PHP_URL_SCHEME)), ['https', 'http'], true) ||
            parse_url($clean['nguon_url'], PHP_URL_USER)
        )
    ) {
        jsonError('Liên kết nguồn phải là URL HTTP hoặc HTTPS hợp lệ, không chứa thông tin đăng nhập.', 422);
    }
    return $clean;
}

/** Per-user DB lock works across browser sessions and concurrent PHP workers. Never fetch submitted URLs. */
function contributionRateLimit(PDO $pdo, int $userId): void {
    $bucket = hash('sha256', 'contribution|user|' . $userId);
    $pdo->prepare('INSERT IGNORE INTO dong_gop_limits(bucket_key,window_start,attempts)VALUES(?,NOW(),0)')->execute([$bucket]);
    $q = $pdo->prepare('SELECT attempts,TIMESTAMPDIFF(SECOND,window_start,NOW()) AS age FROM dong_gop_limits WHERE bucket_key=? FOR UPDATE');
    $q->execute([$bucket]);
    $row = $q->fetch();
    if ((int)$row['age'] >= 600) {
        $pdo->prepare('UPDATE dong_gop_limits SET window_start=NOW(),attempts=1 WHERE bucket_key=?')->execute([$bucket]);
        return;
    }
    if ((int)$row['attempts'] >= 5) {
        $pdo->rollBack();
        header('Retry-After: ' . max(1, 600 - (int)$row['age']));
        jsonError('Bạn đã gửi quá nhanh. Vui lòng chờ khoảng 10 phút rồi thử lại.', 429);
    }
    $pdo->prepare('UPDATE dong_gop_limits SET attempts=attempts+1 WHERE bucket_key=?')->execute([$bucket]);
}
