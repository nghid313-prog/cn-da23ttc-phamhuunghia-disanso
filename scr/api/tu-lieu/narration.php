<?php
/** Giọng đọc giới thiệu riêng cho từng ngôn ngữ; không dùng audio_preview. */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/auth.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'OPTIONS') setCorsHeaders();
header('Content-Type: application/json; charset=utf-8');
$pdo = getDB();
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$lang = $_GET['lang'] ?? '';
if (!$id || $id <= 0 || !in_array($lang, ['vi', 'en'], true)) {
    jsonError('Mã tư liệu hoặc ngôn ngữ không hợp lệ.', 422);
}
$column = $lang === 'vi' ? 'thuyet_minh_vi' : 'thuyet_minh_en';

function narrationFilePath(string $relative): ?string {
    if (!preg_match('~^uploads/narration/[a-f0-9]{32}\.mp3$~', $relative)) return null;
    $directory = realpath(__DIR__ . '/../../uploads/narration');
    $path = realpath(__DIR__ . '/../../' . $relative);
    return $directory && $path && str_starts_with($path, $directory . DIRECTORY_SEPARATOR) && is_file($path)
        ? $path : null;
}

function removeUnusedNarration(PDO $pdo, ?string $relative): void {
    if (!$relative || !preg_match('~^uploads/narration/[a-f0-9]{32}\.mp3$~', $relative)) return;
    $check = $pdo->prepare('SELECT 1 FROM tu_lieu WHERE thuyet_minh_vi = ? OR thuyet_minh_en = ? LIMIT 1');
    $check->execute([$relative, $relative]);
    if ($check->fetchColumn()) return;
    $path = narrationFilePath($relative);
    if ($path) unlink($path);
}

function narrationViewer(PDO $pdo): ?array {
    $bearer = getAuthUser();
    if ($bearer) return $bearer;
    $token = $_COOKIE['heritage_session'] ?? '';
    if (!is_string($token) || $token === '') return null;
    $stmt = $pdo->prepare("SELECT id, vai_tro, cap_fpic_duoc_phep FROM nguoi_dung
        WHERE api_token = ? AND trang_thai = 'active'
        AND (token_het_han IS NULL OR token_het_han > NOW()) LIMIT 1");
    $stmt->execute([$token]);
    return $stmt->fetch() ?: null;
}

if ($method === 'GET' || $method === 'HEAD') {
    $stmt = $pdo->prepare("SELECT $column AS path, trang_thai, cap_do_truy_cap, nguoi_tao_id
        FROM tu_lieu WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $archive = $stmt->fetch();
    if (!$archive) jsonError('Không tìm thấy tư liệu.', 404);
    $viewer = narrationViewer($pdo);
    if ($archive['trang_thai'] !== 'da_xuat_ban' &&
        (!$viewer || (!in_array($viewer['vai_tro'], ['admin', 'reviewer'], true) &&
        (int)$archive['nguoi_tao_id'] !== (int)$viewer['id']))) {
        jsonError('Không tìm thấy tư liệu.', 404);
    }
    if (!checkFpicAccess($archive['cap_do_truy_cap'], $viewer)) {
        jsonError('Bạn không đủ quyền nghe phần giới thiệu này.', 403);
    }
    $path = narrationFilePath((string)($archive['path'] ?? ''));
    if (!$path) jsonError('Chưa có tệp giọng đọc cho ngôn ngữ này.', 404);
    $size = filesize($path);
    if ($size === false || $size <= 0) jsonError('Tệp giọng đọc không hợp lệ.', 404);
    $start = 0;
    $end = $size - 1;
    $range = $_SERVER['HTTP_RANGE'] ?? '';
    if ($range !== '') {
        if (!preg_match('/^bytes=(\d*)-(\d*)$/', $range, $match) || ($match[1] === '' && $match[2] === '')) {
            header("Content-Range: bytes */$size");
            jsonError('Khoảng byte không hợp lệ.', 416);
        }
        if ($match[1] === '') {
            $suffix = (int)$match[2];
            if ($suffix <= 0) jsonError('Khoảng byte không hợp lệ.', 416);
            $start = max(0, $size - $suffix);
        } else {
            $start = (int)$match[1];
            if ($match[2] !== '') $end = min($end, (int)$match[2]);
        }
        if ($start >= $size || $end < $start) {
            header("Content-Range: bytes */$size");
            jsonError('Khoảng byte không hợp lệ.', 416);
        }
        http_response_code(206);
        header("Content-Range: bytes $start-$end/$size");
    }
    header('Content-Type: audio/mpeg');
    header('Content-Disposition: inline');
    header('Accept-Ranges: bytes');
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    header('Content-Length: ' . ($end - $start + 1));
    if ($method !== 'HEAD') {
        $handle = fopen($path, 'rb');
        if (!$handle) jsonError('Không thể mở tệp giọng đọc.', 500);
        fseek($handle, $start);
        for ($remaining = $end - $start + 1; $remaining > 0 && !connection_aborted();) {
            $chunk = fread($handle, min(65536, $remaining));
            if ($chunk === false || $chunk === '') break;
            echo $chunk;
            $remaining -= strlen($chunk);
        }
        fclose($handle);
    }
    exit;
}

setCorsHeaders();
requireSuperAdmin();
$stmt = $pdo->prepare("SELECT $column AS path FROM tu_lieu WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$archive = $stmt->fetch();
if (!$archive) jsonError('Không tìm thấy tư liệu.', 404);

if ($method === 'DELETE') {
    $pdo->prepare("UPDATE tu_lieu SET $column = NULL WHERE id = ?")->execute([$id]);
    removeUnusedNarration($pdo, $archive['path']);
    jsonOk(['message' => 'Đã gỡ tệp giới thiệu.']);
}
if ($method !== 'POST') jsonError('Phương thức không được hỗ trợ.', 405);

$postLimit = (int)ini_get('post_max_size') * 1048576;
if ($postLimit > 0 && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > $postLimit)
    jsonError('Yêu cầu vượt giới hạn tải lên của PHP.', 413);
if (!isset($_FILES['file']) || !is_array($_FILES['file'])) jsonError('Vui lòng chọn MP3.', 422);
$file = $_FILES['file'];
if (in_array((int)$file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true))
    jsonError('Tệp vượt upload_max_filesize của PHP.', 413);
if ((int)$file['error'] !== UPLOAD_ERR_OK) jsonError('Tải tệp thất bại.', 422);
if (!is_string($file['name'] ?? null) || !is_string($file['tmp_name'] ?? null) ||
    !is_uploaded_file($file['tmp_name']) || strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) !== 'mp3' ||
    (int)$file['size'] <= 0 || (int)$file['size'] > 20 * 1048576)
    jsonError('Chỉ nhận MP3 hợp lệ, dung lượng tối đa 20 MB.', 422);
$handle = fopen($file['tmp_name'], 'rb');
$header = $handle ? fread($handle, 12) : '';
if ($handle) fclose($handle);
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
if (!in_array($mime, ['audio/mpeg', 'audio/mp3'], true) ||
    !(str_starts_with($header, 'ID3') || (strlen($header) >= 2 && ord($header[0]) === 0xff && (ord($header[1]) & 0xe0) === 0xe0)))
    jsonError('Nội dung tệp không phải MP3.', 422);
$directory = __DIR__ . '/../../uploads/narration';
if (!is_dir($directory) && !mkdir($directory, 0755, true)) jsonError('Không thể tạo thư mục tệp.', 500);
$relative = 'uploads/narration/' . bin2hex(random_bytes(16)) . '.mp3';
$destination = __DIR__ . '/../../' . $relative;
if (!move_uploaded_file($file['tmp_name'], $destination)) jsonError('Không thể lưu MP3.', 500);
try {
    $pdo->beginTransaction();
    $lock = $pdo->prepare("SELECT $column AS path FROM tu_lieu WHERE id = ? FOR UPDATE");
    $lock->execute([$id]);
    $old = $lock->fetchColumn();
    $pdo->prepare("UPDATE tu_lieu SET $column = ? WHERE id = ?")->execute([$relative, $id]);
    $pdo->commit();
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    unlink($destination);
    error_log('Narration upload failed: ' . $error->getMessage());
    jsonError('Không thể lưu tệp giới thiệu. Vui lòng thử lại.', 500);
}
removeUnusedNarration($pdo, is_string($old) ? $old : null);
jsonOk(['message' => 'Đã lưu MP3 giới thiệu.', 'lang' => $lang], 201);
