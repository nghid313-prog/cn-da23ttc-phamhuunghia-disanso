<?php
require_once __DIR__ . '/api/helpers/page_auth.php';
require_once __DIR__ . '/api/helpers/google_auth.php';
require_once __DIR__ . '/api/helpers/avatar.php';
$pageUser = requirePageRole(['admin','reviewer','scholar','reader']);
$googleCsrf = googleCsrfToken();
$avatarCsrf = avatarCsrfToken((int)$pageUser['id']);
$safe = static fn($value) => htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
$initial = mb_strtoupper(mb_substr(trim((string)$pageUser['ho_ten']), 0, 1, 'UTF-8'), 'UTF-8');
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Hồ sơ cá nhân | Di Sản Số</title>
  <link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
  <link rel="stylesheet" href="css/profile.css?v=20261010-avatar">
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="profile-page">
<header class="profile-topbar">
  <nav class="profile-topbar-inner" aria-label="Điều hướng hồ sơ">
    <a class="profile-brand" href="index.php"><img src="assets/logo-mark.svg" width="36" height="36" alt=""><span>DI SẢN SỐ<small>Hồ sơ tài khoản</small></span></a>
    <div class="profile-toplinks"><a href="kho-tu-lieu.php">Kho tư liệu</a><?php if ($pageUser['vai_tro'] === 'admin'): ?><a class="profile-admin-link" href="admin/index.php">Quản trị</a><?php endif; ?><button id="profile-logout" type="button">Đăng xuất</button></div>
  </nav>
</header>
<main class="profile-shell">
  <section class="profile-hero" aria-labelledby="profile-heading">
    <div class="profile-avatar" aria-hidden="true"><span id="profile-initials"><?= $safe($initial ?: 'D') ?></span><img id="profile-avatar-image" alt="" hidden></div>
    <div class="profile-identity">
      <p class="profile-eyebrow">TÀI KHOẢN DI SẢN SỐ</p>
      <h1 id="profile-heading"><span id="profile-name"><?= $safe($pageUser['ho_ten']) ?></span></h1>
      <p class="profile-hero-email" id="profile-email"><?= $safe($pageUser['email']) ?></p>
      <div class="profile-badges"><span class="profile-badge profile-badge-role" id="profile-role"><?= $safe($pageUser['vai_tro']) ?></span><span class="profile-badge profile-badge-active" id="profile-state">Đang hoạt động</span></div>
    </div>
    <a class="profile-edit-link" href="#profile-form">Chỉnh sửa thông tin <span aria-hidden="true">↗</span></a>
  </section>

  <div class="profile-layout">
    <div class="profile-primary-column">
      <section class="profile-card profile-avatar-card" aria-labelledby="avatar-heading" data-csrf="<?= $safe($avatarCsrf) ?>">
        <div class="profile-card-heading"><div><p class="profile-section-kicker">ẢNH TÀI KHOẢN</p><h2 id="avatar-heading">Ảnh đại diện</h2><p>Chọn ảnh JPEG, PNG hoặc WebP, tối đa 5 MB. Ảnh mới chỉ hiển thị sau khi quản trị viên duyệt.</p></div></div>
        <div class="profile-avatar-controls">
          <img id="profile-avatar-preview" alt="Xem trước ảnh đã chọn" hidden>
          <div class="profile-avatar-inputs"><label for="profile-avatar-file">Chọn ảnh từ máy hoặc điện thoại</label><input id="profile-avatar-file" type="file" accept="image/jpeg,image/png,image/webp">
            <div class="profile-avatar-actions"><button id="profile-avatar-upload" type="button" disabled>Tải ảnh lên</button><button id="profile-avatar-remove" type="button">Gỡ ảnh</button></div>
            <p id="profile-avatar-status" role="status" aria-live="polite">Đang tải trạng thái ảnh...</p>
          </div>
        </div>
      </section>
      <section class="profile-card" aria-labelledby="info-heading">
        <div class="profile-card-heading"><div><p class="profile-section-kicker">HỒ SƠ</p><h2 id="info-heading">Thông tin cá nhân</h2><p>Những thay đổi dưới đây được lưu vào tài khoản của bạn.</p></div></div>
        <form id="profile-form" class="profile-form">
          <div class="profile-field-grid">
            <label><span>Họ tên <span class="profile-required">*</span></span><input name="ho_ten" required maxlength="150" autocomplete="name"></label>
            <label>Học hàm / học vị<input name="hoc_ham_hoc_vi" maxlength="50"></label>
            <label>Đơn vị công tác<input name="don_vi_cong_tac" maxlength="255"></label>
            <label>Khoa / ban chuyên môn<input name="khoa_ban_chuyen_mon" maxlength="150"></label>
            <label>ORCID<input name="ma_orcid" maxlength="50" inputmode="text" placeholder="Nếu có"></label>
            <label>Lĩnh vực chuyên môn<input name="linh_vuc_chuyen_mon"></label>
          </div>
          <label class="profile-fpic"><input name="cam_ket_fpic" type="checkbox"><span><strong>Cam kết FPIC</strong><small>Ghi nhận cam kết về quyền đồng thuận đối với tư liệu văn hóa.</small></span></label>
          <details class="profile-password"><summary>Đổi mật khẩu <span>Không bắt buộc</span></summary><div class="profile-password-fields">
            <label>Mật khẩu hiện tại<input name="mat_khau_cu" type="password" autocomplete="current-password"></label>
            <label>Mật khẩu mới<input name="mat_khau_moi" type="password" minlength="8" autocomplete="new-password"></label>
          </div></details>
          <div class="profile-save-row"><button id="profile-save" type="submit">Lưu hồ sơ</button><p id="profile-status" role="status" aria-live="polite"></p></div>
        </form>
      </section>

      <section class="profile-card profile-google" aria-labelledby="google-heading">
        <div class="profile-card-heading"><div><p class="profile-section-kicker">BẢO MẬT</p><h2 id="google-heading">Liên kết Google</h2><p>Để liên kết, hãy chọn tài khoản Google có cùng email với hồ sơ này.</p></div></div>
        <div id="google-auth" data-mode="link" data-client-id="<?= $safe(GOOGLE_CLIENT_ID) ?>" data-csrf="<?= $safe($googleCsrf) ?>"></div>
        <p id="google-auth-status" role="status" aria-live="polite">Đang tải Google...</p>
      </section>
    </div>

    <aside class="profile-side-column" aria-label="Tóm tắt tài khoản và tư liệu đã lưu">
      <section class="profile-card profile-account-card"><p class="profile-section-kicker">TÀI KHOẢN</p><h2>Thông tin truy cập</h2>
        <dl><div><dt>Email đăng nhập</dt><dd id="profile-email-summary"><?= $safe($pageUser['email']) ?></dd></div><div><dt>Vai trò</dt><dd id="profile-role-summary"><?= $safe($pageUser['vai_tro']) ?></dd></div><div><dt>Trạng thái</dt><dd id="profile-state-summary">Đang hoạt động</dd></div><div><dt>Phạm vi truy cập</dt><dd id="profile-access">Đang tải...</dd></div></dl>
      </section>
      <section class="profile-card profile-bookmarks-card"><div class="profile-card-heading"><div><p class="profile-section-kicker">BỘ SƯU TẬP</p><h2>Tư liệu đã lưu</h2></div></div><ul id="profile-bookmarks"><li>Đang tải...</li></ul></section>
    </aside>
  </div>
</main>
<script src="js/api.js?v=20261010-avatar"></script>
<script src="js/google-auth.js?v=20260928-origin"></script>
<script src="https://accounts.google.com/gsi/client" async defer onload="window.HeritageGoogleAuth?.init()"></script>
<script src="js/profile.js?v=20261010-avatar"></script>
</body></html>
