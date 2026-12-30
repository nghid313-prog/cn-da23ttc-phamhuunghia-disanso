(function () {
  'use strict';
  const filter = document.getElementById('ethnic-filter');
  const form = document.getElementById('ethnic-form');
  const rows = document.getElementById('ethnic-rows');
  const listStatus = document.getElementById('ethnic-list-status');
  const formStatus = document.getElementById('ethnic-form-status');
  const saveButton = document.getElementById('ethnic-save');
  const cancelButton = document.getElementById('ethnic-cancel');
  const pageInfo = document.getElementById('ethnic-page-info');
  const prevButton = document.getElementById('ethnic-prev');
  const nextButton = document.getElementById('ethnic-next');
  const imageForm = document.getElementById('ethnic-image-form');
  const imageButton = document.getElementById('ethnic-image-upload');
  const imageStatus = document.getElementById('ethnic-image-status');
  const imagePreview = document.getElementById('ethnic-image-preview');
  const imageEmpty = document.getElementById('ethnic-image-empty');
  const names = ['ma_dan_toc', 'ten_dan_toc', 'nhom_ngu_he', 'dia_ban_cu_tru',
    'ten_goi_khac', 'dan_so_uoc_tinh', 'thu_tu', 'trang_thai', 'anh_dai_dien', 'dac_diem_van_hoa'];
  const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, ch => ({
    '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;'
  }[ch]));
  let currentId = 0;
  let page = 1;
  let lastPage = 1;
  let objectUrl = '';
  let imageDirty = false;
  let imageUploading = false;

  function showStatus(element, message, error = false) {
    element.textContent = message;
    element.className = error ? 'text-red-700 text-sm' : 'text-green-700 text-sm';
  }
  function showImagePreview(value, temporary = false) {
    if (objectUrl) { URL.revokeObjectURL(objectUrl); objectUrl = ''; }
    let url = String(value || '').trim();
    if (temporary) objectUrl = url;
    else url = HeritageAPI.resolveImageUrl(url);
    if (!url) {
      imagePreview.removeAttribute('src');
      imagePreview.classList.add('hidden');
      imageEmpty.textContent = 'Chưa có ảnh đại diện.';
      imageEmpty.classList.remove('hidden');
      return;
    }
    imagePreview.onload = () => { imagePreview.classList.remove('hidden'); imageEmpty.classList.add('hidden'); };
    imagePreview.onerror = () => {
      imagePreview.classList.add('hidden');
      imageEmpty.textContent = 'Không thể mở ảnh xem trước. Kiểm tra đường dẫn hoặc tệp.';
      imageEmpty.classList.remove('hidden');
    };
    imagePreview.src = url;
  }
  function updateImageAvailability() { imageButton.disabled = !currentId; }
  function resetEditor() {
    currentId = 0;
    imageDirty = false;
    form.reset();
    form.elements.thu_tu.value = '0';
    form.elements.trang_thai.value = '1';
    document.getElementById('ethnic-form-heading').textContent = 'Thêm dân tộc';
    saveButton.textContent = 'Thêm dân tộc';
    cancelButton.classList.add('hidden');
    showStatus(formStatus, '');
    imageForm.reset();
    showImagePreview('');
    showStatus(imageStatus, currentId ? '' : 'Lưu dân tộc trước khi tải ảnh.');
    updateImageAvailability();
  }
  function values() {
    const body = {};
    for (const name of names) {
      if (name === 'anh_dai_dien' && currentId && !imageDirty) continue;
      body[name] = form.elements[name].value.trim();
    }
    return body;
  }
  async function loadList() {
    showStatus(listStatus, 'Đang tải danh mục...');
    rows.innerHTML = '<tr><td colspan="7">Đang tải danh mục...</td></tr>';
    try {
      const response = await HeritageAPI.apiGet('/dan-toc/', {
        q: filter.elements.q.value.trim(), trang_thai: filter.elements.trang_thai.value,
        page, per_page: 20, admin_order: 'created'
      });
      if (!response.success || !Array.isArray(response.data)) {
        showStatus(listStatus, response.error || 'Không thể tải danh mục dân tộc.', true);
        rows.innerHTML = '<tr><td colspan="7">Không thể tải danh mục.</td></tr>';
        return;
      }
      const pagination = response.pagination || {};
      lastPage = Math.max(1, Number(pagination.last_page) || 1);
      pageInfo.textContent = `${Number(pagination.total) || 0} dân tộc · Trang ${page}/${lastPage}`;
      prevButton.disabled = page <= 1;
      nextButton.disabled = page >= lastPage;
      rows.innerHTML = response.data.length ? response.data.map(item => {
        const id = Number(item.id);
        const refs = Number(item.so_luong_tham_chieu) || 0;
        const active = Number(item.trang_thai) === 1;
        return `<tr><td data-label="Mã">${escapeHtml(item.ma_dan_toc)}</td>
          <td data-label="Tên">${escapeHtml(item.ten_dan_toc)}</td>
          <td data-label="Ngữ hệ / địa bàn">${escapeHtml(item.nhom_ngu_he)}<small class="block">${escapeHtml(item.dia_ban_cu_tru)}</small></td>
          <td data-label="Tư liệu tham chiếu">${refs}</td>
          <td data-label="Trạng thái"><span class="admin-pill ${active ? 'admin-state-active' : 'admin-state-locked'}">${active ? 'Đang hiển thị' : 'Đã ẩn'}</span></td>
          <td data-label="Ngày giờ tạo">${escapeHtml(HeritageAdminTime.format(item.created_at))}</td><td data-label="Thao tác"><div class="admin-row-actions"><button type="button" data-edit="${id}">Sửa</button><button type="button" class="admin-row-delete" data-delete="${id}" ${refs ? 'disabled title="Cần chuyển hoặc xóa tư liệu tham chiếu trước (kể cả bản nháp)"' : ''}>Xóa</button>${active ? `<button type="button" class="admin-row-delete" data-hide="${id}" ${refs ? 'disabled title="Dân tộc đang được tư liệu tham chiếu"' : ''}>Ẩn</button>` : ''}</div></td></tr>`;
      }).join('') : '<tr><td colspan="7">Không tìm thấy dân tộc phù hợp.</td></tr>';
      showStatus(listStatus, '');
    } catch (_) {
      showStatus(listStatus, 'Không thể kết nối API dân tộc.', true);
      rows.innerHTML = '<tr><td colspan="7">Không thể tải danh mục.</td></tr>';
    }
  }
  async function openEditor(id) {
    showStatus(formStatus, 'Đang tải thông tin dân tộc...');
    const response = await HeritageAPI.apiGet('/dan-toc/', {id});
    if (!response.success || !response.data) {
      showStatus(formStatus, response.error || 'Không tìm thấy dân tộc.', true);
      return;
    }
    currentId = id;
    imageDirty = false;
    for (const name of names) form.elements[name].value = response.data[name] ?? '';
    imageForm.reset();
    showImagePreview(response.data.anh_dai_dien);
    showStatus(imageStatus, '');
    updateImageAvailability();
    document.getElementById('ethnic-form-heading').textContent = `Sửa: ${response.data.ten_dan_toc}`;
    saveButton.textContent = 'Lưu thay đổi';
    cancelButton.classList.remove('hidden');
    showStatus(formStatus, '');
    document.getElementById('ethnic-editor').scrollIntoView({behavior:'smooth', block:'start'});
  }
  async function save(event) {
    event.preventDefault();
    if (imageUploading) { showStatus(formStatus, 'Đợi tải ảnh hoàn tất trước khi lưu.', true); return; }
    saveButton.disabled = true;
    imageButton.disabled = true;
    saveButton.textContent = 'Đang lưu...';
    showStatus(formStatus, 'Đang lưu dân tộc...');
    try {
      const body = values();
      const response = currentId
        ? await HeritageAPI.apiPut(`/dan-toc/?id=${currentId}`, body)
        : await HeritageAPI.apiPost('/dan-toc/', body);
      if (!response.success) {
        showStatus(formStatus, response.error || 'Không thể lưu dân tộc.', true);
        return;
      }
      if (!currentId) { currentId = Number(response.id); page = 1; }
      updateImageAvailability();
      imageDirty = false;
      showImagePreview(form.elements.anh_dai_dien.value);
      document.getElementById('ethnic-form-heading').textContent = `Sửa: ${body.ten_dan_toc}`;
      cancelButton.classList.remove('hidden');
      showStatus(formStatus, response.message || 'Đã lưu dân tộc.');
      await loadList();
    } catch (_) {
      showStatus(formStatus, 'Không thể kết nối máy chủ. Vui lòng thử lại.', true);
    } finally {
      saveButton.disabled = false;
      updateImageAvailability();
      saveButton.textContent = currentId ? 'Lưu thay đổi' : 'Thêm dân tộc';
    }
  }
  async function uploadImage(event) {
    event.preventDefault();
    if (saveButton.disabled) { showStatus(imageStatus, 'Đợi lưu hồ sơ hoàn tất trước khi tải ảnh.', true); return; }
    if (!currentId) { showStatus(imageStatus, 'Lưu dân tộc trước khi tải ảnh.', true); return; }
    const file = imageForm.elements.image.files[0];
    if (!file) { showStatus(imageStatus, 'Vui lòng chọn ảnh JPEG, PNG hoặc WebP.', true); return; }
    if (!/\.(?:jpe?g|png|webp)$/i.test(file.name)) {
      showStatus(imageStatus, 'Chỉ hỗ trợ JPEG, PNG hoặc WebP.', true); return;
    }
    if (!file.size || file.size > 10 * 1024 * 1024) {
      showStatus(imageStatus, 'Ảnh phải nhỏ hơn hoặc bằng 10 MB.', true); return;
    }
    imageUploading = true;
    imageButton.disabled = true;
    saveButton.disabled = true;
    imageButton.textContent = 'Đang tải ảnh...';
    showStatus(imageStatus, 'Đang tải ảnh và lưu vào hồ sơ...');
    try {
      const response = await HeritageAPI.apiPost(`/dan-toc/?action=upload-image&id=${currentId}`, new FormData(imageForm), true);
      if (!response.success || !response.anh_dai_dien) {
        showStatus(imageStatus, response.error || response.message || 'Không thể tải ảnh lên.', true);
        return;
      }
      form.elements.anh_dai_dien.value = response.anh_dai_dien;
      imageDirty = false;
      imageForm.reset();
      showImagePreview(response.anh_dai_dien);
      showStatus(imageStatus, 'Đã tải và lưu ảnh đại diện. Tải lại trang để kiểm tra ảnh đã lưu.');
    } catch (_) {
      showStatus(imageStatus, 'Không thể kết nối máy chủ. Vui lòng thử lại.', true);
    } finally {
      imageUploading = false;
      saveButton.disabled = false;
      imageButton.textContent = 'Tải ảnh lên';
      updateImageAvailability();
    }
  }
  async function deleteRecord(id) {
    const row = await HeritageAPI.apiGet('/dan-toc/', {id});
    if (!row.success) { showStatus(listStatus, row.error || 'Không thể tải bản ghi.', true); return; }
    if (Number(row.data.so_luong_tham_chieu) > 0) { showStatus(listStatus, 'Cần chuyển hoặc xóa tư liệu tham chiếu trước, kể cả bản nháp.', true); return; }
    if (!confirm(`Xóa vĩnh viễn dân tộc “${row.data.ten_dan_toc}”? Bản ghi sẽ bị xóa khỏi danh mục và không thể khôi phục bằng nút Ẩn. Ảnh trong kho tệp được giữ lại.`)) return;
    const response = await HeritageAPI.apiDelete(`/dan-toc/?id=${id}`);
    if (!response.success) { showStatus(listStatus, response.error || 'Không thể xóa.', true); return; }
    if (currentId === id) resetEditor();
    await loadList(); showStatus(listStatus, response.message);
  }
  async function hide(id) {
    if (!confirm('Ẩn dân tộc này khỏi danh mục công khai?')) return;
    showStatus(listStatus, 'Đang kiểm tra và ẩn dân tộc...');
    const response = await HeritageAPI.apiPut(`/dan-toc/?id=${id}`, {trang_thai:0});
    if (!response.success) {
      showStatus(listStatus, response.error || 'Không thể ẩn dân tộc.', true);
      return;
    }
    if (currentId === id) resetEditor();
    await loadList();
    showStatus(listStatus, response.message || 'Đã ẩn dân tộc.');
  }

  filter.addEventListener('submit', event => { event.preventDefault(); page = 1; loadList(); });
  form.addEventListener('submit', save);
  imageForm.addEventListener('submit', uploadImage);
  imageForm.elements.image.addEventListener('change', () => {
    const file = imageForm.elements.image.files[0];
    if (file) {
      showImagePreview(URL.createObjectURL(file), true);
      showStatus(imageStatus, 'Đây là ảnh xem trước; bấm “Tải ảnh lên” để lưu.');
    }
  });
  form.elements.anh_dai_dien.addEventListener('change', () => {
    imageDirty = true;
    showImagePreview(form.elements.anh_dai_dien.value);
    showStatus(imageStatus, 'Đường dẫn mới chỉ là xem trước; bấm “Lưu thay đổi” để lưu URL.');
  });
  imageForm.elements.image.addEventListener('invalid', () => showStatus(imageStatus, 'Vui lòng chọn ảnh cần tải lên.', true));
  form.addEventListener('invalid', () => showStatus(formStatus, 'Vui lòng kiểm tra các trường bắt buộc và định dạng trước khi lưu.', true), true);
  rows.addEventListener('click', event => {
    const deleteButton = event.target.closest('[data-delete]');
    if (deleteButton && !deleteButton.disabled) deleteRecord(Number(deleteButton.dataset.delete));
    const editButton = event.target.closest('[data-edit]');
    const hideButton = event.target.closest('[data-hide]');
    if (editButton) openEditor(Number(editButton.dataset.edit));
    if (hideButton && !hideButton.disabled) hide(Number(hideButton.dataset.hide));
  });
  document.getElementById('ethnic-new').addEventListener('click', () => { resetEditor(); document.getElementById('ethnic-editor').scrollIntoView({behavior:'smooth'}); });
  cancelButton.addEventListener('click', resetEditor);
  prevButton.addEventListener('click', () => { if (page > 1) { page--; loadList(); } });
  nextButton.addEventListener('click', () => { if (page < lastPage) { page++; loadList(); } });
  loadList();
})();
