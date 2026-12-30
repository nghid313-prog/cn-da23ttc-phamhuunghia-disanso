<?php
/** Viettel AI speech for the text visible on a valid QR page. */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/qr_narration_text.php';
require_once __DIR__ . '/../helpers/viettel_tts.php';
require_once __DIR__ . '/../helpers/tts_pronunciation.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store');
if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD');
    jsonError('Phương thức không được hỗ trợ.', 405);
}
$token = $_GET['token'] ?? null;
$language = $_GET['lang'] ?? 'vi';
if ($language !== 'vi') jsonError('English audio uses an available English browser voice.', 422);
if (!is_string($token) || $token === '' || strlen($token) > 64) {
    jsonError('Mã QR không hợp lệ.', 404);
}

$pdo = getDB();
$stmt = $pdo->prepare('SELECT t.id, t.ten_tu_lieu, t.ten_ban_dia, t.dc_creator, t.dc_date,
    t.dc_coverage_spatial, t.dc_description, t.cap_do_truy_cap, t.trang_thai,
    d.ten_dan_toc, c.ten_chu_de FROM qr_registry q
    JOIN tu_lieu t ON t.id = q.tu_lieu_id JOIN dan_toc d ON d.id = t.dan_toc_id
    JOIN chu_de c ON c.id = t.chu_de_id WHERE q.ma_qr_token = ? AND q.revoked_at IS NULL LIMIT 1');
$stmt->execute([$token]);
$qr = $stmt->fetch();
if (!$qr || $qr['trang_thai'] !== 'da_xuat_ban') {
    jsonError('Mã QR không hợp lệ hoặc tư liệu chưa xuất bản.', 404);
}
if (!checkFpicAccess($qr['cap_do_truy_cap'], qrViewerFromCookie($pdo))) {
    jsonError('Bạn không đủ quyền nghe tư liệu này.', 403);
}

$parts = qrSpokenParts($qr);
$text = implode("\n", $parts);
$ttsParts = array_map('viettelTtsPronunciation', $parts);
$ttsText = implode("\n", $ttsParts);
if ($text === '') jsonError('Tư liệu này chưa có nội dung để đọc.', 404);
$textHash = hash('sha256', $text);
try {
    $voice = viettelTtsVoice();
} catch (ViettelTtsFailure $failure) {
    jsonError($failure->getMessage(), $failure->httpStatus);
}

$cacheDir = '/var/cache/heritage/tts';
$cacheKey = hash('sha256', "viettel-ai-mp3-v2\nvi\n" . $voice . "\n1.0\n" . $qr['id'] . "\n" . $ttsText);
$path = $cacheDir . '/' . (int)$qr['id'] . '-' . $cacheKey . '.mp3';
// Reuse existing, content-matched Vietnamese audio without spending the quota again.
$legacyKey = hash('sha256', "viettel-ai-mp3-v1\n" . $voice . "\n1.0\n" . $qr['id'] . "\n" . $ttsText);
$legacyPath = $cacheDir . '/' . (int)$qr['id'] . '-' . $legacyKey . '.mp3';
if (!is_file($path) && is_file($legacyPath) && filesize($legacyPath) > 1000) $path = $legacyPath;
header('X-Narration-Language: vi');
$wasCached = is_file($path) && filesize($path) > 0;
$calls = 0;
$charactersSent = 0;

// HEAD can check metadata and access, but never spends Viettel characters.
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'HEAD' && !$wasCached) {
    http_response_code(204);
    header('X-Narration-Provider: viettel-ai');
    header('X-Narration-Cache: MISS');
    header('X-Narration-Text-SHA256: ' . $textHash);
    header('X-Narration-Speech-SHA256: ' . hash('sha256', $ttsText));
    header('X-Narration-Calls: 0');
    header('X-Narration-Chars-Sent: 0');
    exit;
}

if (!$wasCached) {
    if (!is_dir($cacheDir) || !is_writable($cacheDir) || !is_executable('/usr/bin/ffmpeg')) {
        jsonError('Máy chủ chưa sẵn sàng tạo giọng đọc Viettel AI. Vui lòng liên hệ quản trị viên.', 503);
    }
    $lock = fopen($path . '.lock', 'c');
    if (!$lock) jsonError('Không thể chuẩn bị giọng đọc. Vui lòng thử lại.', 503);
    $failure = null;
    try {
        if (!flock($lock, LOCK_EX)) throw new ViettelTtsFailure('Không thể chuẩn bị giọng đọc. Vui lòng thử lại.');
        if (is_file($path) && filesize($path) > 0) {
            $wasCached = true;
        } else {
            $chunks = viettelTtsChunks($ttsParts);
            if (!$chunks) throw new ViettelTtsFailure('Tư liệu này chưa có nội dung để đọc.', 404);
            set_time_limit(600);
            $tempDir = $cacheDir . '/.' . (int)$qr['id'] . '-' . bin2hex(random_bytes(8));
            if (!mkdir($tempDir, 0700)) throw new ViettelTtsFailure('Không thể chuẩn bị bộ nhớ giọng đọc.');
            try {
                $files = [];
                foreach ($chunks as $index => $chunk) {
                    $calls++;
                    $charactersSent += mb_strlen($chunk);
                    $audio = viettelTtsSynthesize($chunk, $voice);
                    $file = $tempDir . '/part-' . sprintf('%04d', $index) . '.mp3';
                    if (file_put_contents($file, $audio) !== strlen($audio)) {
                        throw new ViettelTtsFailure('Không thể lưu đoạn âm thanh Viettel AI.');
                    }
                    $files[] = $file;
                }
                $joined = $tempDir . '/joined.mp3';
                viettelTtsJoinMp3($files, $joined);
                if (!rename($joined, $path)) throw new ViettelTtsFailure('Không thể lưu âm thanh đã tạo.');
            } finally {
                foreach (glob($tempDir . '/*') ?: [] as $file) {
                    if (is_file($file)) unlink($file);
                }
                rmdir($tempDir);
            }
        }
    } catch (ViettelTtsFailure $error) {
        $failure = $error;
    } catch (Throwable $error) {
        $failure = new ViettelTtsFailure('Không thể tạo giọng đọc lúc này. Vui lòng thử lại sau.');
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
    if ($failure) jsonError($failure->getMessage(), $failure->httpStatus);
}

$size = filesize($path);
if ($size === false || $size < 1000) jsonError('Không thể mở âm thanh đã tạo. Vui lòng thử lại.', 503);
header('Content-Type: audio/mpeg');
header('Content-Length: ' . $size);
header('Content-Disposition: inline');
header('X-Content-Type-Options: nosniff');
header('X-Narration-Provider: viettel-ai');
header('X-Narration-Voice: ' . $voice);
header('X-Narration-Text-SHA256: ' . $textHash);
header('X-Narration-Speech-SHA256: ' . hash('sha256', $ttsText));
header('X-Narration-Cache: ' . ($wasCached ? 'HIT' : 'MISS'));
header('X-Narration-Calls: ' . $calls);
header('X-Narration-Chars-Sent: ' . $charactersSent);
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'HEAD') exit;
readfile($path);
