<?php
/**
 * API: Thống kê tổng quan cho Dashboard Admin
 *
 * GET /api/thong-ke/              - Các số liệu tổng quan
 * GET /api/thong-ke/?type=qr      - Thống kê lượt quét QR 30 ngày gần nhất
 * GET /api/thong-ke/?type=tu-lieu - Phân bố tư liệu theo dân tộc / chủ đề / loại
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/auth.php';

setCorsHeaders();

requireAdmin(); // Chỉ admin / reviewer mới xem thống kê

$method = $_SERVER['REQUEST_METHOD'];
$type   = $_GET['type'] ?? '';
$pdo    = getDB();

if ($method !== 'GET') jsonError('Chỉ hỗ trợ GET.', 405);

// ── Tổng quan ─────────────────────────────────────────────────────────────
if ($type === '') {
    $stats = [];

    $stats['tong_tu_lieu']        = (int)$pdo->query("SELECT COUNT(*) FROM tu_lieu")->fetchColumn();
    $stats['tu_lieu_xuat_ban']    = (int)$pdo->query("SELECT COUNT(*) FROM tu_lieu WHERE trang_thai = 'da_xuat_ban'")->fetchColumn();
    $stats['tu_lieu_cho_duyet']   = (int)$pdo->query("SELECT COUNT(*) FROM tu_lieu WHERE trang_thai = 'cho_duyet'")->fetchColumn();
    $stats['tong_dan_toc']        = (int)$pdo->query("SELECT COUNT(*) FROM dan_toc WHERE trang_thai = 1")->fetchColumn();
    $stats['tong_nguoi_dung']     = (int)$pdo->query("SELECT COUNT(*) FROM nguoi_dung")->fetchColumn();
    $stats['nguoi_dung_active']   = (int)$pdo->query("SELECT COUNT(*) FROM nguoi_dung WHERE trang_thai = 'active'")->fetchColumn();
    $stats['nguoi_dung_pending']  = (int)$pdo->query("SELECT COUNT(*) FROM nguoi_dung WHERE trang_thai = 'pending'")->fetchColumn();
    $stats['tong_qr']             = (int)$pdo->query("SELECT COUNT(*) FROM qr_registry")->fetchColumn();
    $stats['tong_luot_quet_qr']   = (int)$pdo->query("SELECT COALESCE(SUM(luot_quet),0) FROM qr_registry")->fetchColumn();
    $stats['tong_luot_xem']       = (int)$pdo->query("SELECT COALESCE(SUM(luot_xem),0) FROM tu_lieu WHERE trang_thai='da_xuat_ban'")->fetchColumn();
    $stats['tong_luot_tai']       = (int)$pdo->query("SELECT COALESCE(SUM(luot_tai),0) FROM tu_lieu WHERE trang_thai='da_xuat_ban'")->fetchColumn();
    $stats['tong_tep_dinh_kem']   = (int)$pdo->query("SELECT COUNT(*) FROM tep_dinh_kem")->fetchColumn();

    // Top 5 tư liệu xem nhiều nhất
    $top5 = $pdo->query("
        SELECT t.id, t.ten_tu_lieu, t.anh_chinh, t.luot_xem, d.ten_dan_toc, c.ten_chu_de
        FROM tu_lieu t
        JOIN dan_toc d ON d.id = t.dan_toc_id
        JOIN chu_de  c ON c.id = t.chu_de_id
        WHERE t.trang_thai = 'da_xuat_ban'
        ORDER BY t.luot_xem DESC LIMIT 5
    ")->fetchAll();
    $stats['top5_luot_xem'] = $top5;

    // 5 tư liệu thêm gần nhất
    $recent = $pdo->query("
        SELECT t.id, t.ma_tiep_nhan, t.ten_tu_lieu, t.trang_thai, t.created_at,
               d.ten_dan_toc, c.ten_chu_de, u.ho_ten AS nguoi_tao
        FROM tu_lieu t
        JOIN dan_toc d ON d.id = t.dan_toc_id
        JOIN chu_de  c ON c.id = t.chu_de_id
        LEFT JOIN nguoi_dung u ON u.id = t.nguoi_tao_id
        ORDER BY t.created_at DESC LIMIT 5
    ")->fetchAll();
    $stats['recent_tu_lieu'] = $recent;

    jsonOk(['data' => $stats]);
}

// ── Thống kê QR ───────────────────────────────────────────────────────────
if ($type === 'qr') {
    $days = min(90, max(7, (int)($_GET['days'] ?? 30)));

    // Lượt quét theo ngày
    $daily = $pdo->prepare("
        SELECT DATE(thoi_gian_quet) AS ngay, COUNT(*) AS so_luot
        FROM nhat_ky_quet_qr
        WHERE thoi_gian_quet >= DATE_SUB(NOW(), INTERVAL ? DAY)
        GROUP BY ngay ORDER BY ngay ASC
    ");
    $daily->execute([$days]);

    // Phân bố thiết bị
    $devices = $pdo->query("
        SELECT thiet_bi, COUNT(*) AS so_luot
        FROM nhat_ky_quet_qr
        WHERE thoi_gian_quet >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY thiet_bi ORDER BY so_luot DESC
    ")->fetchAll();

    // QR quét nhiều nhất
    $topQr = $pdo->query("
        SELECT q.ma_accession, q.luot_quet, t.ten_tu_lieu, d.ten_dan_toc
        FROM qr_registry q
        JOIN tu_lieu t ON t.id = q.tu_lieu_id
        JOIN dan_toc d ON d.id = t.dan_toc_id
        ORDER BY q.luot_quet DESC LIMIT 5
    ")->fetchAll();

    jsonOk(['data' => [
        'luot_quet_theo_ngay' => $daily->fetchAll(),
        'phan_bo_thiet_bi'    => $devices,
        'top5_qr'             => $topQr,
        'khoang_thoi_gian'    => "$days ngày gần nhất",
    ]]);
}

// ── Phân bố tư liệu ───────────────────────────────────────────────────────
if ($type === 'tu-lieu') {
    $byDanToc = $pdo->query("
        SELECT d.ten_dan_toc, d.ma_dan_toc, COUNT(t.id) AS so_luong
        FROM dan_toc d
        LEFT JOIN tu_lieu t ON t.dan_toc_id = d.id AND t.trang_thai = 'da_xuat_ban'
        WHERE d.trang_thai = 1
        GROUP BY d.id ORDER BY so_luong DESC
    ")->fetchAll();

    $byChuDe = $pdo->query("
        SELECT c.ten_chu_de, c.icon, c.loai_hinh, COUNT(t.id) AS so_luong
        FROM chu_de c
        LEFT JOIN tu_lieu t ON t.chu_de_id = c.id AND t.trang_thai = 'da_xuat_ban'
        WHERE c.trang_thai = 1
        GROUP BY c.id ORDER BY so_luong DESC
    ")->fetchAll();

    $byLoai = $pdo->query("
        SELECT loai_dinh_dang, COUNT(*) AS so_luong
        FROM tu_lieu WHERE trang_thai = 'da_xuat_ban'
        GROUP BY loai_dinh_dang ORDER BY so_luong DESC
    ")->fetchAll();

    $byCapDo = $pdo->query("
        SELECT cap_do_truy_cap, COUNT(*) AS so_luong
        FROM tu_lieu WHERE trang_thai = 'da_xuat_ban'
        GROUP BY cap_do_truy_cap
    ")->fetchAll();

    jsonOk(['data' => [
        'theo_dan_toc'  => $byDanToc,
        'theo_chu_de'   => $byChuDe,
        'theo_loai'     => $byLoai,
        'theo_cap_do'   => $byCapDo,
    ]]);
}

jsonError("Tham số 'type' không hợp lệ. Chấp nhận: '', 'qr', 'tu-lieu'.", 400);
