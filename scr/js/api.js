/**
 * Di Sản Số - API Client & Common UI Helpers
 * Cung cấp kết nối REST API, quản lý Bearer Token, kiểm tra quyền và cập nhật Header/UI
 */

(function (window) {
  'use strict';

  // Xác định API base URL động phù hợp với môi trường XAMPP / subdirectory
  const pathname = window.location.pathname;
  let apiBase = '/api';
  if (pathname.includes('/du_an_van_hoa/')) {
    apiBase = '/du_an_van_hoa/api';
  } else if (pathname.includes('/du-an-van-hoa/')) {
    apiBase = '/du-an-van-hoa/api';
  }
  
  const API_CONFIG = {
    BASE_URL: apiBase,
    TOKEN_KEY: 'heritage_api_token',
    USER_KEY: 'heritage_user_info',
    TOKEN_EXP_KEY: 'heritage_token_exp',
  };

  // ─────────────────────────────────────────────────────────────
  // 1. Quản lý Authentication & Token
  // ─────────────────────────────────────────────────────────────
  function getToken() {
    return localStorage.getItem(API_CONFIG.TOKEN_KEY) || null;
  }

  function setAuthSession(token, user, expireTime) {
    if (token) localStorage.setItem(API_CONFIG.TOKEN_KEY, token);
    if (user) localStorage.setItem(API_CONFIG.USER_KEY, JSON.stringify(user));
    if (expireTime) localStorage.setItem(API_CONFIG.TOKEN_EXP_KEY, expireTime);
  }

  function clearAuthSession() {
    localStorage.removeItem(API_CONFIG.TOKEN_KEY);
    localStorage.removeItem(API_CONFIG.USER_KEY);
    localStorage.removeItem(API_CONFIG.TOKEN_EXP_KEY);
  }

  function getCurrentUser() {
    const raw = localStorage.getItem(API_CONFIG.USER_KEY);
    if (!raw) return null;
    try {
      return JSON.parse(raw);
    } catch (e) {
      return null;
    }
  }

  function isLoggedIn() {
    const token = getToken();
    const exp = localStorage.getItem(API_CONFIG.TOKEN_EXP_KEY);
    if (!token) return false;
    if (exp && new Date(exp).getTime() < Date.now()) {
      clearAuthSession();
      return false;
    }
    return true;
  }

  function hasRole(roles) {
    const user = getCurrentUser();
    if (!user) return false;
    if (Array.isArray(roles)) {
      return roles.includes(user.vai_tro);
    }
    return user.vai_tro === roles;
  }

  // ─────────────────────────────────────────────────────────────
  // 2. Fetch Wrapper (Tự đính kèm Token, bắt lỗi, parse JSON)
  // ─────────────────────────────────────────────────────────────
  async function apiFetch(endpoint, options = {}) {
    const cleanEndpoint = endpoint.startsWith('/') ? endpoint : '/' + endpoint;
    const url = API_CONFIG.BASE_URL + cleanEndpoint;
    
    const headers = options.headers ? { ...options.headers } : {};
    
    // Gửi token nếu đã đăng nhập
    const token = getToken();
    if (token) {
      headers['Authorization'] = `Bearer ${token}`;
    }

    // Nếu không phải FormData và chưa set Content-Type thì gán JSON
    const isFormData = options.body instanceof FormData;
    if (!isFormData && options.body && typeof options.body === 'object' && !headers['Content-Type']) {
      headers['Content-Type'] = 'application/json';
      options.body = JSON.stringify(options.body);
    }

    const fetchConfig = {
      ...options,
      method: options.method || 'GET',
      headers,
    };

    try {
      const res = await fetch(url, fetchConfig);
      
      // Xử lý status 401: phiên đăng nhập hết hạn
      if (res.status === 401) {
        // Chỉ xóa token nếu trước đó đã có token (tránh trường hợp chưa login gọi auth/me)
        if (token && !cleanEndpoint.includes('/auth/login')) {
          clearAuthSession();
          showToast('Phiên làm việc đã hết hạn. Vui lòng đăng nhập lại.', 'error');
          setTimeout(() => {
            if (!window.location.pathname.includes('dang-nhap.php')) {
              window.location.href = getRootPath() + 'dang-nhap.php';
            }
          }, 1200);
        }
      }

      let data;
      const contentType = res.headers.get('content-type') || '';
      if (contentType.includes('application/json')) {
        data = await res.json();
      } else {
        const text = await res.text();
        try {
          data = JSON.parse(text);
        } catch (e) {
          data = { success: res.ok, message: text };
        }
      }

      return {
        ok: res.ok,
        status: res.status,
        ...data,
      };
    } catch (err) {
      console.error('API Fetch Error:', err);
      return {
        ok: false,
        status: 0,
        success: false,
        message: 'Không thể kết nối đến máy chủ API. Vui lòng kiểm tra lại dịch vụ.',
        error: err.message,
      };
    }
  }

  function apiGet(endpoint, params = {}) {
    let qs = '';
    const keys = Object.keys(params).filter(k => params[k] !== undefined && params[k] !== null && params[k] !== '');
    if (keys.length > 0) {
      const searchParams = new URLSearchParams();
      keys.forEach(k => searchParams.append(k, params[k]));
      qs = (endpoint.includes('?') ? '&' : '?') + searchParams.toString();
    }
    return apiFetch(endpoint + qs, { method: 'GET' });
  }

  function apiPost(endpoint, body = {}, isFormData = false) {
    return apiFetch(endpoint, {
      method: 'POST',
      body: isFormData ? body : body,
    });
  }

  function apiPut(endpoint, body = {}, isFormData = false) {
    return apiFetch(endpoint, {
      method: 'PUT',
      body: isFormData ? body : body,
    });
  }

  async function apiDelete(endpoint, body = {}) {
    if (/^\/?(?:tu-lieu|dan-toc|chu-de|qr|dong-gop)\//.test(endpoint)) {
      const guard = await apiGet('/auth/delete-csrf.php');
      if (!guard.success || !guard.csrf_token) return guard;
      return apiFetch(endpoint, {method:'DELETE',headers:{'X-CSRF-Token':guard.csrf_token},
        body:Object.keys(body).length ? body : undefined});
    }
    return apiFetch(endpoint, {
      method: 'DELETE',
      body: Object.keys(body).length > 0 ? body : undefined,
    });
  }

  // ─────────────────────────────────────────────────────────────
  // 3. Helper Đường Dẫn Gốc (Root Path)
  // ─────────────────────────────────────────────────────────────
  function getRootPath() {
    const p = window.location.pathname;
    if (p.includes('/admin/')) {
      return '../';
    }
    return './';
  }

  function getAdminPath() {
    const p = window.location.pathname;
    if (p.includes('/admin/')) {
      return './';
    }
    return 'admin/';
  }

  // Image paths stored by the upload APIs are relative to the project root.
  // Resolve them against the current site so localhost, LAN and HTTPS use the
  // same database value. Keep external image URLs on their own host.
  function resolveImageUrl(value) {
    const raw = String(value ?? '').trim();
    if (!raw) return '';
    const root = API_CONFIG.BASE_URL.slice(0, -3);
    const localPath = raw.replace(/^\.\//, '');
    if (/^(?:uploads|assets)\/[a-zA-Z0-9_./-]+$/.test(localPath) &&
        !localPath.split('/').includes('..')) return root + localPath;
    if (raw.startsWith('/') && !raw.startsWith('//') && !/(?:^|\/)\.\.(?:\/|$)/.test(raw)) {
      if (raw.startsWith(root)) return raw;
      if (/^\/(?:uploads|assets)\/[a-zA-Z0-9_./-]+$/.test(raw)) return root + raw.slice(1);
      return '';
    }
    try {
      const url = new URL(raw);
      if (!['http:', 'https:'].includes(url.protocol)) return '';
      const match = url.pathname.match(/^\/(?:du_an_van_hoa|du-an-van-hoa)\/(uploads|assets)\/([a-zA-Z0-9_./-]+)$/);
      if (match && !match[2].split('/').includes('..') &&
          ['localhost', '127.0.0.1', location.hostname].includes(url.hostname)) {
        return root + match[1] + '/' + match[2];
      }
      return url.href;
    } catch (_) { return ''; }
  }

  function renderImage(value, alt, classes, emptyText = 'Chưa có ảnh') {
    const url = resolveImageUrl(value);
    const safeClass = escapeHtml(classes);
    const safeAlt = escapeHtml(alt);
    return url
      ? `<img class="${safeClass}" src="${escapeHtml(url)}" alt="${safeAlt}" data-heritage-image data-empty-text="${escapeHtml(emptyText)}">`
      : `<div class="${safeClass} flex items-center justify-center text-center px-4 text-sm text-on-surface-variant" role="img" aria-label="${safeAlt}">${escapeHtml(emptyText)}</div>`;
  }

  document.addEventListener('error', event => {
    const img = event.target;
    if (!(img instanceof HTMLImageElement) || !img.hasAttribute('data-heritage-image')) return;
    const fallback = document.createElement('div');
    fallback.className = img.className + ' flex items-center justify-center text-center px-4 text-sm text-on-surface-variant';
    fallback.setAttribute('role', 'img');
    fallback.setAttribute('aria-label', img.alt);
    fallback.textContent = img.dataset.emptyText || 'Chưa có ảnh';
    img.replaceWith(fallback);
  }, true);

  // ─────────────────────────────────────────────────────────────
  // 4. UI Notifications (Toast)
  // ─────────────────────────────────────────────────────────────
  function showToast(message, type = 'success', duration = 3500) {
    let container = document.getElementById('heritage-toast-container');
    if (!container) {
      container = document.createElement('div');
      container.id = 'heritage-toast-container';
      container.className = 'fixed bottom-5 right-5 z-[9999] flex flex-col gap-2.5 max-w-sm w-full pointer-events-none px-4 sm:px-0';
      document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    toast.className = 'pointer-events-auto transform translate-y-4 opacity-0 transition-all duration-300 rounded-xl p-4 shadow-xl flex items-start gap-3 border backdrop-blur-md';

    let icon = 'check_circle';
    let bgClass = 'bg-[#1b1b1c]/95 text-white border-outline/30';
    let iconColor = 'text-[#81C784]';

    if (type === 'error') {
      icon = 'error';
      bgClass = 'bg-[#3f0300]/95 text-white border-error/40';
      iconColor = 'text-[#ffb4ab]';
    } else if (type === 'info') {
      icon = 'info';
      bgClass = 'bg-[#150c0a]/95 text-white border-tertiary/40';
      iconColor = 'text-[#89d1e4]';
    } else if (type === 'warning') {
      icon = 'warning';
      bgClass = 'bg-[#4a2800]/95 text-white border-secondary/40';
      iconColor = 'text-[#ffb871]';
    }

    toast.className += ` ${bgClass}`;
    toast.innerHTML = `
      <span class="material-symbols-outlined ${iconColor} text-[22px] shrink-0 mt-0.5">${icon}</span>
      <div class="flex-1 text-sm font-medium leading-snug">${escapeHtml(message)}</div>
      <button type="button" class="text-white/60 hover:text-white shrink-0 -mr-1 -mt-1 p-1" onclick="this.parentElement.remove()">
        <span class="material-symbols-outlined text-[16px]">close</span>
      </button>
    `;

    container.appendChild(toast);

    // Animation in
    requestAnimationFrame(() => {
      toast.classList.remove('translate-y-4', 'opacity-0');
      toast.classList.add('translate-y-0', 'opacity-100');
    });

    // Auto dismiss
    setTimeout(() => {
      toast.classList.add('translate-y-2', 'opacity-0');
      setTimeout(() => toast.remove(), 300);
    }, duration);
  }

  // ─────────────────────────────────────────────────────────────
  // 5. Cập nhật Header Navigation & User State tự động
  // ─────────────────────────────────────────────────────────────
  function updateHeaderAuthUI() {
    const user = getCurrentUser();
    const isLogged = isLoggedIn() && user;
    const rootPath = getRootPath();
    const adminPath = getAdminPath();

    // Public header: logo, desktop nav, then the actions container.
    // The logo link also has .gap-space-sm, so selecting by that class is unsafe.
    const desktopNav = document.querySelector('header nav[data-active-classes]');
    const headerRight = desktopNav?.nextElementSibling;
    if (!headerRight || !headerRight.classList.contains('gap-space-sm')) return;
    const loginButtons = headerRight.querySelectorAll('a[href*="dang-nhap.php"]');
    const oldPersonIcons = [...headerRight.children].filter(el =>
      el.classList.contains('rounded-full') && el.classList.contains('bg-primary'));
    const dropdown = headerRight.querySelector('#dynamic-user-dropdown');

    if (isLogged) {
      loginButtons.forEach(btn => { btn.style.display = 'none'; });
      oldPersonIcons.forEach(el => { el.style.display = 'none'; });

      // Called both by public-shell and on DOMContentLoaded; do not duplicate it.
      if (!dropdown) {
        const isAdmin = user.vai_tro === 'admin';
        const nameInitials = escapeHtml((user.ho_ten || 'ND').split(' ').map(n => n[0]).slice(-2).join('').toUpperCase());
        const avatar = renderImage(user.anh_dai_dien, 'Ảnh đại diện tài khoản', 'w-8 h-8 rounded-full object-cover bg-primary text-on-primary text-xs font-bold shadow-sm ring-2 ring-primary/20', nameInitials);
        
        const dropdownContainer = document.createElement('div');
        dropdownContainer.id = 'dynamic-user-dropdown';
        dropdownContainer.className = 'relative group ml-1';
        dropdownContainer.innerHTML = `
          <button type="button" aria-label="Tài khoản" aria-haspopup="menu" aria-expanded="false" class="flex items-center gap-2 py-1 px-2 rounded-lg hover:bg-surface-container-high transition-colors focus:outline-none">
            <span data-account-avatar>${avatar}</span>
            <span class="hidden md:inline-block font-body-sm text-sm font-semibold text-on-surface max-w-[140px] truncate">${escapeHtml(user.ho_ten || user.email)}</span>
            <span class="material-symbols-outlined text-[16px] text-on-surface-variant group-hover:rotate-180 transition-transform">expand_more</span>
          </button>
          <div class="absolute right-0 top-full mt-1.5 w-60 bg-surface-container-lowest rounded-xl shadow-xl border border-outline-variant/30 py-2 hidden z-50 animate-in fade-in slide-in-from-top-1">
            <div class="px-3.5 py-2 border-b border-outline-variant/20">
              <p class="text-xs font-semibold text-on-surface truncate">${escapeHtml(user.ho_ten || 'Thành viên')}</p>
              <p class="text-[11px] font-mono text-on-surface-variant truncate">${escapeHtml(user.email)}</p>
              <span class="inline-block mt-1 px-2 py-0.5 rounded text-[10px] font-semibold uppercase ${user.vai_tro === 'admin' ? 'bg-primary-fixed text-on-primary-fixed' : 'bg-surface-container text-on-surface-variant'}">${user.vai_tro}</span>
            </div>
            <div class="py-1">
              <a href="${rootPath}ho-so.php" class="flex items-center gap-2.5 px-3.5 py-2 text-xs text-on-surface hover:bg-surface-container-high transition-colors">
                <span class="material-symbols-outlined text-[18px] text-primary">account_circle</span>
                <span>Hồ sơ nghiên cứu</span>
              </a>
              ${isAdmin ? `
                <a href="${adminPath}index.php" class="flex items-center gap-2.5 px-3.5 py-2 text-xs text-primary font-semibold hover:bg-primary-fixed/20 transition-colors">
                  <span class="material-symbols-outlined text-[18px]">admin_panel_settings</span>
                  <span>Trang quản trị (Admin)</span>
                </a>
              ` : ''}
              <button type="button" onclick="HeritageAPI.handleLogout()" class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs text-error hover:bg-error-container/20 transition-colors text-left border-t border-outline-variant/20 mt-1 pt-2">
                <span class="material-symbols-outlined text-[18px]">logout</span>
                <span>Đăng xuất</span>
              </button>
            </div>
          </div>
        `;
        const trigger = dropdownContainer.querySelector('button');
        const panel = dropdownContainer.querySelector('div.absolute');
        const closePanel = () => {
          panel.classList.add('hidden');
          trigger.setAttribute('aria-expanded', 'false');
        };
        trigger.addEventListener('click', () => {
          const open = panel.classList.toggle('hidden') === false;
          trigger.setAttribute('aria-expanded', String(open));
        });
        document.addEventListener('click', event => {
          if (!dropdownContainer.contains(event.target)) closePanel();
        });
        document.addEventListener('keydown', event => {
          if (event.key === 'Escape') closePanel();
        });
        
        headerRight.appendChild(dropdownContainer);
      } else {
        const nameInitials = (user.ho_ten || 'ND').split(' ').map(n => n[0]).slice(-2).join('').toUpperCase();
        const avatarNode = dropdown.querySelector('[data-account-avatar]');
        const desiredUrl = resolveImageUrl(user.anh_dai_dien);
        const currentImage = avatarNode?.querySelector('img');
        if (avatarNode && (currentImage?.getAttribute('src') || '') !== desiredUrl) {
          avatarNode.innerHTML = renderImage(user.anh_dai_dien, 'Ảnh đại diện tài khoản', 'w-8 h-8 rounded-full object-cover bg-primary text-on-primary text-xs font-bold shadow-sm ring-2 ring-primary/20', nameInitials);
        }
      }
    } else {
      loginButtons.forEach(btn => { btn.style.display = ''; });
      oldPersonIcons.forEach(el => { el.style.display = 'flex'; });
      dropdown?.remove();
    }
  }

  // ─────────────────────────────────────────────────────────────
  // 6. Xử lý Đăng xuất
  // ─────────────────────────────────────────────────────────────
  async function handleLogout() {
    window.google?.accounts?.id?.disableAutoSelect();
    try {
      await apiPost('/auth/logout');
    } catch (e) {
      // Bỏ qua lỗi kết nối khi logout
    }
    clearAuthSession();
    showToast('Đã đăng xuất thành công.', 'info');
    setTimeout(() => {
      window.location.href = getRootPath() + 'index.php';
    }, 800);
  }

  // ─────────────────────────────────────────────────────────────
  // 7. Render State Utilities (Loading, Empty, Error)
  // ─────────────────────────────────────────────────────────────
  function escapeHtml(str) {
    if (!str) return '';
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function formatNumber(num) {
    if (num === null || num === undefined) return '0';
    return Number(num).toLocaleString('vi-VN');
  }

  function formatDate(dateStr) {
    if (!dateStr) return '';
    try {
      const d = new Date(dateStr);
      if (isNaN(d.getTime())) return dateStr;
      return d.toLocaleDateString('vi-VN', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
      });
    } catch (e) {
      return dateStr;
    }
  }

  function renderLoading(container, text = 'Đang tải dữ liệu lưu trữ...') {
    if (typeof container === 'string') {
      const node = document.createElement('div');
      renderLoading(node, container);
      return node.innerHTML;
    }
    if (!container) return;
    container.innerHTML = `
      <div class="w-full py-16 flex flex-col items-center justify-center gap-3 text-on-surface-variant">
        <div class="w-10 h-10 border-3 border-primary/20 border-t-primary rounded-full animate-spin"></div>
        <span class="font-metadata-mono text-xs tracking-wider uppercase animate-pulse">${escapeHtml(text)}</span>
      </div>
    `;
  }

  function renderEmptyState(container, message = 'Không tìm thấy tư liệu nào phù hợp với bộ lọc.') {
    if (typeof container === 'string') {
      const node = document.createElement('div');
      renderEmptyState(node, container);
      return node.innerHTML;
    }
    if (!container) return;
    container.innerHTML = `
      <div class="col-span-full w-full py-16 px-4 bg-surface-container-lowest rounded-xl flex flex-col items-center justify-center text-center gap-3 shadow-sm border border-outline-variant/20">
        <div class="w-14 h-14 rounded-full bg-surface-container-high flex items-center justify-center text-on-surface-variant">
          <span class="material-symbols-outlined text-[28px]">folder_off</span>
        </div>
        <h3 class="font-title-md text-base font-semibold text-on-surface">Không có dữ liệu</h3>
        <p class="font-body-sm text-sm text-on-surface-variant max-w-md">${escapeHtml(message)}</p>
      </div>
    `;
  }

  function renderErrorState(container, message = 'Đã có lỗi xảy ra khi tải dữ liệu.', retryFn = null) {
    if (typeof container === 'string') {
      const node = document.createElement('div');
      renderErrorState(node, container);
      return node.innerHTML;
    }
    if (!container) return;
    container.innerHTML = `
      <div class="col-span-full w-full py-12 px-4 bg-error-container/20 rounded-xl flex flex-col items-center justify-center text-center gap-3 border border-error/30">
        <span class="material-symbols-outlined text-error text-[32px]">warning</span>
        <p class="text-sm font-medium text-error max-w-md">${escapeHtml(message)}</p>
        ${retryFn ? `<button type="button" class="mt-1 px-4 py-2 bg-surface-container text-on-surface text-xs font-semibold rounded-lg hover:bg-surface-container-high transition-colors" onclick="${retryFn}">Thử lại</button>` : ''}
      </div>
    `;
  }

  function formatFpicBadge(capDo) {
    if (capDo === 'open_access' || capDo === 'level_1_open') {
      return '<span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-tertiary-fixed text-on-tertiary-fixed uppercase tracking-wider">Công khai</span>';
    }
    if (capDo === 'academic_only' || capDo === 'level_2_academic') {
      return '<span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-secondary-fixed text-on-secondary-fixed-variant uppercase tracking-wider">Học thuật</span>';
    }
    if (capDo === 'sacred_restricted' || capDo === 'level_3_sacred') {
      return '<span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-primary-fixed text-on-primary-fixed uppercase tracking-wider">Tâm linh / Thiêng</span>';
    }
    return '';
  }

  // Tự động chạy khi DOM sẵn sàng
  document.addEventListener('DOMContentLoaded', () => {
    updateHeaderAuthUI();
    if (isLoggedIn()) {
      apiGet('/auth/me').then(result => {
        if (!result.success || !result.data) return;
        const current = getCurrentUser() || {};
        setAuthSession(null, {...current, ho_ten:result.data.ho_ten, anh_dai_dien:result.data.anh_dai_dien});
        updateHeaderAuthUI();
      });
    }
  });

  // Export toàn cầu đối tượng HeritageAPI
  window.HeritageAPI = {
    API_CONFIG,
    getToken,
    setAuthSession,
    clearAuthSession,
    getCurrentUser,
    isLoggedIn,
    hasRole,
    apiFetch,
    apiGet,
    apiPost,
    apiPut,
    apiDelete,
    showToast,
    updateHeaderAuthUI,
    handleLogout,
    escapeHtml,
    formatNumber,
    formatDate,
    renderLoading,
    renderEmptyState,
    renderErrorState,
    formatFpicBadge,
    getRootPath,
    getAdminPath,
    resolveImageUrl,
    renderImage,
  };

})(window);
