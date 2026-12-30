<?php
require_once __DIR__ . '/../../api/config/database.php';
require_once __DIR__ . '/../../api/helpers/auth.php';
require_once __DIR__ . '/../../api/helpers/qr_narration_text.php';

$pdo = getDB();
$stmt = $pdo->prepare('SELECT trang_thai, cap_do_truy_cap FROM tu_lieu WHERE id = ? LIMIT 1');
$stmt->execute([15]);
$record = $stmt->fetch();
if (!$record || $record['trang_thai'] !== 'da_xuat_ban') {
    http_response_code(404);
    exit('Mẫu giọng đọc không còn khả dụng.');
}
if (!checkFpicAccess($record['cap_do_truy_cap'], qrViewerFromCookie($pdo))) {
    http_response_code(403);
    exit('Bạn không có quyền nghe mẫu của tư liệu này.');
}

if (isset($_GET['audio'])) {
    $files = ['viettel' => 'id15-viettel.mp3', 'piper' => 'id15-piper.mp3', 'espeak' => 'id15-espeak.mp3'];
    $name = $_GET['audio'];
    if (!is_string($name) || !isset($files[$name])) {
        http_response_code(404);
        exit;
    }
    $path = __DIR__ . '/' . $files[$name];
    if (!is_file($path)) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: audio/mpeg');
    header('Content-Length: ' . filesize($path));
    header('Content-Disposition: inline; filename="' . $files[$name] . '"');
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'HEAD') readfile($path);
    exit;
}

header('Content-Type: text/html; charset=utf-8');
$excerpt = file_get_contents(__DIR__ . '/id15-excerpt.txt');
$viettelExcerpt = file_get_contents(__DIR__ . '/id15-viettel-excerpt.txt');
if ($excerpt === false) {
    http_response_code(500);
    $excerpt = 'Chưa thể mở đoạn văn mẫu.';
}
if ($viettelExcerpt === false) {
    http_response_code(500);
    $viettelExcerpt = 'Chưa thể mở đoạn văn mẫu Viettel AI.';
}
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="icon" type="image/svg+xml" href="../../assets/favicon.svg">
  <title>So sánh giọng đọc ID 15 | Di Sản Số</title>
  <style>
    :root { color-scheme: light; font-family: system-ui, sans-serif; background: #f7f2ed; color: #342620; }
    body { margin: 0; padding: clamp(1rem, 4vw, 2.5rem); }
    main { max-width: 850px; margin: auto; }
    h1 { color: #7e2112; line-height: 1.25; }
    .cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 310px), 1fr)); gap: 1rem; }
    section { padding: 1.25rem; border: 1px solid #dec0ba; border-radius: 1rem; background: #fff; }
    audio { width: 100%; margin: .75rem 0; }
    pre { white-space: pre-wrap; overflow-wrap: anywhere; line-height: 1.7; font: inherit; }
    a { color: #7e2112; }
    .note { line-height: 1.6; }
  </style>
</head>
<body><main>
  <p><a href="../../chi-tiet-tu-lieu.php?id=15">← Hồ sơ tư liệu ID 15</a></p>
  <h1>So sánh giọng đọc tiếng Việt</h1>
  <p class="note">Mẫu Viettel AI dùng đoạn ngắn nguyên văn từ tư liệu ID 15. Hai mẫu Piper và eSpeak trước đó dùng đoạn dài hơn. Các mẫu này chỉ để so sánh giọng đọc.</p>
  <div class="cards">
    <section><h2>Viettel AI · Diễm My (miền Nam)</h2><audio controls preload="metadata" src="?audio=viettel"></audio><p><a href="?audio=viettel" download="id15-viettel.mp3">Tải mẫu Viettel AI</a></p></section>
    <section><h2>Piper · vi_VN-vais1000-medium</h2><audio controls preload="metadata" src="?audio=piper"></audio><p><a href="?audio=piper" download="id15-piper.mp3">Tải mẫu Piper</a></p></section>
    <section><h2>eSpeak NG · giọng hiện tại</h2><audio controls preload="metadata" src="?audio=espeak"></audio><p><a href="?audio=espeak" download="id15-espeak.mp3">Tải mẫu eSpeak</a></p></section>
  </div>
  <section style="margin-top: 1rem"><h2>Đoạn văn mẫu Viettel AI</h2><pre><?= htmlspecialchars($viettelExcerpt, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></pre></section>
  <section style="margin-top: 1rem"><h2>Đoạn văn của hai mẫu trước</h2><pre><?= htmlspecialchars($excerpt, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></pre></section>
  <p class="note">Hãy nghe dấu tiếng Việt và các tên riêng “Rô-băm”, “Khmer”, “Sóc Trăng”. <a href="https://huggingface.co/rhasspy/piper-voices/blob/main/vi/vi_VN/vais1000/medium/MODEL_CARD" target="_blank" rel="noopener noreferrer">Thông tin mô hình Piper</a>.</p>
</main></body>
</html>
