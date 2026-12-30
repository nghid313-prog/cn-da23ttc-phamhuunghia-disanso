<?php
require_once __DIR__ . '/api/helpers/password_reset.php';
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');
$csrf = passwordResetCsrfToken();
$token = $_GET['token'] ?? '';
$resetMode = is_string($token) && $token !== '';
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $resetMode ? 'Đặt mật khẩu mới' : 'Quên mật khẩu' ?> | Di Sản Số</title>
  <link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
  <style>
    :root { color-scheme: light; font-family: Arial, sans-serif; color: #281c19; background: #f7f3ed; }
    * { box-sizing: border-box; }
    [hidden] { display: none !important; }
    body { margin: 0; min-height: 100vh; }
    header { background: #fff; border-bottom: 1px solid #e5d9ce; }
    header nav { max-width: 1120px; margin: auto; padding: 16px 24px; display: flex; align-items: center; justify-content: space-between; gap: 16px; }
    header img { width: 134px; max-height: 48px; object-fit: contain; }
    a { color: #7a392d; font-weight: 600; }
    main { max-width: 480px; margin: 7vh auto 40px; padding: 0 20px; }
    .card { background: #fff; border: 1px solid #eaded2; border-radius: 16px; box-shadow: 0 10px 35px #281c1912; padding: clamp(24px, 5vw, 36px); }
    .eyebrow { color: #874335; font-size: 12px; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; }
    h1 { font-family: Georgia, serif; font-size: clamp(27px, 7vw, 34px); margin: 10px 0 12px; }
    p { color: #655a55; line-height: 1.55; }
    form { display: grid; gap: 14px; margin-top: 24px; }
    label { font-size: 14px; font-weight: 600; }
    input { width: 100%; min-height: 46px; padding: 11px 13px; border: 1px solid #cdbdb2; border-radius: 8px; font-size: 16px; background: #fffcfa; }
    input:focus { outline: 2px solid #a66554; outline-offset: 2px; }
    button { min-height: 46px; margin-top: 6px; border: 0; border-radius: 8px; background: #794033; color: #fff; font-size: 16px; font-weight: 700; cursor: pointer; }
    button:disabled { opacity: .6; cursor: wait; }
    #status { min-height: 24px; margin-top: 16px; font-size: 14px; }
    #status.error { color: #a32920; }
    #status.success { color: #216847; }
    .back { display: inline-block; margin-top: 22px; }
    @media (max-width: 520px) { main { margin-top: 32px; } header nav { padding: 12px 20px; } }
  </style>
</head>
<body>
<header><nav><a href="index.php" aria-label="Về trang chủ"><img src="assets/logo-mark.svg" alt="Di Sản Số"></a><a href="dang-nhap.php">Đăng nhập</a></nav></header>
<main><section class="card">
  <div class="eyebrow">Tài khoản học giả & nghiên cứu</div>
  <?php if ($resetMode): ?>
    <h1>Đặt mật khẩu mới</h1>
    <p>Mật khẩu cần ít nhất 8 ký tự. Bạn có thể dùng chữ, số và ký tự đặc biệt tùy ý. Liên kết có hiệu lực 30 phút và chỉ dùng một lần.</p>
    <form id="reset-form">
      <label for="password">Mật khẩu mới</label>
      <input id="password" type="password" autocomplete="new-password" minlength="8" required>
      <label for="confirm">Nhập lại mật khẩu mới</label>
      <input id="confirm" type="password" autocomplete="new-password" minlength="8" required>
      <button type="submit">Đặt lại mật khẩu</button>
    </form>
  <?php else: ?>
    <h1>Quên mật khẩu?</h1>
    <p>Nhập email tài khoản của bạn. Nếu tài khoản dùng mật khẩu, chúng tôi sẽ gửi liên kết đặt lại. Tài khoản chỉ dùng Google tiếp tục đăng nhập bằng Google.</p>
    <form id="forgot-form">
      <label for="email">Email tài khoản</label>
      <input id="email" type="email" autocomplete="email" maxlength="150" required>
      <button type="submit">Gửi liên kết đặt lại</button>
    </form>
  <?php endif; ?>
  <div id="status" role="status" aria-live="polite"></div>
  <a class="back" href="dang-nhap.php">← Quay lại đăng nhập</a>
</section></main>
<script>
(() => {
  const csrf = <?= json_encode($csrf, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  const token = <?= json_encode($resetMode ? $token : '', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  if (token) history.replaceState(null, '', location.pathname);
  const form = document.querySelector('form');
  const status = document.getElementById('status');
  form.addEventListener('submit', async event => {
    event.preventDefault();
    const button = form.querySelector('button');
    const password = document.getElementById('password')?.value;
    if (token && password !== document.getElementById('confirm').value) {
      status.textContent = 'Hai mật khẩu chưa trùng nhau.';
      status.className = 'error';
      return;
    }
    button.disabled = true;
    status.textContent = 'Đang xử lý...';
    status.className = '';
    try {
      const response = await fetch('api/auth/' + (token ? 'reset-password' : 'forgot-password'), {
        method: 'POST', credentials: 'same-origin',
        headers: {'Content-Type': 'application/json', 'X-CSRF-Token': csrf},
        body: JSON.stringify(token ? {token, mat_khau_moi: password} : {email: document.getElementById('email').value.trim()})
      });
      const data = await response.json();
      status.textContent = data.message || data.error || 'Không thể hoàn tất yêu cầu. Vui lòng thử lại.';
      status.className = response.ok ? 'success' : 'error';
      if (response.ok && token) {
        ['heritage_api_token', 'heritage_user_info', 'heritage_token_exp'].forEach(key => localStorage.removeItem(key));
        form.hidden = true;
      }
    } catch (_) {
      status.textContent = 'Không thể kết nối máy chủ. Vui lòng thử lại.';
      status.className = 'error';
    } finally { button.disabled = false; }
  });
})();
</script>
</body></html>
