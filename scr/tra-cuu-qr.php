<?php
require_once __DIR__ . '/api/config/database.php';
require_once __DIR__ . '/api/helpers/auth.php';
require_once __DIR__ . '/api/helpers/qr_url.php';
require_once __DIR__ . '/api/helpers/qr_narration_text.php';
require_once __DIR__ . '/api/helpers/qr_translation.php';
require_once __DIR__ . '/api/helpers/linked_videos.php';

$token = $_GET['token'] ?? '';
$qr = null;
$message = '';
if (!is_string($token) || $token === '' || strlen($token) > 64) {
    $message = 'Mã QR không hợp lệ. Vui lòng kiểm tra lại đường dẫn hoặc quét lại tem.';
    http_response_code(404);
} else {
    $pdo = getDB();
    $stmt = $pdo->prepare('SELECT q.id AS qr_id, q.tu_lieu_id, q.ma_accession, q.ma_qr_token, q.revoked_at,
        t.ten_tu_lieu, t.ten_ban_dia, t.anh_chinh, t.dc_creator, t.dc_date,
        t.dc_coverage_spatial, t.dc_description, t.gioi_thieu_en, t.ten_tu_lieu_en, t.qr_metadata_en,
        t.video_lien_ket, t.cap_do_truy_cap, t.trang_thai,
        d.ten_dan_toc, c.ten_chu_de FROM qr_registry q
        JOIN tu_lieu t ON t.id = q.tu_lieu_id JOIN dan_toc d ON d.id = t.dan_toc_id
        JOIN chu_de c ON c.id = t.chu_de_id WHERE q.ma_qr_token = ? LIMIT 1');
    $stmt->execute([$token]);
    $qr = $stmt->fetch() ?: null;
    if ($qr && $qr['revoked_at'] !== null) {
        $qr=null;$message='Mã QR đã được thu hồi.';http_response_code(410);
    } elseif (!$qr || $qr['trang_thai'] !== 'da_xuat_ban') {
        $qr = null;
        $deleted = $pdo->prepare('SELECT 1 FROM qr_tu_lieu_da_xoa WHERE ma_qr_token=?');
        $deleted->execute([$token]);
        $wasDeleted = (bool)$deleted->fetchColumn();
        $message = $wasDeleted ? 'Tư liệu không còn tồn tại. Mã QR này thuộc tư liệu đã được xóa.' : 'Mã QR không hợp lệ hoặc tư liệu chưa được xuất bản.';
        http_response_code($wasDeleted ? 410 : 404);
    } else {
        $user = qrViewerFromCookie($pdo);
        if (!checkFpicAccess($qr['cap_do_truy_cap'], $user)) {
            $qr = null;
            $message = 'Tư liệu này được bảo vệ theo quy định FPIC. Vui lòng đăng nhập với cấp độ phù hợp.';
            http_response_code(403);
        } else {
            qrLogScan($pdo, (int)$qr['qr_id']);
        }
    }
}
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
function h($value): string { return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
$detailUrl = $qr ? 'chi-tiet-tu-lieu.php?id=' . (int)$qr['tu_lieu_id'] . '&from=qr' : '';
$image = $qr['anh_chinh'] ?? '';
if (!preg_match('~^(https?://|/(?!/)|assets/|uploads/)~i', $image)) $image = '';
$mediaRegistry = json_decode(file_get_contents(__DIR__ . '/assets/media-credits.json'), true) ?: [];
$imageCredit = $mediaRegistry[$image] ?? null;
$content = $qr ? ['vi' => qrLanguageContent($qr, 'vi'), 'en' => qrLanguageContent($qr, 'en')] : null;
$videos = [];
if ($qr) {
    $files = $pdo->prepare("SELECT id FROM tep_dinh_kem WHERE tu_lieu_id=? AND loai_file='video' AND dinh_dang_mime='video/mp4' AND la_master_file=0 ORDER BY thu_tu,id");
    $files->execute([(int)$qr['tu_lieu_id']]);
    $videos = $files->fetchAll();
}
$englishError = match (http_response_code()) {
    403 => 'This material is protected by FPIC access rules. Please sign in with the required permission.',
    410 => 'This QR code has been revoked or its material has been deleted.',
    default => 'The QR code is invalid or the material is not published.',
};
?>
<!doctype html><html lang="vi"><head><link rel="icon" type="image/svg+xml" href="assets/favicon.svg"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="referrer" content="same-origin">
<title><?= $qr ? h($qr['ten_tu_lieu']) : 'Tra cứu QR' ?> | Di Sản Số</title>
<link rel="stylesheet" href="css/archive-narration.css?v=20261009-qr-vi"><link rel="stylesheet" href="css/qr-language.css?v=20261218"><script src="https://cdn.tailwindcss.com"></script></head>
<body class="min-h-screen bg-[#1b110f] text-[#f3deda] font-sans">
<header class="border-b border-[#57423e] px-5 py-4 flex flex-wrap items-center gap-5"><a href="index.php" class="text-[#ffb4a6] font-semibold">DI SẢN SỐ</a><span data-qr-label="header">Tra cứu tư liệu bằng mã QR</span></header>
<main class="max-w-3xl mx-auto px-5 py-8">
<nav class="qr-languages" aria-label="Ngôn ngữ / Language"><button type="button" data-qr-language="vi" lang="vi" aria-pressed="true">Tiếng Việt</button><button type="button" data-qr-language="en" lang="en" aria-pressed="false">English</button></nav>
<noscript><p>Vui lòng bật JavaScript để đổi ngôn ngữ và nghe nội dung. Enable JavaScript to select English and listen.</p></noscript>
<?php if (!$qr): ?>
<section id="qr-error" class="bg-[#332725] rounded-xl p-7" role="alert"><h1 class="text-2xl font-semibold mb-3" data-qr-label="errorTitle">Không thể mở tư liệu</h1>
<p data-qr-error-vi="<?= h($message) ?>" data-qr-error-en="<?= h($englishError) ?>"><?= h($message) ?></p><?php if (http_response_code() === 403): ?><a class="text-[#ffb4a6] underline inline-block mt-4" href="dang-nhap.php" data-qr-label="login">Đăng nhập</a><?php endif; ?></section>
<?php else: ?>
<article id="qr-result" data-archive-id="<?= (int)$qr['tu_lieu_id'] ?>" class="bg-[#281d1b] rounded-xl overflow-hidden">
<?php if ($image): ?><figure><img id="qr-main-image" class="w-full max-h-80 object-cover" src="<?= h($image) ?>" alt="<?= h($qr['ten_tu_lieu']) ?>">
<?php if ($imageCredit): ?><figcaption lang="vi" class="media-credit px-6 pt-3 text-sm leading-6"><?= h($imageCredit['caption']) ?>
<?php if (($imageCredit['status'] ?? '') !== 'unverified'): ?>Ảnh: <?= h($imageCredit['author']) ?> · <a class="underline" href="<?= h($imageCredit['source']) ?>" target="_blank" rel="noopener noreferrer">Nguồn</a> · <a class="underline" href="<?= h($imageCredit['license_url']) ?>" target="_blank" rel="noopener noreferrer"><?= h($imageCredit['license']) ?></a><?php endif; ?></figcaption><?php endif; ?></figure><?php endif; ?>
<div class="p-6 space-y-5"><p class="text-sm text-[#ffb871]"><span data-qr-label="accession">Mã tiếp nhận</span> <?= h($qr['ma_accession']) ?></p>
<section id="qr-narration" class="heritage-narration heritage-narration--dark" aria-label="Nghe giới thiệu tư liệu"><h2>Nghe giới thiệu</h2><p>Đang chuẩn bị giọng đọc…</p></section>
<div id="qr-content" lang="vi"><h1 data-qr-read class="text-3xl font-semibold mt-2"><?= h($content['vi']['title']) ?></h1>
<?php if ($content['vi']['native']): ?><p data-qr-read class="text-[#dec0ba] mt-2"><?= h($content['vi']['native']) ?></p><?php endif; ?>
<div id="qr-metadata" class="grid sm:grid-cols-2 gap-3 text-sm mt-5"><?php foreach ($content['vi']['metadata'] as $row): ?><p data-qr-read><strong><?= h($row['label']) ?></strong> <?= h($row['value']) ?></p><?php endforeach; ?></div>
<div id="qr-description" class="space-y-5 mt-5"><?php foreach ($content['vi']['blocks'] as $block): ?>
<?php if ($block['kind'] === 'heading'): ?><h2 data-qr-read class="text-xl font-semibold pt-2"><?= h($block['text']) ?></h2><?php else: ?><p data-qr-read class="leading-7 whitespace-pre-line"><?= h($block['text']) ?></p><?php endif; ?>
<?php endforeach; ?></div></div>
<section id="qr-translation-missing" lang="en" hidden role="status"><h1 class="text-2xl font-semibold">English translation is not available yet.</h1><button type="button" data-qr-back class="underline mt-3">Quay về Tiếng Việt / Back to Vietnamese</button></section>
<?php if ($videos || linkedVideosDecode($qr['video_lien_ket'])): ?><section id="qr-videos" class="space-y-4"><h2 data-qr-label="videos" class="text-xl font-semibold">Video tư liệu</h2>
<?php foreach ($videos as $video): ?><video controls playsinline preload="none" class="w-full rounded-lg" aria-label="Video" src="api/tu-lieu/?action=stream-video&amp;fid=<?= (int)$video['id'] ?>"></video><?php endforeach; ?>
<?php foreach (linkedVideosDecode($qr['video_lien_ket']) as $i => $video): if (!filter_var($video['url'] ?? '', FILTER_VALIDATE_URL) || !str_starts_with($video['url'], 'https://')) continue; ?><p><a href="<?= h($video['url']) ?>" target="_blank" rel="noopener noreferrer" class="underline"><span data-qr-label="sourceVideo">Xem video tại nguồn</span> <?= $i + 1 ?></a></p><?php endforeach; ?></section><?php endif; ?>
<div class="flex flex-wrap gap-3"><a id="detail-link" data-qr-label="detail" class="bg-[#9e3827] rounded-lg px-5 py-3 font-semibold" href="<?= h($detailUrl) ?>">Mở hồ sơ tư liệu</a>
<button id="share-link" data-qr-label="share" type="button" class="border border-[#a58b86] rounded-lg px-5 py-3">Chia sẻ liên kết QR</button></div>
<p id="share-status" role="status" class="text-sm text-[#ffb871]"></p></div></article>
<?php endif; ?>
<form method="get" class="mt-8 flex gap-2"><label class="sr-only" for="token" data-qr-label="inputLabel">Nhập mã QR</label>
<input id="token" name="token" required placeholder="Nhập token QR để tra cứu" class="min-w-0 flex-1 rounded-lg bg-white text-black px-3 py-2">
<button data-qr-label="lookup" class="rounded-lg bg-[#9e3827] px-4 py-2" type="submit">Tra cứu</button></form>
<p data-qr-label="help" class="text-sm text-[#dec0ba] mt-3">Khi quét tem bằng camera điện thoại, liên kết sẽ mở trang này. Quyền xem tư liệu được kiểm tra trước khi hiển thị.</p>
</main>
<script id="qr-language-data" type="application/json"><?= json_encode($content, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<script src="js/qr-narration.js?v=20261218"></script><script src="js/qr-english-narration.js?v=20261218"></script><script src="js/qr-language.js?v=20261218"></script></body></html>
