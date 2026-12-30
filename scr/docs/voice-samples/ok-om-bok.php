<?php
require_once __DIR__ . '/../../api/config/database.php';
require_once __DIR__ . '/../../api/helpers/auth.php';
require_once __DIR__ . '/../../api/helpers/qr_narration_text.php';
$pdo = getDB();
$stmt = $pdo->prepare('SELECT trang_thai, cap_do_truy_cap FROM tu_lieu WHERE id = ? LIMIT 1');
$stmt->execute([19]);
$item = $stmt->fetch();
if (!$item || $item['trang_thai'] !== 'da_xuat_ban') { http_response_code(404); exit('Mẫu không khả dụng.'); }
if (!checkFpicAccess($item['cap_do_truy_cap'], qrViewerFromCookie($pdo))) { http_response_code(403); exit('Bạn không có quyền nghe mẫu.'); }
header('Cache-Control: private, no-store');
if (isset($_GET['audio'])) {
    $file = '/var/cache/heritage/tts/previews/ok-om-bok-v1.mp3';
    if (!is_file($file)) { http_response_code(404); exit('Mẫu chưa được tạo.'); }
    header('Content-Type: audio/mpeg');
    header('Content-Length: ' . filesize($file));
    header('X-Content-Type-Options: nosniff');
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'HEAD') readfile($file);
    exit;
}
header('Content-Type: text/html; charset=utf-8');
?>
<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Nghe thử cách đọc Ok Om Bok</title>
<style>body{font:16px/1.7 system-ui,sans-serif;background:#fcf9f8;color:#30221d;max-width:640px;margin:40px auto;padding:0 20px}h1{font-size:26px;color:#7e2112}audio{width:100%;margin:18px 0}a{color:#7e2112}</style></head><body>
<h1>Nghe thử cách đọc Ok Om Bok</h1>
<p>Câu mẫu: “Lễ Ok Om Bok là lễ cúng Trăng của đồng bào Khmer.”</p>
<p>Cách đọc đang thử: <strong>Ốc ôm bốc</strong>. Giọng tổng hợp Viettel AI, dùng cấu hình giọng hiện tại của website.</p>
<audio controls preload="metadata" src="?audio=1">Trình duyệt không hỗ trợ âm thanh.</audio>
<p><a href="?audio=1">Mở tệp âm thanh</a></p>
<p>Đây là mẫu ngắn đã dùng để xác nhận cách đọc trước khi áp dụng cho giọng đọc QR.</p>
</body></html>
