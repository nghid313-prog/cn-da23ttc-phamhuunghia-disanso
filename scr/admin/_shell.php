<?php
function adminPageStart(string $title, string $description, string $active, array $user): void {
    $nav = [
        'dashboard' => ['Tổng quan', 'index.php', '◫'],
        'archives' => ['Tư liệu', 'them-tu-lieu.php', '▤'],
        'ethnic' => ['Dân tộc', 'quan-ly-dan-toc.php', '◈'],
        'topics' => ['Chủ đề', 'quan-ly-chu-de.php', '▧'],
        'users' => ['Người dùng', 'quan-ly-nguoi-dung.php', '♙'],
        'contributions' => ['Đóng góp', 'quan-ly-dong-gop.php', '✉'],
        'qr' => ['Mã QR', 'quan-ly-qr.php', '▦'],
    ];
    $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    $safeDescription = htmlspecialchars($description, ENT_QUOTES, 'UTF-8');
    $safeName = htmlspecialchars((string)($user['ho_ten'] ?? 'Quản trị viên'), ENT_QUOTES, 'UTF-8');
    ?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <script src="../js/admin-time.js?v=20261201"></script>
  <title><?= $safeTitle ?> | Di Sản Số</title>
  <link rel="icon" type="image/svg+xml" href="../assets/favicon.svg">
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="../css/admin.css?v=20261129-gallery">
</head>
<body class="admin-page">
<div class="admin-app">
  <aside class="admin-sidebar" aria-label="Điều hướng quản trị">
    <a class="admin-brand" href="index.php"><img src="../assets/logo-mark.svg" width="42" height="42" alt=""><span><strong>DI SẢN SỐ</strong><small>Không gian quản trị</small></span></a>
    <p class="admin-nav-caption">ĐIỀU HƯỚNG</p>
    <nav class="admin-nav" aria-label="Các trang quản trị">
      <?php foreach ($nav as $key => [$label, $href, $icon]): ?>
      <a href="<?= $href ?>" class="<?= $key === $active ? 'is-active' : '' ?>" <?= $key === $active ? 'aria-current="page"' : '' ?>><span class="admin-nav-icon" aria-hidden="true"><?= $icon ?></span><?= $label ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="admin-sidebar-bottom">
      <span class="admin-account-label">Đang đăng nhập</span><strong><?= $safeName ?></strong>
      <a href="../ho-so.php">Xem hồ sơ</a><a href="../index.php">Trang công khai</a>
      <button type="button" onclick="HeritageAPI.handleLogout()">Đăng xuất</button>
    </div>
  </aside>
  <header class="admin-mobile-bar">
    <a class="admin-mobile-brand" href="index.php"><img src="../assets/logo-mark.svg" width="34" height="34" alt=""><span>DI SẢN SỐ <small>Quản trị</small></span></a>
    <details class="admin-mobile-menu"><summary aria-label="Mở menu quản trị">☰ <span>Menu</span></summary>
      <nav aria-label="Điều hướng quản trị trên điện thoại">
        <?php foreach ($nav as $key => [$label, $href, $icon]): ?>
        <a href="<?= $href ?>" class="<?= $key === $active ? 'is-active' : '' ?>" <?= $key === $active ? 'aria-current="page"' : '' ?>><?= $label ?></a>
        <?php endforeach; ?>
        <a href="../ho-so.php">Hồ sơ</a><a href="../index.php">Trang công khai</a>
        <button type="button" onclick="HeritageAPI.handleLogout()">Đăng xuất</button>
      </nav>
    </details>
  </header>
  <main class="admin-main" id="main-content"><div class="admin-content">
    <div class="admin-hero"><div><p class="admin-eyebrow">DI SẢN SỐ / QUẢN TRỊ</p><h1><?= $safeTitle ?></h1><p class="admin-lead"><?= $safeDescription ?></p></div><span class="admin-hero-mark" aria-hidden="true">✦</span></div>
    <?php
}

function adminPageEnd(): void {
    echo '</div></main></div>';
}
