(function () {
  'use strict';
  const holder = document.getElementById('google-auth');
  const status = document.getElementById('google-auth-status');
  if (!holder || !status) return;
  const mode = holder.dataset.mode;
  let initialized = false;
  let linked = false;
  const unsupportedOrigin = location.protocol !== 'https:' &&
    location.hostname !== 'localhost' && location.hostname !== '127.0.0.1';

  function setStatus(message, error = false) {
    status.textContent = message;
    status.classList.toggle('text-red-700', error);
  }

  async function receiveCredential(response) {
    if (!response || typeof response.credential !== 'string') {
      setStatus('Google không trả ID token. Vui lòng thử lại.', true);
      return;
    }
    setStatus('Đang xác minh tài khoản Google...');
    const endpoint = mode === 'link' ? '/auth/google-link' : '/auth/google-login';
    const result = await HeritageAPI.apiPost(endpoint, {
      credential: response.credential,
      csrf: holder.dataset.csrf,
    });
    if (!result.success) {
      setStatus(result.error || result.message || 'Không thể xác minh tài khoản Google.', true);
      return;
    }
    if (mode === 'link') {
      setLinked(true);
      HeritageAPI.showToast('Đã liên kết tài khoản Google.', 'success');
      return;
    }
    if (result.pending) {
      holder.replaceChildren();
      setStatus(result.message || 'Tài khoản đang chờ duyệt.');
      return;
    }
    if (!result.token || !result.user) {
      setStatus('Phản hồi đăng nhập Google chưa đầy đủ.', true);
      return;
    }
    HeritageAPI.setAuthSession(result.token, result.user, result.token_het_han);
    setStatus('Đăng nhập thành công. Đang chuyển trang...');
    location.href = result.user.vai_tro === 'admin' ? 'admin/index.php' : 'ho-so.php';
  }

  function setLinked(value) {
    linked = !!value;
    if (linked) {
      holder.replaceChildren();
      setStatus('Tài khoản đã liên kết với Google.');
    } else if (!initialized) {
      init();
    }
  }

  function init() {
    if (initialized || linked) return;
    if (unsupportedOrigin) {
      setStatus('Google yêu cầu localhost hoặc tên miền HTTPS. Trên địa chỉ IP Wi-Fi, vui lòng đăng nhập bằng email và mật khẩu.', true);
      return;
    }
    if (!window.google?.accounts?.id) return;
    try {
      google.accounts.id.initialize({
        client_id: holder.dataset.clientId,
        callback: receiveCredential,
        nonce: holder.dataset.csrf,
        ux_mode: 'popup',
      });
      google.accounts.id.renderButton(holder, {
        theme: 'outline', size: 'large', type: 'standard',
        text: mode === 'link' ? 'continue_with' : 'signin_with',
        width: Math.min(320, Math.max(220, holder.clientWidth || 320)),
      });
      initialized = true;
      setStatus('');
    } catch (error) {
      setStatus('Không thể khởi tạo đăng nhập Google. Vui lòng thử lại.', true);
    }
  }

  window.HeritageGoogleAuth = {init, setLinked};
  init();
  setTimeout(() => {
    if (!initialized && !linked && !unsupportedOrigin) setStatus('Không thể tải Google. Kiểm tra kết nối và cấu hình OAuth.', true);
  }, 8000);
})();
