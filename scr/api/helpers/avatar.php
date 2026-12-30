<?php
require_once __DIR__ . '/google_auth.php';

function avatarCsrfToken(int $userId): string {
    googleSession();
    if (($_SESSION['avatar_csrf_user'] ?? 0) !== $userId || empty($_SESSION['avatar_csrf'])) {
        $_SESSION['avatar_csrf_user'] = $userId;
        $_SESSION['avatar_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['avatar_csrf'];
}

function requireAvatarCsrf(int $userId): void {
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $scheme = googleRequestIsHttps() ? 'https' : 'http';
    $expectedOrigin = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? '');
    if (!is_string($token) || !hash_equals(avatarCsrfToken($userId), $token) ||
        ($_SERVER['HTTP_ORIGIN'] ?? '') !== $expectedOrigin) {
        jsonError('Yêu cầu không hợp lệ hoặc phiên đã hết hạn. Hãy tải lại trang.', 403);
    }
}

function avatarPrivateDir(): string { return '/var/private/heritage/avatars'; }
function avatarPublicDir(): string { return dirname(__DIR__, 2) . '/uploads/avatars/approved'; }

function avatarSafePrivateName(?string $name): ?string {
    return is_string($name) && preg_match('/^[a-f0-9]{40}\.webp$/D', $name) ? $name : null;
}

function avatarManagedPublicName(?string $path): ?string {
    if (!is_string($path)) return null;
    return preg_match('~^uploads/avatars/approved/([a-f0-9]{40}\.webp)$~D', $path, $match) ? $match[1] : null;
}

function avatarDeleteOldPublic(PDO $pdo, ?string $path): void {
    $name = avatarManagedPublicName($path);
    if ($name === null) return;
    $check = $pdo->prepare('SELECT COUNT(*) FROM nguoi_dung WHERE anh_dai_dien = ?');
    $check->execute([$path]);
    if ((int)$check->fetchColumn() === 0) @unlink(avatarPublicDir() . '/' . $name);
}

function avatarProcessUpload(array $file): string {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        if (in_array($file['error'] ?? null, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true))
            jsonError('Ảnh vượt giới hạn tải lên của máy chủ (tối đa 5 MB).', 413);
        jsonError('Không nhận được tệp ảnh. Hãy chọn ảnh và thử lại.', 422);
    }
    $size = (int)($file['size'] ?? 0);
    if ($size < 1 || $size > 5 * 1024 * 1024) jsonError('Ảnh phải có dung lượng từ 1 byte đến 5 MB.', 413);
    $tmp = $file['tmp_name'] ?? '';
    if (!is_string($tmp) || !is_uploaded_file($tmp)) jsonError('Tệp tải lên không hợp lệ.', 422);
    $info = @getimagesize($tmp);
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    $types = ['image/jpeg' => IMAGETYPE_JPEG, 'image/png' => IMAGETYPE_PNG, 'image/webp' => IMAGETYPE_WEBP];
    if (!$info || !isset($types[$mime]) || $info[2] !== $types[$mime])
        jsonError('Chỉ nhận ảnh JPEG, PNG hoặc WebP hợp lệ.', 422);
    [$width, $height] = $info;
    if ($width < 64 || $height < 64 || $width > 6000 || $height > 6000 || $width * $height > 20000000)
        jsonError('Ảnh cần có kích thước 64–6000 px mỗi chiều và không quá 20 triệu điểm ảnh.', 422);
    try {
        $source = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($tmp),
            'image/png' => @imagecreatefrompng($tmp),
            'image/webp' => @imagecreatefromwebp($tmp),
        };
        if (!$source) jsonError('Không thể đọc nội dung ảnh.', 422);
        $scale = min(1, 512 / max($width, $height));
        $newWidth = max(1, (int)round($width * $scale));
        $newHeight = max(1, (int)round($height * $scale));
        $canvas = imagecreatetruecolor($newWidth, $newHeight);
        if (!$canvas) jsonError('Không thể xử lý ảnh.', 500);
        imagealphablending($canvas, true);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefilledrectangle($canvas, 0, 0, $newWidth, $newHeight, $white);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        $name = bin2hex(random_bytes(20)) . '.webp';
        $path = avatarPrivateDir() . '/' . $name;
        if (!imagewebp($canvas, $path, 85)) jsonError('Không thể lưu ảnh. Hãy thử lại.', 500);
        chmod($path, 0600);
        return $name;
    } finally {
        if (isset($source) && $source instanceof GdImage) imagedestroy($source);
        if (isset($canvas) && $canvas instanceof GdImage) imagedestroy($canvas);
    }
}
