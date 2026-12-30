(function () {
  'use strict';
  const form = document.getElementById('profile-form');
  const status = document.getElementById('profile-status');
  const saveButton = document.getElementById('profile-save');
  const fields = ['ho_ten','hoc_ham_hoc_vi','don_vi_cong_tac','khoa_ban_chuyen_mon','ma_orcid','linh_vuc_chuyen_mon'];
  const esc = value => String(value ?? '').replace(/[&<>"']/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));
  const roles = {admin:'Quản trị viên', reviewer:'Hội đồng thẩm định', scholar:'Nhà nghiên cứu', reader:'Độc giả'};
  const states = {active:'Đang hoạt động', pending:'Đang chờ duyệt', locked:'Đã khóa'};
  const access = {level_1_open:'Tư liệu công khai', level_2_academic:'Tư liệu học thuật', level_3_sacred:'Tư liệu hạn chế được cấp quyền'};
  const avatarCard = document.querySelector('.profile-avatar-card');
  const avatarFile = document.getElementById('profile-avatar-file');
  const avatarPreview = document.getElementById('profile-avatar-preview');
  const avatarImage = document.getElementById('profile-avatar-image');
  const avatarStatus = document.getElementById('profile-avatar-status');
  const avatarUpload = document.getElementById('profile-avatar-upload');
  const avatarRemove = document.getElementById('profile-avatar-remove');
  let previewUrl = null;

  function showApprovedAvatar(path) {
    const url = HeritageAPI.resolveImageUrl(path);
    avatarImage.hidden = !url;
    document.getElementById('profile-initials').hidden = !!url;
    if (url) avatarImage.src = url;
    else avatarImage.removeAttribute('src');
  }
  avatarImage.addEventListener('error', () => showApprovedAvatar(null));

  function avatarMessage(text, kind = '') {
    avatarStatus.textContent = text;
    avatarStatus.dataset.kind = kind;
  }

  async function refreshAvatar() {
    const result = await HeritageAPI.apiGet('/avatar/?action=status');
    if (!result.success) { avatarMessage(result.error || 'Không thể tải trạng thái ảnh.', 'error'); return; }
    showApprovedAvatar(result.data.approved);
    const request = result.data.request;
    avatarMessage(request?.status === 'pending' ? 'Ảnh mới đang chờ quản trị viên duyệt; ảnh đã duyệt vẫn hiển thị.' :
      request?.status === 'rejected' ? `Ảnh đã bị từ chối: ${request.rejection_reason || 'Không phù hợp với website.'}` :
      result.data.approved ? 'Ảnh đại diện đã được duyệt.' : 'Chưa có ảnh đại diện.');
    avatarRemove.disabled = !result.data.approved && request?.status !== 'pending';
  }

  avatarFile.addEventListener('change', () => {
    if (previewUrl) URL.revokeObjectURL(previewUrl);
    const file = avatarFile.files?.[0];
    avatarUpload.disabled = !file;
    avatarPreview.hidden = !file;
    if (!file) { avatarPreview.removeAttribute('src'); return; }
    if (!['image/jpeg','image/png','image/webp'].includes(file.type) || file.size > 5 * 1024 * 1024) {
      avatarUpload.disabled = true;
      avatarPreview.hidden = true;
      avatarMessage('Chỉ chọn ảnh JPEG, PNG hoặc WebP không quá 5 MB.', 'error');
      return;
    }
    previewUrl = URL.createObjectURL(file);
    avatarPreview.src = previewUrl;
    avatarMessage('Ảnh xem trước chỉ hiển thị trên thiết bị này. Bấm Tải ảnh lên để gửi duyệt.');
  });

  avatarUpload.addEventListener('click', async () => {
    const file = avatarFile.files?.[0];
    if (!file) return;
    avatarUpload.disabled = true;
    avatarRemove.disabled = true;
    avatarMessage('Đang tải và xử lý ảnh...', 'loading');
    const formData = new FormData();
    formData.append('avatar', file);
    const result = await HeritageAPI.apiFetch('/avatar/?action=upload', {
      method: 'POST', body: formData, headers: {'X-CSRF-Token': avatarCard.dataset.csrf}
    });
    if (!result.success) avatarMessage(result.error || 'Không thể tải ảnh.', 'error');
    else {
      avatarMessage(result.message, 'success');
      avatarFile.value = '';
      avatarPreview.hidden = true;
      if (previewUrl) URL.revokeObjectURL(previewUrl);
      previewUrl = null;
      await refreshAvatar();
    }
    avatarUpload.disabled = !avatarFile.files?.length;
    avatarRemove.disabled = false;
  });

  avatarRemove.addEventListener('click', async () => {
    if (!confirm('Gỡ ảnh đại diện đã duyệt và ảnh đang chờ duyệt của bạn?')) return;
    avatarRemove.disabled = true;
    avatarMessage('Đang gỡ ảnh...', 'loading');
    const result = await HeritageAPI.apiFetch('/avatar/?action=remove', {
      method: 'POST', headers: {'X-CSRF-Token': avatarCard.dataset.csrf}
    });
    if (!result.success) avatarMessage(result.error || 'Không thể gỡ ảnh.', 'error');
    else {
      showApprovedAvatar(null);
      const cached = HeritageAPI.getCurrentUser();
      if (cached) HeritageAPI.setAuthSession(null, {...cached, anh_dai_dien: null});
      await refreshAvatar();
    }
    avatarRemove.disabled = false;
  });

  function message(text, kind = '') {
    status.textContent = text;
    status.dataset.kind = kind;
  }

  function updateName(name) {
    document.getElementById('profile-name').textContent = name;
    document.getElementById('profile-initials').textContent = Array.from(name.trim())[0]?.toLocaleUpperCase('vi') || 'D';
  }

  document.getElementById('profile-logout').addEventListener('click', () => HeritageAPI.handleLogout());
  document.addEventListener('DOMContentLoaded', async () => {
    let response;
    try {
      response = await HeritageAPI.apiGet('/auth/me');
    } catch (_) {
      message('Không thể tải hồ sơ. Vui lòng kiểm tra kết nối và tải lại trang.', 'error');
      return;
    }
    if (!response.success || !response.data) {
      message(response.error || 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.', 'error');
      return;
    }
    const user = response.data;
    showApprovedAvatar(user.anh_dai_dien);
    refreshAvatar();
    window.HeritageGoogleAuth?.setLinked(Number(user.google_linked) === 1);
    updateName(user.ho_ten || '');
    document.getElementById('profile-email').textContent = user.email || '';
    document.getElementById('profile-email-summary').textContent = user.email || '';
    const role = roles[user.vai_tro] || user.vai_tro || '—';
    const state = states[user.trang_thai] || user.trang_thai || '—';
    document.getElementById('profile-role').textContent = role;
    document.getElementById('profile-role-summary').textContent = role;
    const stateBadge = document.getElementById('profile-state');
    stateBadge.textContent = state;
    stateBadge.className = `profile-badge profile-badge-${user.trang_thai === 'pending' || user.trang_thai === 'locked' ? user.trang_thai : 'active'}`;
    document.getElementById('profile-state-summary').textContent = state;
    document.getElementById('profile-access').textContent = access[user.cap_fpic_duoc_phep] || user.cap_fpic_duoc_phep || '—';
    for (const name of fields) form.elements[name].value = user[name] || '';
    form.elements.cam_ket_fpic.checked = Number(user.cam_ket_fpic) === 1;
    const bookmarks = document.getElementById('profile-bookmarks');
    const list = Array.isArray(user.tu_lieu_yeu_thich) ? user.tu_lieu_yeu_thich : [];
    bookmarks.innerHTML = list.length ? list.map(item => `<li><a href="chi-tiet-tu-lieu.php?id=${Number(item.tu_lieu_id)}">${esc(item.ten_tu_lieu)}</a></li>`).join('') :
      '<li class="profile-empty">Bạn chưa lưu tư liệu nào.<br><a href="kho-tu-lieu.php">Khám phá kho tư liệu →</a></li>';
    message('');
  });

  form.addEventListener('invalid', () => message('Vui lòng kiểm tra trường bắt buộc trước khi lưu.', 'error'), true);
  form.addEventListener('submit', async event => {
    event.preventDefault();
    const body = {};
    for (const name of fields) body[name] = form.elements[name].value.trim();
    body.cam_ket_fpic = form.elements.cam_ket_fpic.checked ? 1 : 0;
    if (form.elements.mat_khau_cu.value && !form.elements.mat_khau_moi.value) {
      message('Nhập mật khẩu mới hoặc xóa ô mật khẩu hiện tại.', 'error'); return;
    }
    if (form.elements.mat_khau_moi.value) {
      body.mat_khau_cu = form.elements.mat_khau_cu.value;
      body.mat_khau_moi = form.elements.mat_khau_moi.value;
    }
    saveButton.disabled = true;
    message('Đang lưu hồ sơ...', 'loading');
    try {
      const response = await HeritageAPI.apiPut('/auth/me', body);
      if (!response.success) { message(response.error || response.message || 'Không thể lưu hồ sơ.', 'error'); return; }
      updateName(body.ho_ten);
      form.elements.mat_khau_cu.value = '';
      form.elements.mat_khau_moi.value = '';
      message('Đã lưu hồ sơ vào tài khoản.', 'success');
    } catch (error) {
      message('Không thể lưu hồ sơ. Vui lòng kiểm tra kết nối và thử lại.', 'error');
    } finally {
      saveButton.disabled = false;
    }
  });
})();
