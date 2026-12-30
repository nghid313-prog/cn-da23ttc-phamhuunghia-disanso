<?php
require_once __DIR__ . '/../config/database.php';

function qrRelativeUrl(string $token): string {
    return 'tra-cuu-qr.php?token=' . rawurlencode($token);
}

function qrPublicUrl(string $token): string {
    return rtrim(SITE_BASE_URL, '/') . '/' . qrRelativeUrl($token);
}

function qrLogScan(PDO $pdo, int $qrId): void {
    $ua = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255);
    $device = preg_match('/Mobile|Android|iPhone/i', $ua) ? 'Mobile' : 'Desktop';
    $pdo->prepare('INSERT INTO nhat_ky_quet_qr (qr_id, dia_chi_ip, user_agent, thiet_bi, ngon_ngu_trinh_duyet) VALUES (?, ?, ?, ?, ?)')
        ->execute([$qrId, $_SERVER['REMOTE_ADDR'] ?? null, $ua, $device,
            substr($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? 'vi', 0, 20)]);
    $pdo->prepare('UPDATE qr_registry SET luot_quet = luot_quet + 1, ngay_quet_cuoi = NOW() WHERE id = ?')
        ->execute([$qrId]);
}
