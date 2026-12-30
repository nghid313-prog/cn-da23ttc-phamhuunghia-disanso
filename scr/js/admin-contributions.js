(function () {
  'use strict';
  const $ = id => document.getElementById(id);
  const filter = $('contribution-filter'), rows = $('contribution-rows');
  const notifFilter = $('notification-filter'), notifRows = $('notification-rows');
  const noteInput = $('contribution-feedback-note');
  const markViewedBtn = $('contribution-mark-viewed');
  const approveBtn = $('contribution-approve');
  const deleteBtn = $('contribution-delete');
  const deleteApprovedWrap = $('contribution-delete-approved-wrap');
  const deleteSendMailCheckbox = $('contribution-delete-send-mail');

  const stateLabels = { cho_xem: 'Chờ xem', da_xem: 'Đã xem', da_duyet: 'Đã duyệt', da_xu_ly: 'Đã xử lý (dữ liệu cũ)' };
  const resultLabels = { da_duyet: 'Đã duyệt', da_xoa: 'Đã xóa' };
  const mailStatusLabels = { pending: 'Đang chờ gửi', sending: 'Đang gửi', sent: 'Đã gửi', failed: 'Gửi lỗi' };
  const esc = HeritageAPI.escapeHtml;

  let page = 1, last = 1, current = null, actionBusy = false;
  let notifPage = 1, notifLast = 1;
  const resendingIds = new Set();

  function formatMailBadge(status, result, interrupted) {
    if (!status) return '<span class="contrib-mail-badge is-none">Chưa gửi</span>';
    const cls = interrupted ? 'is-failed' : status === 'sent' ? 'is-sent' : status === 'failed' ? 'is-failed' : 'is-pending';
    const label = interrupted ? 'Bị gián đoạn' : (mailStatusLabels[status] || status);
    const suffix = result && resultLabels[result] ? ` (${resultLabels[result]})` : '';
    return `<span class="contrib-mail-badge ${cls}">${esc(label + suffix)}</span>`;
  }

  function renderNotificationStatusCell(item) {
    const label = item.bi_gian_doan ? 'Bị gián đoạn (có thể gửi lại)' : (mailStatusLabels[item.trang_thai_gui] || item.trang_thai_gui);
    const cls = item.bi_gian_doan ? 'is-failed' : item.trang_thai_gui === 'sent' ? 'is-sent' : item.trang_thai_gui === 'failed' ? 'is-failed' : 'is-pending';
    let html = `<span class="contrib-mail-badge ${cls}">${esc(label)}</span>`;
    if (item.loi_cuoi) html += `<small class="block contrib-mail-error mt-1">${esc(item.loi_cuoi)}</small>`;
    if (item.ghi_chu_phan_hoi) html += `<small class="block mt-1">Ghi chú: ${esc(item.ghi_chu_phan_hoi)}</small>`;
    return html;
  }

  function renderDetailNotifications(list) {
    const wrap = $('contribution-detail-notifications-wrap');
    const container = $('contribution-detail-notifications');
    if (!Array.isArray(list) || !list.length) {
      wrap.hidden = true;
      container.innerHTML = '';
      return;
    }
    wrap.hidden = false;
    container.innerHTML = list.map(item => `
      <div class="contrib-notif-card">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div>
            <strong>${esc(resultLabels[item.loai_ket_qua] || item.loai_ket_qua)}</strong> · <span>${esc(item.email_nhan)}</span>
            ${renderNotificationStatusCell(item)}
          </div>
          ${item.co_the_gui_lai ? `<button type="button" class="admin-secondary" data-resend-notification="${Number(item.id)}" ${resendingIds.has(Number(item.id)) ? 'disabled' : ''}>${resendingIds.has(Number(item.id)) ? 'Đang gửi lại…' : 'Gửi lại email'}</button>` : ''}
        </div>
        <small class="block mt-2">Số lần thử: ${Number(item.so_lan_thu)} · ${item.thoi_gian_gui_thanh_cong ? ('Gửi thành công: ' + esc(HeritageAdminTime.format(item.thoi_gian_gui_thanh_cong))) : ('Thử gần nhất: ' + esc(HeritageAdminTime.format(item.lan_thu_cuoi || item.created_at)))}${item.admin_ho_ten ? (' · Người xử lý: ' + esc(item.admin_ho_ten)) : ''}</small>
      </div>
    `).join('');
  }

  function syncActionButtons() {
    const hasCurrent = Boolean(current);
    const alreadyApproved = Boolean(current && current.da_tung_duyet);
    markViewedBtn.disabled = !hasCurrent || actionBusy || alreadyApproved || current.trang_thai === 'da_xem';
    approveBtn.disabled = !hasCurrent || actionBusy || alreadyApproved;
    deleteBtn.disabled = !hasCurrent || actionBusy;
    if (deleteApprovedWrap) {
      deleteApprovedWrap.hidden = !alreadyApproved;
      if (!alreadyApproved && deleteSendMailCheckbox) deleteSendMailCheckbox.checked = false;
    }
  }

  async function load() {
    const result = await HeritageAPI.apiGet('/dong-gop/', { page, per_page: 20, ...Object.fromEntries(new FormData(filter)) });
    if (!result.success) { $('contribution-list-status').textContent = result.error || 'Không tải được đóng góp.'; return; }
    last = result.pagination.last_page;
    $('contribution-prev').disabled = page <= 1;
    $('contribution-next').disabled = page >= last;
    $('contribution-page').textContent = `Trang ${page}/${last} · ${result.pagination.total} đóng góp`;
    rows.innerHTML = result.data.length ? result.data.map(row => {
      const senderName = row.ho_ten || row.tai_khoan_ho_ten || 'Không cung cấp';
      const accountNote = row.tai_khoan_email && row.tai_khoan_email !== row.email ? `Tài khoản: ${row.tai_khoan_email}` : '';
      return `<tr>
        <td data-label="Tiêu đề">${esc(row.tieu_de)}</td>
        <td data-label="Người gửi">${esc(senderName)}<small class="block break-all">${esc(row.email || '')}</small>${accountNote ? `<small class="block break-all">${esc(accountNote)}</small>` : ''}</td>
        <td data-label="Ngày giờ gửi">${esc(HeritageAdminTime.format(row.created_at))}</td>
        <td data-label="Trạng thái">${esc(stateLabels[row.trang_thai] || row.trang_thai)}</td>
        <td data-label="Email phản hồi">${formatMailBadge(row.thong_bao_trang_thai, row.thong_bao_ket_qua, false)}</td>
        <td data-label="Thao tác"><button type="button" data-contribution-open="${Number(row.id)}" class="admin-secondary">Xem chi tiết</button></td>
      </tr>`;
    }).join('') : '<tr><td colspan="6">Chưa có đóng góp phù hợp.</td></tr>';
    $('contribution-list-status').textContent = '';
  }

  async function loadNotifications() {
    const result = await HeritageAPI.apiGet('/dong-gop/', { action: 'notifications', page: notifPage, per_page: 20, ...Object.fromEntries(new FormData(notifFilter)) });
    if (!result.success) { $('notification-list-status').textContent = result.error || 'Không tải được lịch sử thông báo.'; return; }
    notifLast = result.pagination.last_page;
    $('notification-prev').disabled = notifPage <= 1;
    $('notification-next').disabled = notifPage >= notifLast;
    $('notification-page').textContent = `Trang ${notifPage}/${notifLast} · ${result.pagination.total} thông báo`;
    notifRows.innerHTML = result.data.length ? result.data.map(item => {
      const id = Number(item.id);
      const timeText = item.thoi_gian_gui_thanh_cong
        ? `Gửi xong: ${HeritageAdminTime.format(item.thoi_gian_gui_thanh_cong)}`
        : `Thử gần nhất: ${HeritageAdminTime.format(item.lan_thu_cuoi || item.created_at)}`;
      return `<tr>
        <td data-label="Đóng góp"><strong>#${Number(item.dong_gop_id_goc)}</strong> ${esc(item.tieu_de_dong_gop)}${item.da_xoa_dong_gop ? '<small class="block contrib-deleted-tag">Đã xóa bản ghi đóng góp</small>' : ''}</td>
        <td data-label="Gmail nhận" class="break-all">${esc(item.email_nhan)}${item.ho_ten_nguoi_gui ? `<small class="block">${esc(item.ho_ten_nguoi_gui)}</small>` : ''}</td>
        <td data-label="Kết quả">${esc(resultLabels[item.loai_ket_qua] || item.loai_ket_qua)}</td>
        <td data-label="Trạng thái gửi">${renderNotificationStatusCell(item)}</td>
        <td data-label="Lần thử & thời gian">Lần thử: ${Number(item.so_lan_thu)}<small class="block">${esc(timeText)}</small>${item.admin_ho_ten ? `<small class="block">Quản trị: ${esc(item.admin_ho_ten)}</small>` : ''}</td>
        <td data-label="Thao tác">${item.co_the_gui_lai ? `<button type="button" class="admin-secondary" data-resend-notification="${id}" ${resendingIds.has(id) ? 'disabled' : ''}>${resendingIds.has(id) ? 'Đang gửi lại…' : 'Gửi lại email'}</button>` : '<span class="contrib-no-action">—</span>'}</td>
      </tr>`;
    }).join('') : '<tr><td colspan="6">Chưa có thông báo phản hồi nào.</td></tr>';
  }

  async function open(id) {
    const result = await HeritageAPI.apiGet('/dong-gop/', { id });
    if (!result.success) { $('contribution-list-status').textContent = result.error; return; }
    current = result.data;
    $('contribution-detail').hidden = false;
    $('contribution-detail-title').textContent = current.tieu_de;
    const accountDisplay = current.nguoi_dung_id
      ? `${current.tai_khoan_ho_ten || 'Thành viên'} (${current.tai_khoan_email || ('ID #' + current.nguoi_dung_id)})`
      : 'Không có (dữ liệu cũ)';
    const fields = [
      ['Họ tên', current.ho_ten || 'Không cung cấp'],
      ['Gmail nhận kết quả', current.email || 'Không cung cấp'],
      ['Tài khoản gửi', accountDisplay],
      ['Ngày giờ gửi', HeritageAdminTime.format(current.created_at)],
      ['Trạng thái', stateLabels[current.trang_thai] || current.trang_thai],
      ['Nguồn tham khảo', current.nguon_url || 'Không cung cấp'],
    ];
    $('contribution-metadata').innerHTML = fields.map(([k, v]) => `<dt class="font-semibold mt-3">${esc(k)}</dt><dd class="break-all">${esc(v)}</dd>`).join('');
    $('contribution-content').textContent = current.noi_dung;
    $('contribution-detail-status').textContent = '';
    if (noteInput) noteInput.value = '';
    if (deleteSendMailCheckbox) deleteSendMailCheckbox.checked = false;
    const images = Array.isArray(current.images) ? current.images : [];
    $('contribution-image-section').hidden = !images.length;
    $('contribution-image-source').textContent = current.nguon_anh ? 'Nguồn ảnh / người chụp: ' + current.nguon_anh : '';
    $('contribution-admin-images').innerHTML = images.map(image => `<figure><button type="button" data-contribution-image="${Number(image.id)}" aria-label="Xem lớn ${esc(image.ten_file_goc)}"><img src="../api/dong-gop/?action=image&amp;image_id=${Number(image.id)}" alt="${esc(image.ten_file_goc)}" loading="lazy"></button><figcaption>${esc(image.ten_file_goc)} · ${Number(image.chieu_rong)} × ${Number(image.chieu_cao)} px</figcaption></figure>`).join('');
    renderDetailNotifications(current.notifications || []);
    syncActionButtons();
  }

  async function mutate(endpoint, method, body) {
    const guard = await HeritageAPI.apiGet('/auth/delete-csrf.php');
    if (!guard.success) return guard;
    return HeritageAPI.apiFetch(endpoint, { method, headers: { 'X-CSRF-Token': guard.csrf_token }, body });
  }

  async function resendNotification(notificationId) {
    if (!notificationId || resendingIds.has(notificationId)) return;
    resendingIds.add(notificationId);
    document.querySelectorAll(`[data-resend-notification="${notificationId}"]`).forEach(btn => { btn.disabled = true; btn.textContent = 'Đang gửi lại…'; });
    $('notification-list-status').textContent = 'Đang gửi lại email phản hồi…';
    try {
      const result = await mutate(`/dong-gop/?action=resend-notification&notification_id=${notificationId}`, 'POST', { notification_id: notificationId });
      $('notification-list-status').textContent = result.message || result.error || 'Không thể gửi lại email.';
      if (current) $('contribution-detail-status').textContent = result.message || result.error || '';
      await loadNotifications();
      await load();
      if (current) await open(current.id);
    } finally {
      resendingIds.delete(notificationId);
    }
  }

  filter.addEventListener('submit', event => { event.preventDefault(); page = 1; load(); });
  $('contribution-prev').addEventListener('click', () => { if (page > 1) { page--; load(); } });
  $('contribution-next').addEventListener('click', () => { if (page < last) { page++; load(); } });
  rows.addEventListener('click', event => { const button = event.target.closest('[data-contribution-open]'); if (button) open(Number(button.dataset.contributionOpen)); });

  notifFilter.addEventListener('submit', event => { event.preventDefault(); notifPage = 1; loadNotifications(); });
  $('notification-prev').addEventListener('click', () => { if (notifPage > 1) { notifPage--; loadNotifications(); } });
  $('notification-next').addEventListener('click', () => { if (notifPage < notifLast) { notifPage++; loadNotifications(); } });

  document.addEventListener('click', event => {
    const btn = event.target.closest('[data-resend-notification]');
    if (btn) resendNotification(Number(btn.dataset.resendNotification));
  });

  markViewedBtn.addEventListener('click', async () => {
    if (!current || actionBusy) return;
    actionBusy = true; syncActionButtons();
    $('contribution-detail-status').textContent = 'Đang cập nhật trạng thái…';
    try {
      const result = await mutate(`/dong-gop/?id=${current.id}`, 'PUT', { trang_thai: 'da_xem' });
      if (result.success) { await open(current.id); await load(); }
      $('contribution-detail-status').textContent = result.message || result.error;
    } finally { actionBusy = false; syncActionButtons(); }
  });

  approveBtn.addEventListener('click', async () => {
    if (!current || actionBusy) return;
    if (!confirm(`Duyệt đóng góp “${current.tieu_de}”? Hệ thống sẽ ghi nhận đã duyệt (không tự công bố lên kho tư liệu) và gửi email thông báo kết quả tới ${current.email || 'người gửi'}.`)) return;
    actionBusy = true; syncActionButtons();
    $('contribution-detail-status').textContent = 'Đang duyệt đóng góp và gửi email thông báo…';
    try {
      const ghiChu = noteInput ? noteInput.value.trim() : '';
      const result = await mutate(`/dong-gop/?id=${current.id}`, 'PUT', { trang_thai: 'da_duyet', ghi_chu: ghiChu });
      if (result.success) {
        await open(current.id);
        await load();
        await loadNotifications();
      }
      $('contribution-detail-status').textContent = result.message || result.error;
    } finally { actionBusy = false; syncActionButtons(); }
  });

  deleteBtn.addEventListener('click', async () => {
    if (!current || actionBusy) return;
    const wasApproved = Boolean(current.da_tung_duyet);
    const sendDeleteEmail = wasApproved ? Boolean(deleteSendMailCheckbox && deleteSendMailCheckbox.checked) : true;
    const mailPrompt = sendDeleteEmail
      ? `Hệ thống sẽ gửi email thông báo “đã xóa” tới ${current.email || 'người gửi'}.`
      : 'Do đóng góp đã được duyệt trước đó và bạn chưa tích chọn gửi email xóa, hệ thống sẽ KHÔNG gửi email “đã xóa”.';
    if (!confirm(`Xóa đóng góp “${current.tieu_de}”?\n\nBản ghi đóng góp, thông tin liên hệ và ảnh đính kèm tương ứng sẽ bị xóa vĩnh viễn (tệp còn được nơi khác dùng sẽ được giữ).\n${mailPrompt}`)) return;
    actionBusy = true; syncActionButtons();
    $('contribution-detail-status').textContent = 'Đang xóa đóng góp…';
    try {
      const ghiChu = noteInput ? noteInput.value.trim() : '';
      const result = await mutate(`/dong-gop/?id=${current.id}`, 'DELETE', { ghi_chu: ghiChu, gui_email_xoa: sendDeleteEmail });
      if (result.success) {
        current = null;
        $('contribution-detail').hidden = true;
        await load();
        await loadNotifications();
        $('contribution-list-status').textContent = result.message || 'Đã xóa đóng góp.';
      } else {
        $('contribution-detail-status').textContent = result.error || result.message || 'Không thể xóa đóng góp.';
      }
    } finally { actionBusy = false; syncActionButtons(); }
  });

  const viewer = document.createElement('dialog');
  viewer.className = 'contribution-image-dialog';
  viewer.setAttribute('aria-label', 'Xem lớn ảnh đóng góp');
  viewer.innerHTML = '<button type="button" class="image-close" autofocus>Đóng ảnh ×</button><img alt=""><p></p>';
  document.body.append(viewer);
  viewer.querySelector('button').addEventListener('click', () => viewer.close());
  viewer.addEventListener('close', () => viewer.querySelector('img').removeAttribute('src'));
  $('contribution-admin-images').addEventListener('click', event => {
    const button = event.target.closest('[data-contribution-image]');
    if (!button) return;
    const image = current?.images?.find(x => Number(x.id) === Number(button.dataset.contributionImage));
    if (!image) return;
    viewer.querySelector('img').src = '../api/dong-gop/?action=image&image_id=' + Number(image.id);
    viewer.querySelector('img').alt = image.ten_file_goc;
    viewer.querySelector('p').textContent = image.ten_file_goc;
    viewer.showModal();
  });

  load();
  loadNotifications();
})();
