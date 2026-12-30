<?php
require_once __DIR__ . '/api/config/database.php';
require_once __DIR__ . '/api/helpers/contributions.php';
header('Cache-Control: no-store');
$pageUser = contributionCurrentCookieUser();
$safe = static fn($value) => htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
$defaultName = $pageUser ? mb_substr(trim((string)($pageUser['ho_ten'] ?? '')), 0, 100, 'UTF-8') : '';
$defaultGmail = $pageUser ? (contributionNormalizeGmail((string)($pageUser['email'] ?? '')) ?? '') : '';
?>
<!DOCTYPE html><html lang="vi"><head><title>Gửi đóng góp | Di Sản Số</title><link rel="icon" type="image/svg+xml" href="assets/favicon.svg"><link rel="stylesheet" href="css/site-fixes.css?v=20261125-ui"><meta charset="utf-8"><meta content="width=device-width, initial-scale=1.0" name="viewport"><meta content="web_standard" name="shell-type"><link href="https://fonts.googleapis.com" rel="preconnect"><link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect"><link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:ital,wght@0,300;0,400;0,500;0,600;0,700;1,400&amp;family=Newsreader:ital,opsz,wght@0,6..72,400;0,6..72,500;0,6..72,600;1,6..72,400&amp;display=swap" rel="stylesheet">

<style>@layer base{html,body{margin:0;padding:0;}body{overscroll-behavior:none;}main>:first-child{margin-top:0!important;}main>:last-child{margin-bottom:0!important;}}::-webkit-scrollbar{display:none;}</style><script src="https://cdn.tailwindcss.com"></script><script id="tailwind-config">tailwind.config={"darkMode":"class","theme":{"extend":{"colors":{"surface":"#fcf9f8","surface-container-lowest":"#ffffff","secondary-fixed":"#ffdcbe","primary":"#7e2112","on-background":"#1b1b1c","on-tertiary-fixed-variant":"#2f4c43","on-secondary-container":"#774402","on-tertiary-container":"#b8d9cc","secondary-container":"#fdb56d","secondary":"#885211","primary-fixed":"#ffdad4","tertiary":"#2b483f","surface-container-low":"#f6f3f2","on-tertiary-fixed":"#012018","inverse-surface":"#303030","tertiary-fixed-dim":"#adcec1","outline":"#8a716d","inverse-on-surface":"#f3f0ef","inverse-primary":"#ffb4a6","on-surface":"#1b1b1c","on-primary":"#ffffff","surface-container-highest":"#e5e2e1","error-container":"#ffdad6","surface-tint":"#a43c2b","background":"#fcf9f8","on-primary-container":"#ffc4b9","surface-container":"#f0eded","error":"#ba1a1a","on-secondary":"#ffffff","on-secondary-fixed-variant":"#6a3c00","outline-variant":"#dec0ba","on-secondary-fixed":"#2d1600","on-surface-variant":"#57423e","surface-container-high":"#eae7e7","primary-container":"#9e3827","tertiary-fixed":"#c8eadd","on-tertiary":"#ffffff","surface-variant":"#e5e2e1","primary-fixed-dim":"#ffb4a6","surface-dim":"#dcd9d9","on-primary-fixed":"#3f0300","on-error":"#ffffff","surface-bright":"#fcf9f8","secondary-fixed-dim":"#ffb871","tertiary-container":"#426056","on-primary-fixed-variant":"#832516","on-error-container":"#93000a"},"borderRadius":{"DEFAULT":"0.25rem","lg":"0.5rem","xl":"0.75rem","full":"9999px"},"spacing":{"gutter-mobile":"1rem","margin":"2.5rem","space-sm":"0.5rem","space-3xl":"6rem","margin-mobile":"1.25rem","space-2xl":"4rem","gutter":"1.5rem","space-xs":"0.25rem","space-xl":"2.5rem","space-md":"1rem","space-lg":"1.5rem"},"fontFamily":{"body-md":["Be Vietnam Pro"],"title-md":["Be Vietnam Pro"],"body-sm":["Be Vietnam Pro"],"headline-sm":["Be Vietnam Pro"],"metadata-mono":["Be Vietnam Pro"],"headline-lg":["Newsreader"],"headline-lg-mobile":["Newsreader"],"label-caps":["Be Vietnam Pro"],"headline-md":["Newsreader"],"display-hero":["Newsreader"],"quote-editorial":["Newsreader"],"display-hero-mobile":["Newsreader"],"body-lg":["Be Vietnam Pro"]},"fontSize":{"body-md":["15px",{"lineHeight":"24px","fontWeight":"400"}],"title-md":["17px",{"lineHeight":"24px","fontWeight":"600"}],"body-sm":["13px",{"lineHeight":"20px","fontWeight":"400"}],"headline-sm":["20px",{"lineHeight":"28px","letterSpacing":"-0.005em","fontWeight":"600"}],"metadata-mono":["12px",{"lineHeight":"18px","fontWeight":"500"}],"headline-lg":["38px",{"lineHeight":"48px","letterSpacing":"-0.015em","fontWeight":"500"}],"headline-lg-mobile":["28px",{"lineHeight":"36px","letterSpacing":"-0.01em","fontWeight":"500"}],"label-caps":["11px",{"lineHeight":"16px","letterSpacing":"0.08em","fontWeight":"600"}],"headline-md":["26px",{"lineHeight":"34px","letterSpacing":"-0.01em","fontWeight":"500"}],"display-hero":["56px",{"lineHeight":"68px","letterSpacing":"-0.02em","fontWeight":"400"}],"quote-editorial":["22px",{"lineHeight":"34px","fontWeight":"400"}],"display-hero-mobile":["36px",{"lineHeight":"44px","letterSpacing":"-0.01em","fontWeight":"400"}],"body-lg":["17px",{"lineHeight":"28px","fontWeight":"400"}]}}}};</script><link rel="stylesheet" href="css/contributions.css?v=20261229-feedback"></head><body class="reader-site bg-surface font-body-md text-body-md text-on-surface antialiased selection:bg-primary-fixed selection:text-on-primary-fixed"><header class="site-header fixed top-0 w-full z-50">
<div class="max-w-[1200px] mx-auto flex items-center justify-between">
  <div><a class="flex items-center gap-space-sm" data-path="trang-chu" href="index.php" aria-label="Di Sản Số — Trang chủ">
    <img src="assets/logo-mark.svg" alt="" class="h-9 w-auto"><div class="flex flex-col">
    <span class="font-headline-sm text-headline-sm text-primary font-semibold">DI SẢN SỐ</span>
    <span class="text-label-caps text-on-surface-variant uppercase hidden sm:inline-block">Tư liệu văn hóa dân tộc</span></div></a></div>
  <nav class="hidden xl:flex items-center gap-space-xs" data-active-classes="bg-primary text-on-primary" aria-label="Điều hướng chính">
    <a data-path="trang-chu" href="index.php">Trang chủ</a><a data-path="kho-tu-lieu" href="kho-tu-lieu.php">Kho tư liệu</a>
    <a data-path="dan-toc" href="dan-toc.php">Dân tộc</a><a data-path="chu-de" href="chu-de.php">Chủ đề</a><a data-path="gioi-thieu" href="gioi-thieu.php">Giới thiệu</a>
  </nav>
  <div class="flex items-center gap-space-sm">
    <a class="w-10 h-10 rounded-lg flex items-center justify-center text-primary hover:bg-surface-container" href="tim-kiem.php" aria-label="Tìm kiếm tư liệu"><span class="material-symbols-outlined" aria-hidden="true">search</span></a>
    <a class="hidden sm:inline-flex items-center px-space-md py-space-xs rounded-lg bg-primary text-on-primary" data-path="dang-nhap" href="dang-nhap.php">Đăng nhập</a>
    
  </div>
</div></header><main class="reading-container py-space-xl min-h-screen">
<div class="section-heading"><div><p class="eyebrow">Cùng lưu giữ tư liệu văn hóa</p><h1 class="font-headline-lg text-headline-lg">Gửi đóng góp</h1><p>Gửi góp ý hoặc giới thiệu tư liệu cho dự án. Chỉ tài khoản đã đăng ký, kích hoạt và đăng nhập hợp lệ mới được gửi đóng góp.</p></div></div>
<section class="contribution-panel" aria-label="Biểu mẫu đóng góp">
<?php if (!$pageUser): ?>
<div id="contribution-auth-gate" class="contribution-auth-gate">
  <h2>Vui lòng đăng nhập để gửi đóng góp</h2>
  <p>Chức năng gửi đóng góp chỉ dành cho thành viên đã đăng ký, được kích hoạt tài khoản và đang đăng nhập hợp lệ. Bạn cần nhập địa chỉ Gmail (<code>@gmail.com</code>) để nhận thông báo kết quả xử lý từ quản trị viên.</p>
  <div class="contribution-auth-actions">
    <a href="dang-nhap.php" class="primary-button contribution-auth-link">Đăng nhập</a>
    <a href="dang-ky.php" class="text-link">Đăng ký tài khoản mới</a>
  </div>
</div>
<?php else: ?>
<div id="contribution-auth-gate" class="contribution-auth-gate" hidden>
  <h2>Phiên đăng nhập không còn hợp lệ</h2>
  <p>Vui lòng đăng nhập lại bằng tài khoản đang hoạt động để tiếp tục gửi đóng góp.</p>
  <div class="contribution-auth-actions">
    <a href="dang-nhap.php" class="primary-button contribution-auth-link">Đăng nhập</a>
  </div>
</div>
<p id="contribution-account-bar" class="contribution-account-bar">Đang gửi bằng tài khoản: <strong><?= $safe($pageUser['ho_ten'] ?: $pageUser['email']) ?></strong> (<?= $safe($pageUser['email']) ?>)</p>
<form id="contribution-form" enctype="multipart/form-data" method="post" action="api/dong-gop/">
 <div class="contribution-optional">
   <label>Họ tên (không bắt buộc)<input name="ho_ten" maxlength="100" autocomplete="name" value="<?= $safe($defaultName) ?>"></label>
   <label>Địa chỉ Gmail nhận kết quả *<input id="contribution-email" name="email" type="email" required maxlength="254" autocomplete="email" placeholder="tenban@gmail.com" value="<?= $safe($defaultGmail) ?>"><span class="contribution-field-hint">Bắt buộc nhập Gmail có tên miền @gmail.com (cho phép dấu +) để nhận thông báo kết quả duyệt hoặc xóa.</span></label>
 </div>
 <label>Tiêu đề đóng góp *<input name="tieu_de" required maxlength="200"></label>
 <label>Nội dung góp ý/giới thiệu tư liệu *<textarea name="noi_dung" required rows="8" maxlength="10000"></textarea></label>
 <label>Liên kết nguồn tham khảo (không bắt buộc)<input name="nguon_url" type="url" maxlength="2048" placeholder="https://..."></label>
 <fieldset class="contribution-image-picker" aria-describedby="contribution-image-limits contribution-image-rights">
  <legend>Hình ảnh đính kèm (không bắt buộc)</legend>
  <p id="contribution-image-limits">Tối đa 5 ảnh JPEG/PNG/WebP, tối đa 2 MB mỗi ảnh. Mỗi chiều không quá 6000 px và tối đa 12 triệu điểm ảnh.</p>
  <label class="contribution-image-select">Chọn ảnh từ máy<input id="contribution-images" type="file" multiple accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"></label>
  <p id="contribution-image-count" role="status" aria-live="polite">Chưa chọn ảnh.</p>
  <ul id="contribution-image-preview" class="contribution-image-preview"></ul>
  <label>Nguồn ảnh / người chụp (nếu biết)<input name="nguon_anh" maxlength="1000"></label>
  <p id="contribution-image-rights">Chỉ gửi ảnh bạn có quyền chia sẻ. Ảnh sẽ được quản trị xem xét trước khi sử dụng.</p>
 </fieldset>
 <label class="contribution-honeypot" aria-hidden="true">Để trống ô này<input name="website" tabindex="-1" autocomplete="off"></label>
 <button type="submit" class="primary-button" disabled>Gửi đóng góp</button>
</form>
<p class="contribution-note">Bạn có thể gửi nội dung, liên kết và tối đa 5 ảnh đính kèm. Đóng góp sẽ được quản trị xem xét trước khi sử dụng và gửi kết quả qua địa chỉ Gmail bạn đã nhập.</p>
<p id="contribution-status" class="contribution-status" role="status" aria-live="polite" tabindex="-1"></p>
<a id="contribution-again" href="dong-gop.php" class="text-link" hidden>Gửi đóng góp khác</a>
<noscript><p>Vui lòng bật JavaScript để gửi biểu mẫu an toàn, hoặc liên hệ email ở footer.</p></noscript>
<?php endif; ?>
</section></main>
<?php require __DIR__ . '/includes/public-footer.php'; ?>
<script src="js/api.js?v=20261201"></script><script src="js/contributions.js?v=20261229-feedback"></script><script src="js/public-shell.js?v=20261125-carousel"></script></body></html>
