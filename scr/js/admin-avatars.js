(() => {
  'use strict';
  const panel = document.querySelector('.admin-avatar-review');
  if (!panel) return;
  const list = document.getElementById('avatar-review-list');
  const status = document.getElementById('avatar-review-status');
  const previewUrls = [];
  const esc = value => HeritageAPI.escapeHtml(value);

  function clearPreviews() {
    previewUrls.forEach(url => URL.revokeObjectURL(url));
    previewUrls.length = 0;
  }

  async function load() {
    clearPreviews();
    status.textContent = 'Đang tải ảnh chờ duyệt...';
    const result = await HeritageAPI.apiGet('/avatar/?action=pending');
    if (!result.success || !Array.isArray(result.data)) {
      status.textContent = result.error || 'Không thể tải danh sách ảnh chờ duyệt.';
      list.replaceChildren();
      return;
    }
    status.textContent = result.data.length ? `${result.data.length} ảnh đang chờ duyệt.` : 'Không có ảnh chờ duyệt.';
    list.innerHTML = result.data.map(item => `<article class="admin-avatar-item" data-user-id="${Number(item.user_id)}">
      <div class="admin-avatar-image" role="img" aria-label="Ảnh chờ duyệt của ${esc(item.ho_ten)}">Đang tải ảnh...</div>
      <div class="admin-avatar-details"><strong>${esc(item.ho_ten)}</strong><small>${esc(item.email)}</small>
        <small>Gửi lúc ${esc(item.submitted_at)}</small>
        <label>Lý do từ chối <input class="admin-avatar-reason" maxlength="255" placeholder="Ví dụ: ảnh không phù hợp với website văn hóa"></label>
        <div class="admin-avatar-buttons"><button type="button" data-action="approve">Duyệt</button><button type="button" data-action="reject">Từ chối</button></div>
        <p class="admin-avatar-item-status" role="status" aria-live="polite"></p>
      </div></article>`).join('');
    await Promise.all(result.data.map(async item => {
      const row = list.querySelector(`[data-user-id="${Number(item.user_id)}"]`);
      const imageBox = row?.querySelector('.admin-avatar-image');
      if (!imageBox) return;
      try {
        const response = await fetch(`${HeritageAPI.API_CONFIG.BASE_URL}/avatar/?action=preview&user_id=${Number(item.user_id)}`, {
          headers: {'Authorization': `Bearer ${HeritageAPI.getToken()}`}, cache: 'no-store'
        });
        if (!response.ok) throw new Error('Không thể xem ảnh chờ duyệt.');
        const url = URL.createObjectURL(await response.blob());
        previewUrls.push(url);
        const img = document.createElement('img');
        img.src = url;
        img.alt = `Ảnh chờ duyệt của ${item.ho_ten}`;
        imageBox.replaceChildren(img);
      } catch (_) { imageBox.textContent = 'Không thể tải ảnh xem trước.'; }
    }));
  }

  list.addEventListener('click', async event => {
    const button = event.target.closest('button[data-action]');
    if (!button) return;
    const row = button.closest('[data-user-id]');
    const action = button.dataset.action;
    const reason = row.querySelector('.admin-avatar-reason').value.trim();
    const feedback = row.querySelector('.admin-avatar-item-status');
    if (action === 'reject' && !reason) { feedback.textContent = 'Hãy nhập lý do từ chối.'; return; }
    if (!confirm(action === 'approve' ? 'Duyệt và công khai ảnh này?' : 'Từ chối và xóa ảnh chờ duyệt này?')) return;
    row.querySelectorAll('button').forEach(item => { item.disabled = true; });
    feedback.textContent = action === 'approve' ? 'Đang duyệt ảnh...' : 'Đang từ chối ảnh...';
    const body = new FormData();
    body.append('user_id', row.dataset.userId);
    if (action === 'reject') body.append('reason', reason);
    const result = await HeritageAPI.apiFetch(`/avatar/?action=${action}`, {
      method: 'POST', body, headers: {'X-CSRF-Token': panel.dataset.csrf}
    });
    if (!result.success) {
      feedback.textContent = result.error || 'Không thể xử lý ảnh.';
      row.querySelectorAll('button').forEach(item => { item.disabled = false; });
      return;
    }
    status.textContent = result.message;
    await load();
  });

  document.addEventListener('DOMContentLoaded', load);
})();
