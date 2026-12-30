<?php
require_once __DIR__ . '/api/helpers/google_auth.php';
$googleCsrf = googleCsrfToken();
?>
<!DOCTYPE html><html lang="vi"><head><title>Đăng nhập | Di Sản Số</title><link rel="icon" type="image/svg+xml" href="assets/favicon.svg"><link rel="stylesheet" href="css/site-fixes.css?v=20261125-ui"><meta charset="utf-8"><meta content="width=device-width, initial-scale=1.0" name="viewport"><meta content="web_standard" name="shell-type"><link href="https://fonts.googleapis.com" rel="preconnect"><link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect"><link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:ital,wght@0,300;0,400;0,500;0,600;0,700;1,400&amp;family=Newsreader:ital,opsz,wght@0,6..72,400;0,6..72,500;0,6..72,600;1,6..72,400&amp;display=swap" rel="stylesheet">
<style>@layer base{html,body{margin:0;padding:0;}body{overscroll-behavior:none;}main>:first-child{margin-top:0!important;}main>:last-child{margin-bottom:0!important;}}::-webkit-scrollbar{display:none;}</style><script src="https://cdn.tailwindcss.com"></script><script id="tailwind-config">tailwind.config={"darkMode":"class","theme":{"extend":{"colors":{"surface":"#fcf9f8","surface-container-lowest":"#ffffff","secondary-fixed":"#ffdcbe","primary":"#7e2112","on-background":"#1b1b1c","on-tertiary-fixed-variant":"#2f4c43","on-secondary-container":"#774402","on-tertiary-container":"#b8d9cc","secondary-container":"#fdb56d","secondary":"#885211","primary-fixed":"#ffdad4","tertiary":"#2b483f","surface-container-low":"#f6f3f2","on-tertiary-fixed":"#012018","inverse-surface":"#303030","tertiary-fixed-dim":"#adcec1","outline":"#8a716d","inverse-on-surface":"#f3f0ef","inverse-primary":"#ffb4a6","on-surface":"#1b1b1c","on-primary":"#ffffff","surface-container-highest":"#e5e2e1","error-container":"#ffdad6","surface-tint":"#a43c2b","background":"#fcf9f8","on-primary-container":"#ffc4b9","surface-container":"#f0eded","error":"#ba1a1a","on-secondary":"#ffffff","on-secondary-fixed-variant":"#6a3c00","outline-variant":"#dec0ba","on-secondary-fixed":"#2d1600","on-surface-variant":"#57423e","surface-container-high":"#eae7e7","primary-container":"#9e3827","tertiary-fixed":"#c8eadd","on-tertiary":"#ffffff","surface-variant":"#e5e2e1","primary-fixed-dim":"#ffb4a6","surface-dim":"#dcd9d9","on-primary-fixed":"#3f0300","on-error":"#ffffff","surface-bright":"#fcf9f8","secondary-fixed-dim":"#ffb871","tertiary-container":"#426056","on-primary-fixed-variant":"#832516","on-error-container":"#93000a"},"borderRadius":{"DEFAULT":"0.25rem","lg":"0.5rem","xl":"0.75rem","full":"9999px"},"spacing":{"gutter-mobile":"1rem","margin":"2.5rem","space-sm":"0.5rem","space-3xl":"6rem","margin-mobile":"1.25rem","space-2xl":"4rem","gutter":"1.5rem","space-xs":"0.25rem","space-xl":"2.5rem","space-md":"1rem","space-lg":"1.5rem"},"fontFamily":{"body-md":["Be Vietnam Pro"],"title-md":["Be Vietnam Pro"],"body-sm":["Be Vietnam Pro"],"headline-sm":["Be Vietnam Pro"],"metadata-mono":["Be Vietnam Pro"],"headline-lg":["Newsreader"],"headline-lg-mobile":["Newsreader"],"label-caps":["Be Vietnam Pro"],"headline-md":["Newsreader"],"display-hero":["Newsreader"],"quote-editorial":["Newsreader"],"display-hero-mobile":["Newsreader"],"body-lg":["Be Vietnam Pro"]},"fontSize":{"body-md":["15px",{"lineHeight":"24px","fontWeight":"400"}],"title-md":["17px",{"lineHeight":"24px","fontWeight":"600"}],"body-sm":["13px",{"lineHeight":"20px","fontWeight":"400"}],"headline-sm":["20px",{"lineHeight":"28px","letterSpacing":"-0.005em","fontWeight":"600"}],"metadata-mono":["12px",{"lineHeight":"18px","fontWeight":"500"}],"headline-lg":["38px",{"lineHeight":"48px","letterSpacing":"-0.015em","fontWeight":"500"}],"headline-lg-mobile":["28px",{"lineHeight":"36px","letterSpacing":"-0.01em","fontWeight":"500"}],"label-caps":["11px",{"lineHeight":"16px","letterSpacing":"0.08em","fontWeight":"600"}],"headline-md":["26px",{"lineHeight":"34px","letterSpacing":"-0.01em","fontWeight":"500"}],"display-hero":["56px",{"lineHeight":"68px","letterSpacing":"-0.02em","fontWeight":"400"}],"quote-editorial":["22px",{"lineHeight":"34px","fontWeight":"400"}],"display-hero-mobile":["36px",{"lineHeight":"44px","letterSpacing":"-0.01em","fontWeight":"400"}],"body-lg":["17px",{"lineHeight":"28px","fontWeight":"400"}]}}}};</script></head><body class="reader-site bg-surface font-body-md text-body-md text-on-surface antialiased selection:bg-primary-fixed selection:text-on-primary-fixed"><header class="site-header fixed top-0 w-full z-50">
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
</div></header><main class="w-full pt-16 bg-surface min-h-[calc(100vh-4rem)]"><div class="flex flex-col w-full">
<div class="w-full max-w-[1200px] mx-auto px-margin-mobile md:px-margin py-space-xl md:py-space-2xl">
<!-- Breadcrumb & Metadata Stamp Header -->
<div class="flex flex-wrap items-center justify-between gap-space-sm mb-space-xl border-b border-outline-variant/30 pb-space-sm">
<div class="flex items-center gap-space-xs text-on-surface-variant font-metadata-mono text-metadata-mono uppercase tracking-wider">
<span class="material-symbols-outlined text-[16px] text-primary">account_balance</span>
<span class="">Tài khoản Di Sản Số</span>
<span class="text-outline-variant">/</span>
<span class="text-primary font-semibold">Đăng nhập tài khoản</span>
</div>
<div class="flex items-center gap-space-sm">
<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-surface-container-high text-on-surface-variant font-metadata-mono text-metadata-mono">
<span class="w-1.5 h-1.5 rounded-full bg-tertiary"></span>
          Truy cập theo quyền tài khoản
        </span>
</div>
</div>
<!-- Main Two-Column Academic Split Grid -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-space-xl lg:gap-space-2xl items-start">
<div class="lg:col-span-7 order-2 lg:order-1 flex flex-col justify-center gap-space-lg"><p class="eyebrow">Tài khoản Di Sản Số</p><h1 class="font-headline-lg text-headline-lg">Tiếp tục hành trình khám phá văn hóa.</h1><p class="hero-intro">Đăng nhập để sử dụng các chức năng được cấp cho tài khoản của bạn. Tư liệu công khai vẫn có thể đọc trực tiếp trong kho.</p><a class="text-link" href="kho-tu-lieu.php">Khám phá tư liệu công khai</a><p class="text-body-sm text-on-surface-variant">Một số tư liệu có mức truy cập riêng. Hệ thống kiểm tra quyền tài khoản trước khi cho xem.</p></div>
<!-- RIGHT COLUMN: Authentication Card (5 Columns) -->
<div class="lg:col-span-5 flex flex-col order-1 lg:order-2">
<div class="bg-surface-container-lowest rounded-xl shadow-md p-space-lg md:p-space-xl flex flex-col gap-space-lg border border-surface-container-high/80">
<!-- Interactive Tabs -->
<div class="flex items-center bg-surface-container-low p-1 rounded-lg">
<button class="flex-1 py-2 text-center rounded-md font-body-sm text-body-sm font-semibold transition-all duration-200 bg-surface-container-lowest text-primary shadow-sm" id="tab-login" onclick="switchAuthTab('login')" type="button">
              Đăng nhập
            </button>
<button class="flex-1 py-2 text-center rounded-md font-body-sm text-body-sm font-medium text-on-surface-variant hover:text-on-surface transition-all duration-200" id="tab-register" onclick="switchAuthTab('register')" type="button">
              Đăng ký tài khoản
            </button>
</div>
<!-- PANE 1: LOGIN FORM -->
<div class="flex flex-col gap-space-md" id="pane-login">
<div class="flex flex-col gap-space-xs">
<h2 class="font-headline-md text-headline-md text-on-surface">Đăng nhập tài khoản</h2>
<p class="font-body-sm text-body-sm text-on-surface-variant">Sử dụng email và mật khẩu đã đăng ký.</p>
</div>
<form class="flex flex-col gap-space-md" onsubmit="handleLoginSubmit(event)">
<!-- Field: Identifier -->
<div class="flex flex-col gap-1.5">
<label class="font-body-sm text-body-sm font-medium text-on-surface flex items-center justify-between" for="login-id">
<span class="">Email</span>
<span class="font-metadata-mono text-metadata-mono text-on-surface-variant">Email đã đăng ký</span>
</label>
<div class="relative flex items-center">
<span class="material-symbols-outlined text-[18px] text-on-surface-variant absolute left-3">mail</span>
<input class="w-full h-11 pl-10 pr-3 rounded-lg bg-surface border border-outline-variant/60 text-on-surface font-body-md text-body-md placeholder:text-on-surface-variant/50 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all" id="login-id" name="email" autocomplete="username" placeholder="email@example.com" required="" type="email">
</div>
</div>
<!-- Field: Password -->
<div class="flex flex-col gap-1.5">
<div class="flex items-center justify-between">
<label class="font-body-sm text-body-sm font-medium text-on-surface" for="login-pw">Mật khẩu bảo mật</label>
<a class="font-body-sm text-body-sm text-primary hover:underline font-medium" href="quen-mat-khau.php">Quên mật khẩu?</a>
</div>
<div class="relative flex items-center">
<span class="material-symbols-outlined text-[18px] text-on-surface-variant absolute left-3">lock</span>
<input class="w-full h-11 pl-10 pr-10 rounded-lg bg-surface border border-outline-variant/60 text-on-surface font-body-md text-body-md placeholder:text-on-surface-variant/50 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all" id="login-pw" name="mat_khau" autocomplete="current-password" placeholder="••••••••••••" required="" type="password">
<button class="absolute right-3 text-on-surface-variant hover:text-on-surface" onclick="togglePasswordVisibility('login-pw', this)" title="Ẩn / Hiện mật khẩu" type="button">
<span class="material-symbols-outlined text-[18px]">visibility</span>
</button>
</div>
</div>
<!-- Remember Device Checkbox -->
<div class="flex items-center gap-2 mt-1">
<input class="w-4 h-4 rounded border-outline-variant text-primary focus:ring-primary focus:ring-offset-surface cursor-pointer accent-primary" id="remember-session" type="checkbox">
<label class="font-body-sm text-body-sm text-on-surface-variant cursor-pointer select-none" for="remember-session">
                  Ghi nhớ phiên làm việc trên máy trạm này (30 ngày)
                </label>
</div>
<!-- Submit Button -->
<button class="w-full h-11 rounded-lg bg-primary hover:bg-primary-container active:bg-on-primary-fixed-variant text-on-primary font-body-md text-body-md font-semibold transition-colors flex items-center justify-center gap-space-xs shadow-sm mt-space-xs" type="submit">
<span class="">Đăng nhập hệ thống</span>
<span class="material-symbols-outlined text-[18px]">arrow_forward</span>
</button>
</form>
<div class="border-t border-outline-variant/40 pt-space-md text-center">
  <p class="font-body-sm text-body-sm text-on-surface-variant mb-space-sm">Hoặc đăng nhập bằng Google</p>
  <div id="google-auth" data-mode="login" data-client-id="<?= htmlspecialchars(GOOGLE_CLIENT_ID, ENT_QUOTES, 'UTF-8') ?>" data-csrf="<?= htmlspecialchars($googleCsrf, ENT_QUOTES, 'UTF-8') ?>" class="flex justify-center"></div>
  <p id="google-auth-status" role="status" aria-live="polite" class="font-body-sm text-body-sm text-on-surface-variant mt-space-sm">Đang tải đăng nhập Google...</p>
</div>
<!-- Footnote Switcher -->
<div class="pt-space-sm border-t border-outline-variant/30 text-center">
<p class="font-body-sm text-body-sm text-on-surface-variant">
                Chưa có tài khoản? 
                <button class="text-primary font-semibold hover:underline" onclick="switchAuthTab('register')" type="button">
                  Yêu cầu cấp tài khoản nghiên cứu
                </button>
</p>
</div>
</div>
<!-- PANE 2: REGISTRATION / SCHOLAR APPLICATION (Initially Hidden) -->
<div class="hidden flex-col gap-space-md" id="pane-register">
<div class="flex flex-col gap-space-xs">
<h2 class="font-headline-md text-headline-md text-on-surface">Đăng ký tài khoản</h2>
<p class="font-body-sm text-body-sm text-on-surface-variant">Dành cho Giảng viên, Nhà nghiên cứu, Sinh viên chuyên ngành và Nghệ nhân bản địa.</p>
</div>
<form class="flex flex-col gap-space-sm" onsubmit="handleRegisterSubmit(event)">
<div class="grid grid-cols-1 sm:grid-cols-2 gap-space-sm">
<div class="flex flex-col gap-1">
<label class="font-body-sm text-body-sm font-medium text-on-surface">Họ và tên</label>
<input class="w-full h-10 px-3 rounded-lg bg-surface border border-outline-variant/60 text-on-surface font-body-sm text-body-sm placeholder:text-on-surface-variant/50 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20" placeholder="TS. Nguyễn Văn A" required="" type="text">
</div>
<div class="flex flex-col gap-1">
<label class="font-body-sm text-body-sm font-medium text-on-surface">Cơ quan / Viện / Trường</label>
<input class="w-full h-10 px-3 rounded-lg bg-surface border border-outline-variant/60 text-on-surface font-body-sm text-body-sm placeholder:text-on-surface-variant/50 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20" placeholder="ĐHKHXH&amp;NV Hà Nội" required="" type="text">
</div>
</div>
<div class="flex flex-col gap-1">
<label class="font-body-sm text-body-sm font-medium text-on-surface">Email liên hệ</label>
<input class="w-full h-10 px-3 rounded-lg bg-surface border border-outline-variant/60 text-on-surface font-body-sm text-body-sm placeholder:text-on-surface-variant/50 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20" placeholder="nguyenvana@ussh.edu.vn" required="" type="email">
</div>
<div class="grid grid-cols-1 sm:grid-cols-2 gap-space-sm">
<div class="flex flex-col gap-1">
<label class="font-body-sm text-body-sm font-medium text-on-surface" for="quick-register-password">Mật khẩu</label>
<input class="w-full h-10 px-3 rounded-lg bg-surface border border-outline-variant/60 text-on-surface font-body-sm text-body-sm focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20" id="quick-register-password" type="password" autocomplete="new-password" minlength="8" required>
</div>
<div class="flex flex-col gap-1">
<label class="font-body-sm text-body-sm font-medium text-on-surface" for="quick-register-confirm">Nhập lại mật khẩu</label>
<input class="w-full h-10 px-3 rounded-lg bg-surface border border-outline-variant/60 text-on-surface font-body-sm text-body-sm focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20" id="quick-register-confirm" type="password" autocomplete="new-password" minlength="8" required>
</div>
</div>
<div class="grid grid-cols-1 sm:grid-cols-2 gap-space-sm">
<div class="flex flex-col gap-1">
<label class="font-body-sm text-body-sm font-medium text-on-surface">Chuyên ngành quan tâm</label>
<select class="w-full h-10 px-3 rounded-lg bg-surface border border-outline-variant/60 text-on-surface font-body-sm text-body-sm focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
<option>Dân tộc học / Nhân học văn hóa</option>
<option>Ngữ văn &amp; Truyện dân gian</option>
<option>Âm nhạc truyền thống bản địa</option>
<option>Nghệ thuật Dệt thổ cẩm &amp; Hoa văn</option>
<option>Kiến trúc &amp; Không gian bản làng</option>
<option>Nghệ nhân / Người gìn giữ di sản</option>
</select>
</div>
<div class="flex flex-col gap-1">
<label class="font-body-sm text-body-sm font-medium text-on-surface">Mã ORCID (Nếu có)</label>
<input class="w-full h-10 px-3 rounded-lg bg-surface border border-outline-variant/60 text-on-surface font-body-sm text-body-sm placeholder:text-on-surface-variant/50 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20" placeholder="0000-0002-1825-0097" type="text">
</div>
</div>
<div class="flex flex-col gap-1">
<label class="font-body-sm text-body-sm font-medium text-on-surface">Mục đích nghiên cứu tóm tắt</label>
<textarea class="w-full p-2.5 rounded-lg bg-surface border border-outline-variant/60 text-on-surface font-body-sm text-body-sm placeholder:text-on-surface-variant/50 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 resize-none" placeholder="Ví dụ: Khảo sát trường ca Khan của người Êđê vùng Krông Năng..." rows="2"></textarea>
</div>
<div class="flex items-start gap-2 mt-1">
<input class="mt-1 w-4 h-4 rounded border-outline-variant text-primary focus:ring-primary cursor-pointer accent-primary" id="agree-fpic" required="" type="checkbox">
<label class="font-body-sm text-body-sm text-on-surface-variant leading-snug cursor-pointer select-none" for="agree-fpic">
                  Tôi cam kết tuân thủ Quy ước Liêm chính Khoa học và Bảo vệ Quyền Tri thức Bản địa của Dự án Di Sản Số.
                </label>
</div>
<button class="w-full h-11 rounded-lg bg-primary hover:bg-primary-container active:bg-on-primary-fixed-variant text-on-primary font-body-md text-body-md font-semibold transition-colors flex items-center justify-center gap-space-xs shadow-sm mt-space-xs" type="submit">
<span class="">Đăng ký tài khoản</span>
<span class="material-symbols-outlined text-[18px]">send</span>
</button>
</form>
<div class="pt-space-xs text-center border-t border-outline-variant/30">
<p class="font-body-sm text-body-sm text-on-surface-variant">
                Đã có tài khoản được cấp? 
                <button class="text-primary font-semibold hover:underline" onclick="switchAuthTab('login')" type="button">
                  Đăng nhập tại đây
                </button>
</p>
</div>
</div>
<!-- Institutional Trust Watermark -->
<div class="flex items-center justify-between pt-space-xs text-on-surface-variant font-metadata-mono text-[11px]">
<span class="">Tài khoản mới cần được quản trị viên duyệt</span>
<span class="flex items-center gap-1">
<span class="w-2 h-2 rounded-full bg-tertiary inline-block"></span>
              ID: VN-ETH-AUTH-2025
            </span>
</div>
</div>
</div>
</div>
<!-- Supplementary Archival Notice -->
<div class="mt-space-2xl pt-space-md border-t border-outline-variant/30 flex flex-col md:flex-row items-center justify-between gap-space-md text-on-surface-variant font-body-sm text-body-sm">
<div class="flex items-center gap-space-sm">
<span class="material-symbols-outlined text-primary text-[20px]">verified</span>
<span class="">Kho dữ liệu số hóa thuộc Dự án Nghiên cứu Khoa học Sinh viên — Đại học Quốc gia Hà Nội &amp; Bộ Văn hóa, Thể thao và Du lịch bảo trợ chuyên môn.</span>
</div>
<div class="flex items-center gap-space-md font-metadata-mono text-metadata-mono">
<a class="hover:text-primary transition-colors" href="gioi-thieu.php">Điều khoản Lưu trữ</a>
<span class="">•</span>
<a class="hover:text-primary transition-colors" href="gioi-thieu.php">Quy chuẩn Dữ liệu Mở</a>
<span class="">•</span>
<a class="hover:text-primary transition-colors" href="mailto:contact@example.com?subject=Ho%20tro%20nghien%20cuu">Hỗ trợ tài khoản</a>
</div>
</div>
</div>
</div>
<script src="js/api.js?v=20260927-google"></script><script src="js/archive-cards.js?v=20261125-ui"></script>
<script>
  function switchAuthTab(tab) {
    const loginPane = document.getElementById('pane-login');
    const registerPane = document.getElementById('pane-register');
    const loginBtn = document.getElementById('tab-login');
    const registerBtn = document.getElementById('tab-register');

    if (tab === 'login') {
      loginPane.classList.remove('hidden');
      loginPane.classList.add('flex');
      registerPane.classList.add('hidden');
      registerPane.classList.remove('flex');

      loginBtn.className = 'flex-1 py-2 text-center rounded-md font-body-sm text-body-sm font-semibold transition-all duration-200 bg-surface-container-lowest text-primary shadow-sm';
      registerBtn.className = 'flex-1 py-2 text-center rounded-md font-body-sm text-body-sm font-medium text-on-surface-variant hover:text-on-surface transition-all duration-200';
    } else {
      registerPane.classList.remove('hidden');
      registerPane.classList.add('flex');
      loginPane.classList.add('hidden');
      loginPane.classList.remove('flex');

      registerBtn.className = 'flex-1 py-2 text-center rounded-md font-body-sm text-body-sm font-semibold transition-all duration-200 bg-surface-container-lowest text-primary shadow-sm';
      loginBtn.className = 'flex-1 py-2 text-center rounded-md font-body-sm text-body-sm font-medium text-on-surface-variant hover:text-on-surface transition-all duration-200';
    }
  }

  function togglePasswordVisibility(inputId, btn) {
    const input = document.getElementById(inputId);
    const icon = btn.querySelector('.material-symbols-outlined');
    if (!input || !icon) return;

    if (input.type === 'password') {
      input.type = 'text';
      icon.textContent = 'visibility_off';
    } else {
      input.type = 'password';
      icon.textContent = 'visibility';
    }
  }

  // Đăng nhập thật qua API /auth/login
  async function handleLoginSubmit(event) {
    event.preventDefault();
    const email = document.getElementById('login-id').value.trim();
    const matKhau = document.getElementById('login-pw').value;
    const submitBtn = event.target.querySelector('button[type="submit"]');
    
    if (!email || !matKhau) {
      HeritageAPI.showToast('Vui lòng nhập đầy đủ email và mật khẩu.', 'error');
      return;
    }

    const originalText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<span class="material-symbols-outlined text-[18px] animate-spin">progress_activity</span><span>Đang xác thực...</span>';

    try {
      const res = await HeritageAPI.apiPost('/auth/login', {
        email: email,
        mat_khau: matKhau,
      });

      if (res.ok && res.token && res.user) {
        HeritageAPI.setAuthSession(res.token, res.user, res.token_het_han);
        HeritageAPI.showToast(res.message || 'Đăng nhập thành công!', 'success');
        
        submitBtn.innerHTML = '<span class="material-symbols-outlined text-[18px]">check_circle</span><span>Đăng nhập thành công!</span>';

        setTimeout(() => {
          const user = res.user;
          // Điều hướng thông minh theo vai trò
          if (user.vai_tro === 'admin') {
            window.location.href = 'admin/index.php';
          } else {
            window.location.href = 'ho-so.php';
          }
        }, 800);
      } else {
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
        HeritageAPI.showToast(res.error || res.message || 'Email hoặc mật khẩu không chính xác.', 'error');
      }
    } catch (err) {
      submitBtn.disabled = false;
      submitBtn.innerHTML = originalText;
      HeritageAPI.showToast('Không thể kết nối đến máy chủ: ' + err.message, 'error');
    }
  }

  // Đăng ký thật qua API /auth/register
  async function handleRegisterSubmit(event) {
    event.preventDefault();
    const form = event.target;
    const hoTen = form.querySelector('input[placeholder*="Nguyễn Văn A"]')?.value.trim() || '';
    const donVi = form.querySelector('input[placeholder*="ĐHKHXH&NV"]')?.value.trim() || '';
    const email = form.querySelector('input[type="email"]')?.value.trim() || '';
    const chuyenNganh = form.querySelector('select')?.value || '';
    const orcid = form.querySelector('input[placeholder*="0000-0002"]')?.value.trim() || '';
    const matKhau = document.getElementById('quick-register-password').value;
    const xacNhanMatKhau = document.getElementById('quick-register-confirm').value;
    const camKetFpic = form.querySelector('#agree-fpic')?.checked ? 1 : 0;

    if (!hoTen || !email || !matKhau) {
      HeritageAPI.showToast('Vui lòng điền họ tên, email và mật khẩu.', 'error');
      return;
    }
    if (matKhau.length < 8 || matKhau !== xacNhanMatKhau) {
      HeritageAPI.showToast('Mật khẩu phải có ít nhất 8 ký tự và hai ô phải trùng nhau.', 'error');
      return;
    }

    const submitBtn = form.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<span class="material-symbols-outlined text-[18px] animate-spin">progress_activity</span><span>Đang gửi hồ sơ...</span>';

    try {
      const res = await HeritageAPI.apiPost('/auth/register', {
        ho_ten: hoTen,
        email: email,
        mat_khau: matKhau,
        don_vi_cong_tac: donVi,
        linh_vuc_chuyen_mon: chuyenNganh,
        ma_orcid: orcid,
        cam_ket_fpic: camKetFpic,
      });

      if (res.ok) {
        HeritageAPI.showToast(res.message || 'Đăng ký thành công! Hồ sơ đang chờ duyệt.', 'success');
        submitBtn.innerHTML = '<span class="material-symbols-outlined text-[18px]">mark_email_read</span><span>Đã tiếp nhận hồ sơ</span>';
        setTimeout(() => {
          submitBtn.disabled = false;
          submitBtn.innerHTML = originalText;
          form.reset();
          switchAuthTab('login');
        }, 1500);
      } else {
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
        HeritageAPI.showToast(res.error || res.message || 'Không thể hoàn tất đăng ký.', 'error');
      }
    } catch (err) {
      submitBtn.disabled = false;
      submitBtn.innerHTML = originalText;
      HeritageAPI.showToast('Lỗi kết nối: ' + err.message, 'error');
    }
  }

  // Tự động chuyển nếu đã đăng nhập
  document.addEventListener('DOMContentLoaded', () => {
    if (HeritageAPI.isLoggedIn()) {
      const user = HeritageAPI.getCurrentUser();
      HeritageAPI.showToast('Bạn đã đăng nhập với tài khoản: ' + (user ? user.ho_ten : ''), 'info');
    }
  });
</script></main><?php require __DIR__ . '/includes/public-footer.php'; ?>



<script src="js/google-auth.js?v=20260928-origin"></script>
<script src="https://accounts.google.com/gsi/client" async defer onload="window.HeritageGoogleAuth?.init()"></script>
<script src="js/public-shell.js"></script></body></html>
