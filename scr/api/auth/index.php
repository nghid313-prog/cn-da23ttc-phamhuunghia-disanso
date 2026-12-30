<?php
/**
 * API: Xác thực người dùng
 *
 * POST /api/auth/register    - Đăng ký tài khoản mới
 * POST /api/auth/login       - Đăng nhập, nhận API token
 * POST /api/auth/logout      - Đăng xuất (thu hồi token)
 * GET  /api/auth/me          - Thông tin tài khoản hiện tại
 * PUT  /api/auth/me          - Cập nhật hồ sơ cá nhân
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/google_auth.php';
require_once __DIR__ . '/../helpers/password_reset.php';

setCorsHeaders();

$method = $_SERVER['REQUEST_METHOD'];
$pdo    = getDB();

// Phân nhánh theo path segment cuối
$action = basename(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

// ── POST /api/auth/register ───────────────────────────────────────────────
if ($method === 'POST' && $action === 'register') {
    $body = getJsonBody();

    $required = ['email', 'mat_khau', 'ho_ten'];
    foreach ($required as $f) {
        if (empty($body[$f])) jsonError("Thiếu trường bắt buộc: $f", 422);
    }

    if (!is_string($body['email']) || !is_string($body['mat_khau']))
        jsonError('Email hoặc mật khẩu không hợp lệ.', 422);
    $email = strtolower(trim($body['email']));
    if (!is_string($body['ho_ten']) || trim($body['ho_ten']) === '')
        jsonError('Họ tên không được để trống.', 422);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))
        jsonError('Địa chỉ email không hợp lệ.', 422);

    $matKhau = $body['mat_khau'];
    if (strlen($matKhau) < 8)
        jsonError('Mật khẩu phải có ít nhất 8 ký tự.', 422);

    // Kiểm tra email đã tồn tại
    $check = $pdo->prepare("SELECT id FROM nguoi_dung WHERE email = ? LIMIT 1");
    $check->execute([$email]);
    if ($check->fetchColumn()) jsonError('Email này đã được đăng ký.', 409);

    // Hash mật khẩu
    $hash = password_hash($matKhau, PASSWORD_BCRYPT, ['cost' => 12]);

    $stmt = $pdo->prepare("
        INSERT INTO nguoi_dung
            (email, mat_khau_hash, ho_ten, hoc_ham_hoc_vi, don_vi_cong_tac,
             khoa_ban_chuyen_mon, ma_orcid, linh_vuc_chuyen_mon, vai_tro,
             cap_fpic_duoc_phep, cam_ket_fpic, trang_thai)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'reader', 'level_1_open', ?, 'pending')
    ");
    try {
        $stmt->execute([
            $email,
            $hash,
            trim($body['ho_ten']),
            trim($body['hoc_ham_hoc_vi'] ?? '') ?: null,
            trim($body['don_vi_cong_tac'] ?? '') ?: null,
            trim($body['khoa_ban_chuyen_mon'] ?? '') ?: null,
            trim($body['ma_orcid'] ?? '') ?: null,
            trim($body['linh_vuc_chuyen_mon'] ?? '') ?: null,
            (int)($body['cam_ket_fpic'] ?? 0),
        ]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') jsonError('Email hoặc ORCID đã được sử dụng.', 409);
        throw $e;
    }

    jsonOk([
        'message' => 'Đăng ký thành công. Tài khoản đang chờ duyệt bởi quản trị viên.',
        'id'      => (int)$pdo->lastInsertId(),
    ], 201);
}

// ── POST /api/auth/login ──────────────────────────────────────────────────
if ($method === 'POST' && $action === 'login') {
    $body = getJsonBody();

    if (!is_string($body['email'] ?? null) || !is_string($body['mat_khau'] ?? null)
        || trim($body['email']) === '' || $body['mat_khau'] === '')
        jsonError('Vui lòng nhập email và mật khẩu.', 422);

    $email = strtolower(trim($body['email']));
    $stmt  = $pdo->prepare("SELECT * FROM nguoi_dung WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $user  = $stmt->fetch();

    if (!$user || !password_verify($body['mat_khau'], $user['mat_khau_hash'])) {
        jsonError('Email hoặc mật khẩu không chính xác.', 401);
    }
    if ($user['trang_thai'] === 'pending') {
        jsonError('Tài khoản đang chờ duyệt. Vui lòng liên hệ quản trị viên.', 403);
    }
    if ($user['trang_thai'] === 'locked') {
        jsonError('Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản trị viên.', 403);
    }

    // Legacy Google-linked accounts become eligible for password reset only
    // after their existing password has actually been verified.
    if (empty($user['password_login_enabled'])) {
        $pdo->prepare('UPDATE nguoi_dung SET password_login_enabled = 1 WHERE id = ?')->execute([$user['id']]);
    }

    issueAuthSession($pdo, $user);
}

// Google Identity Services gửi ID token; mọi claim được xác minh trên server.
if ($method === 'POST' && in_array($action, ['google-login', 'google-link'], true)) {
    $currentUser = $action === 'google-link' ? requireAuth() : null;
    $body = getJsonBody();
    $nonce = requireGoogleCsrf($body);
    $credential = $body['credential'] ?? null;
    if (!is_string($credential) || $credential === '') jsonError('Thiếu ID token Google.', 422);
    try {
        $claims = verifyGoogleIdToken($credential, $nonce);
    } catch (RuntimeException $e) {
        error_log('Google certificate lookup failed: ' . $e->getMessage());
        jsonError('Tạm thời không thể xác minh Google. Vui lòng thử lại.', 503);
    }
    if (!$claims) jsonError('ID token Google không hợp lệ hoặc đã hết hạn.', 401);
    $sub = $claims['sub'];
    $email = strtolower(trim($claims['email']));

    if ($action === 'google-link') {
        if ($email !== strtolower($currentUser['email']))
            jsonError('Email Google phải trùng email tài khoản đang đăng nhập.', 409);
        $stmt = $pdo->prepare('SELECT google_sub FROM nguoi_dung WHERE id = ?');
        $stmt->execute([$currentUser['id']]);
        $linkedSub = $stmt->fetch()['google_sub'] ?? null;
        if ($linkedSub !== null && $linkedSub !== $sub)
            jsonError('Tài khoản đã liên kết với một Google khác.', 409);
        if ($linkedSub === null) {
            try {
                $update = $pdo->prepare('UPDATE nguoi_dung SET google_sub = ? WHERE id = ? AND google_sub IS NULL');
                $update->execute([$sub, $currentUser['id']]);
                if ($update->rowCount() !== 1)
                    jsonError('Tài khoản vừa được liên kết trong phiên khác. Vui lòng tải lại hồ sơ.', 409);
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') jsonError('Google này đã liên kết với tài khoản khác.', 409);
                error_log('Google account linking failed: ' . $e->getMessage());
                jsonError('Không thể liên kết Google. Vui lòng thử lại.', 500);
            }
        }
        rotateGoogleCsrf();
        jsonOk(['message' => 'Đã liên kết tài khoản Google.', 'google_linked' => true]);
    }

    $stmt = $pdo->prepare('SELECT * FROM nguoi_dung WHERE google_sub = ? LIMIT 1');
    $stmt->execute([$sub]);
    $user = $stmt->fetch();
    if (!$user) {
        $stmt = $pdo->prepare('SELECT id FROM nguoi_dung WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        if ($stmt->fetchColumn())
            jsonError('Email này đã có tài khoản. Vui lòng đăng nhập bằng mật khẩu rồi liên kết Google trong hồ sơ.', 409);
        $name = trim((string)($claims['name'] ?? ''));
        $name = mb_substr($name !== '' ? $name : $email, 0, 150);
        // Google-only accounts have an unknown random password; no plaintext is stored.
        $unknownPasswordHash = password_hash(bin2hex(random_bytes(32)), PASSWORD_BCRYPT, ['cost' => 12]);
        try {
            $pdo->prepare("INSERT INTO nguoi_dung
                (email, mat_khau_hash, google_sub, ho_ten, vai_tro, cap_fpic_duoc_phep, trang_thai, password_login_enabled)
                VALUES (?, ?, ?, ?, 'reader', 'level_1_open', 'pending', 0)")
                ->execute([$email, $unknownPasswordHash, $sub, $name]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') jsonError('Email hoặc tài khoản Google đã tồn tại. Vui lòng thử lại.', 409);
            error_log('Google account creation failed: ' . $e->getMessage());
            jsonError('Không thể tạo tài khoản. Vui lòng thử lại.', 500);
        }
        rotateGoogleCsrf();
        jsonOk(['message' => 'Tài khoản Google đã được tạo và đang chờ quản trị viên duyệt.',
            'pending' => true], 202);
    }
    if ($user['trang_thai'] === 'pending')
        jsonError('Tài khoản đang chờ duyệt. Vui lòng liên hệ quản trị viên.', 403);
    if ($user['trang_thai'] === 'locked')
        jsonError('Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản trị viên.', 403);
    rotateGoogleCsrf();
    issueAuthSession($pdo, $user);
}

// ── POST /api/auth/logout ─────────────────────────────────────────────────
if ($method === 'POST' && $action === 'forgot-password') {
    handleForgotPassword($pdo, getJsonBody());
}

if ($method === 'POST' && $action === 'reset-password') {
    handleResetPassword($pdo, getJsonBody());
}

if ($method === 'POST' && $action === 'logout') {
    $user = requireAuth();
    $pdo->prepare("UPDATE nguoi_dung SET api_token = NULL, token_het_han = NULL WHERE id = ?")
        ->execute([$user['id']]);
    setcookie('heritage_session', '', [
        'expires' => time() - 3600,
        'path' => '/du_an_van_hoa/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    jsonOk(['message' => 'Đã đăng xuất thành công.']);
}

// ── GET /api/auth/me ──────────────────────────────────────────────────────
if ($method === 'GET' && $action === 'me') {
    $user = requireAuth();

    $stmt = $pdo->prepare("
        SELECT id, email, ho_ten, hoc_ham_hoc_vi, don_vi_cong_tac, khoa_ban_chuyen_mon,
               ma_orcid, anh_dai_dien, vai_tro, cap_fpic_duoc_phep,
               linh_vuc_chuyen_mon, cam_ket_fpic, xac_thuc_2fa, trang_thai,
                ngay_kich_hoat, created_at, updated_at,
                (google_sub IS NOT NULL) AS google_linked
        FROM nguoi_dung WHERE id = ? LIMIT 1
    ");
    $stmt->execute([$user['id']]);
    $profile = $stmt->fetch();

    // Lịch sử đánh dấu
    $bm = $pdo->prepare("
        SELECT y.id, y.ten_bo_suu_tap, y.ghi_chu_hoc_thuat, y.created_at,
               t.id AS tu_lieu_id, t.ten_tu_lieu, t.ma_tiep_nhan, t.anh_chinh
        FROM tu_lieu_yeu_thich y
        JOIN tu_lieu t ON t.id = y.tu_lieu_id
        WHERE y.nguoi_dung_id = ?
        ORDER BY y.created_at DESC LIMIT 50
    ");
    $bm->execute([$user['id']]);
    $profile['tu_lieu_yeu_thich'] = $bm->fetchAll();

    // Phân quyền RBAC
    $rbac = $pdo->prepare("SELECT phan_he, quyen_xem, quyen_bien_tap, quyen_duyet, quyen_xuat_ban FROM phan_quyen_he_thong WHERE nguoi_dung_id = ?");
    $rbac->execute([$user['id']]);
    $profile['phan_quyen'] = $rbac->fetchAll();

    jsonOk(['data' => $profile]);
}

// ── PUT /api/auth/me ──────────────────────────────────────────────────────
if ($method === 'PUT' && $action === 'me') {
    $user = requireAuth();
    $body = getJsonBody();

    $allowed = ['ho_ten','hoc_ham_hoc_vi','don_vi_cong_tac','khoa_ban_chuyen_mon',
                'ma_orcid','linh_vuc_chuyen_mon','cam_ket_fpic'];

    $fields = []; $params = [];
    foreach ($allowed as $f) {
        if (array_key_exists($f, $body)) {
            $fields[] = "`$f` = ?";
            $params[] = $f === 'ma_orcid' ? (trim((string)$body[$f]) ?: null) : $body[$f];
        }
    }

    // Đổi mật khẩu (tùy chọn)
    if (!empty($body['mat_khau_moi'])) {
        if (empty($body['mat_khau_cu'])) jsonError('Vui lòng nhập mật khẩu hiện tại.', 422);
        $cur = $pdo->prepare("SELECT mat_khau_hash FROM nguoi_dung WHERE id = ?");
        $cur->execute([$user['id']]);
        $hash = $cur->fetchColumn();
        if (!password_verify($body['mat_khau_cu'], $hash))
            jsonError('Mật khẩu hiện tại không chính xác.', 401);
        if (strlen($body['mat_khau_moi']) < 8)
            jsonError('Mật khẩu mới phải có ít nhất 8 ký tự.', 422);
        $fields[] = "mat_khau_hash = ?";
        $params[] = password_hash($body['mat_khau_moi'], PASSWORD_BCRYPT, ['cost' => 12]);
    }

    if (empty($fields)) jsonError('Không có dữ liệu cần cập nhật.', 422);

    $params[] = $user['id'];
    try {
        $pdo->prepare("UPDATE nguoi_dung SET " . implode(', ', $fields) . " WHERE id = ?")->execute($params);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') jsonError('ORCID đã được sử dụng.', 409);
        throw $e;
    }
    jsonOk(['message' => 'Cập nhật hồ sơ thành công.']);
}

jsonError('Endpoint không tồn tại. Kiểm tra lại URL và method.', 404);

function issueAuthSession(PDO $pdo, array $user): void {
    $token = 'dss_live_' . bin2hex(random_bytes(20));
    // The DB session uses +07:00; calculate and compare expiry in MySQL.
    // The API response uses UTC ISO 8601 so browsers parse it consistently.
    $expire = gmdate('Y-m-d\TH:i:s\Z', time() + TOKEN_EXPIRE_HOURS * 3600);
    $pdo->prepare("UPDATE nguoi_dung SET api_token = ?, token_het_han = DATE_ADD(NOW(), INTERVAL " . (int)TOKEN_EXPIRE_HOURS . " HOUR),
        ngay_kich_hoat = COALESCE(ngay_kich_hoat, NOW()) WHERE id = ?")
        ->execute([$token, $user['id']]);
    setcookie('heritage_session', $token, [
        'expires' => time() + TOKEN_EXPIRE_HOURS * 3600,
        'path' => '/du_an_van_hoa/',
        'secure' => googleRequestIsHttps(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    $rbacStmt = $pdo->prepare("SELECT phan_he, quyen_xem, quyen_bien_tap,
        quyen_duyet, quyen_xuat_ban FROM phan_quyen_he_thong WHERE nguoi_dung_id = ?");
    $rbacStmt->execute([$user['id']]);
    jsonOk([
        'message' => 'Đăng nhập thành công.',
        'token' => $token,
        'token_het_han' => $expire,
        'user' => [
            'id' => $user['id'],
            'email' => $user['email'],
            'ho_ten' => $user['ho_ten'],
            'hoc_ham_hoc_vi' => $user['hoc_ham_hoc_vi'],
            'don_vi_cong_tac' => $user['don_vi_cong_tac'],
            'anh_dai_dien' => $user['anh_dai_dien'],
            'vai_tro' => $user['vai_tro'],
            'cap_fpic_duoc_phep' => $user['cap_fpic_duoc_phep'],
            'cam_ket_fpic' => (bool)$user['cam_ket_fpic'],
        ],
        'phan_quyen' => $rbacStmt->fetchAll(),
    ]);
}
