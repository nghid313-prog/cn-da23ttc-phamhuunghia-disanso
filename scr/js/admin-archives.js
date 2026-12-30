(function () {
  'use strict';
  const form = document.getElementById('heritage-entry-form');
  const fileForm = document.getElementById('file-form');
  const imageForm = document.getElementById('main-image-form');
  const videoForm = document.getElementById('video-form');
  const narrationForm = document.getElementById('narration-form');
  const narrationStatus = document.getElementById('narration-upload-status');
  const narrationFiles = document.getElementById('narration-files');
  const videoStatus = document.getElementById('video-upload-status');
  const imagePreview = document.getElementById('main-image-preview');
  const imageEmpty = document.getElementById('main-image-empty');
  const imageStatus = document.getElementById('main-image-status');
  const status = document.getElementById('admin-status');
  const actionStatus = document.getElementById('archive-action-status');
  const saveButton = document.getElementById('save-archive');
  const publishButton = document.getElementById('publish-archive');
  const uploadStatus = document.getElementById('file-upload-status');
  const fields = ['dc_title','dc_creator','dc_contributor','dc_publisher','dc_date','dc_format',
    'dc_identifier','dc_language','dc_coverage_spatial','dc_rights','dc_subject','dc_source',
    'dc_description','gioi_thieu_en','ten_tu_lieu_en','dc_type','dc_relation','toa_do_gps','thiet_bi_so_hoa','don_vi_luu_tru_goc',
    'trich_loi_nghe_nhan','y_nghia_nghe_thuat','anh_chinh','audio_preview'];
  const linkedVideoList = document.getElementById('linked-video-list');
  let linkedVideos = [];
  let currentId = null;
  let temporaryImageUrl = null;
  let imageDirty = false;
  let imageUploading = false;
  let audioDirty = false;
  let fileUploading = false;
  let narrationUploading = false;
  let saving = false;
  const esc = value => String(value ?? '').replace(/[&<>"']/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));
  const tell = (message, error=false) => { status.textContent = message; status.className = error ? 'text-red-700' : 'text-green-700'; };
  const tellAction = (message, error=false) => {
    actionStatus.textContent = message;
    actionStatus.className = `w-full text-sm min-h-[1.25rem] ${error ? 'text-red-700' : 'text-green-700'}`;
  };
  const setActionBusy = (button, busy, busyLabel) => {
    saveButton.disabled = busy;
    publishButton.disabled = busy;
    for (const actionButton of [saveButton, publishButton]) {
      actionButton.classList.toggle('opacity-60', busy);
      actionButton.classList.toggle('cursor-wait', busy);
    }
    button.textContent = busy ? busyLabel : (button === saveButton ? 'Lưu hồ sơ' : 'Xuất bản');
  };
  const tellUpload = (message, error=false) => {
    uploadStatus.textContent = message;
    uploadStatus.className = `mt-3 text-sm min-h-[1.25rem] ${error ? 'text-red-700' : 'text-green-700'}`;
  };
  const tellImage = (message, error=false) => {
    imageStatus.textContent = message;
    imageStatus.className = `mt-3 text-sm min-h-[1.25rem] ${error ? 'text-red-700' : 'text-green-700'}`;
  };
  const tellVideo = (message, error=false) => {
    videoStatus.textContent = message;
    videoStatus.className = `mt-3 text-sm min-h-[1.25rem] ${error ? 'text-red-700' : 'text-green-700'}`;
  };
  const tellNarration = (message, error=false) => {
    narrationStatus.textContent = message;
    narrationStatus.className = `mt-3 text-sm min-h-[1.25rem] ${error ? 'text-red-700' : 'text-green-700'}`;
  };
  function showMainImage(value, temporary=false) {
    if (temporaryImageUrl && temporaryImageUrl !== value) URL.revokeObjectURL(temporaryImageUrl);
    temporaryImageUrl = temporary ? value : null;
    const url = temporary ? String(value || '').trim() : HeritageAPI.resolveImageUrl(value);
    const valid = Boolean(url);
    imagePreview.classList.toggle('hidden', !valid);
    imageEmpty.classList.toggle('hidden', valid);
    imagePreview.removeAttribute('src');
    imagePreview.onerror = () => {
      imagePreview.classList.add('hidden');
      imageEmpty.textContent = 'Không thể mở ảnh xem trước. Kiểm tra đường dẫn hoặc tệp.';
      imageEmpty.classList.remove('hidden');
    };
    if (valid) imageEmpty.textContent = 'Chưa có ảnh chính.';
    if (valid) imagePreview.src = url;
  }

  function readLinkedVideos() {
    return [...linkedVideoList.querySelectorAll('[data-linked-video]')].map((row, index) => {
      const item = {...(linkedVideos[index] || {})};
      for (const key of ['url','title','source','published_date','caption']) item[key] = row.querySelector(`[data-video-field="${key}"]`).value.trim();
      item.published_date = item.published_date || null;
      return item;
    });
  }
  function renderLinkedVideos() {
    linkedVideoList.innerHTML = linkedVideos.length ? linkedVideos.map((v, index) => `<fieldset data-linked-video class="border rounded-lg p-4 bg-white min-w-0">
      <legend class="text-sm font-semibold px-1">Video ${index + 1}</legend><div class="grid sm:grid-cols-2 gap-3">
      <label class="sm:col-span-2 flex flex-col gap-1 text-sm">URL video HTTPS<input type="url" data-video-field="url" required maxlength="2048" class="border rounded-lg p-2 w-full min-w-0" value="${esc(v.url)}" placeholder="https://..."></label>
      <label class="flex flex-col gap-1 text-sm">Tiêu đề (nếu biết)<input data-video-field="title" maxlength="255" class="border rounded-lg p-2 w-full min-w-0" value="${esc(v.title)}"></label>
      <label class="flex flex-col gap-1 text-sm">Nguồn / tài khoản đăng (nếu biết)<input data-video-field="source" maxlength="255" class="border rounded-lg p-2 w-full min-w-0" value="${esc(v.source)}"></label>
      <label class="flex flex-col gap-1 text-sm">Ngày đăng (không bắt buộc)<input type="date" data-video-field="published_date" class="border rounded-lg p-2 w-full min-w-0" value="${esc(v.published_date)}"></label>
      <label class="sm:col-span-2 flex flex-col gap-1 text-sm">Chú thích<textarea data-video-field="caption" maxlength="2000" rows="2" class="border rounded-lg p-2 w-full min-w-0">${esc(v.caption)}</textarea></label>
      </div><button type="button" data-remove-linked-video="${index}" class="text-red-700 underline mt-3">Xóa liên kết video ${index + 1}</button></fieldset>`).join('') : '<p class="text-sm text-gray-600">Chưa có video liên kết.</p>';
  }
  document.addEventListener('DOMContentLoaded', async () => {
    const [ethnic, topics] = await Promise.all([
      HeritageAPI.apiGet('/dan-toc/', {per_page:100}), HeritageAPI.apiGet('/chu-de/')
    ]);
    if (ethnic.success) form.elements.ethnic_group.innerHTML = '<option value="">Chọn dân tộc</option>' + ethnic.data.map(x => `<option value="${Number(x.id)}">${esc(x.ten_dan_toc)}</option>`).join('');
    if (topics.success) form.elements.heritage_theme.innerHTML = '<option value="">Chọn chủ đề</option>' + topics.data.map(x => `<option value="${Number(x.id)}">${esc(x.ten_chu_de)}</option>`).join('');
    renderLinkedVideos();
    document.getElementById('add-linked-video').addEventListener('click', () => {
      linkedVideos = readLinkedVideos();
      if (linkedVideos.length >= 20) { tellAction('Tối đa 20 video liên kết trong một tư liệu.', true); return; }
      linkedVideos.push({url:'',title:'',source:'',published_date:null,caption:''}); renderLinkedVideos();
      linkedVideoList.querySelector('fieldset:last-child input').focus();
    });
    linkedVideoList.addEventListener('click', e => {
      const button = e.target.closest('[data-remove-linked-video]');
      if (!button) return;
      linkedVideos = readLinkedVideos(); linkedVideos.splice(Number(button.dataset.removeLinkedVideo),1); renderLinkedVideos();
      tellAction('Đã gỡ liên kết khỏi biểu mẫu. Bấm “Lưu hồ sơ” để lưu.');
    });
    form.addEventListener('submit', save);
    form.addEventListener('invalid', () => tellAction('Vui lòng điền các trường bắt buộc trước khi lưu hồ sơ.', true), true);
    fileForm.addEventListener('submit', upload);
    imageForm.addEventListener('submit', uploadMainImage);
    videoForm.addEventListener('submit', uploadVideo);
    narrationForm.addEventListener('submit', uploadNarration);
    narrationForm.elements.file.addEventListener('invalid', () => tellNarration('Vui lòng chọn MP3 giọng đọc.', true));
    videoForm.elements.file.addEventListener('invalid', () => tellVideo('Vui lòng chọn video MP4 cần tải lên.', true));
    imageForm.elements.file.addEventListener('invalid', () => tellImage('Vui lòng chọn ảnh cần tải lên.', true));
    imageForm.elements.file.addEventListener('change', () => {
      const file = imageForm.elements.file.files[0];
      if (file) {
        showMainImage(URL.createObjectURL(file), true);
        tellImage('Đây là ảnh xem trước; bấm “Tải ảnh chính” để lưu vào hồ sơ.');
      }
    });
    form.elements.anh_chinh.addEventListener('change', () => {
      imageDirty = true;
      showMainImage(form.elements.anh_chinh.value);
    });
    form.elements.audio_preview.addEventListener('input', () => { audioDirty = true; });
    fileForm.elements.file.addEventListener('invalid', () => tellUpload('Vui lòng chọn tệp cần tải lên.', true));
    fileForm.elements.loai_file.addEventListener('change', updateFileAccept);
    updateFileAccept();
    document.getElementById('clear-audio-preview').addEventListener('click', clearAudioPreview);
    document.getElementById('new-archive').addEventListener('click', reset);
    document.getElementById('publish-archive').addEventListener('click', publish);
    const unpublish=document.getElementById('unpublish-archive');unpublish.hidden=!HeritageAPI.hasRole('admin');
    unpublish.addEventListener('click',async()=>{
      if (!currentId || saving || window.HeritageGallery?.busy) return;
      if (!confirm('Chuyển tư liệu về nháp? QR giữ nguyên nhưng không còn mở công khai nội dung.')) return;
      const result=await HeritageAPI.apiPut(`/tu-lieu/?id=${currentId}`,{trang_thai:'nhap'});
      if (result.success) {document.getElementById('current-state').textContent='nhap';await loadList();}
      tellAction(result.message || result.error,!result.success);
    });
    document.getElementById('delete-archive').hidden = !HeritageAPI.hasRole('admin');
    document.getElementById('delete-archive').addEventListener('click', () => remove(currentId));
    document.getElementById('refresh-archives').addEventListener('click', loadList);
    await loadList();
    const id = Number(new URLSearchParams(location.search).get('id'));
    if (Number.isSafeInteger(id) && id > 0) await edit(id);
  });

  function values() {
    const body = {
      ten_tu_lieu: form.elements.item_name.value.trim(),
      ten_ban_dia: form.elements.item_native_name.value.trim(),
      dan_toc_id: Number(form.elements.ethnic_group.value),
      chu_de_id: Number(form.elements.heritage_theme.value),
      loai_dinh_dang: form.elements.media_type.value,
      cap_do_truy_cap: form.elements.access_tier.value,
    };
    body.qr_metadata_en = Object.fromEntries(['ten_ban_dia','ten_chu_de','dc_creator','dc_date','dc_coverage_spatial']
      .map(name => [name, form.elements['qr_en_' + name].value.trim()]));
    for (const name of fields) {
      if (name === 'anh_chinh' && currentId && !imageDirty) continue;
      if (name === 'audio_preview' && currentId && !audioDirty) continue;
      body[name] = form.elements[name].value.trim();
    }
    body.video_lien_ket = readLinkedVideos();
    return body;
  }
  async function save(event, publishNow = false) {
    event?.preventDefault();
    if (window.HeritageGallery?.busy || imageUploading || fileUploading || narrationUploading) { tellAction('Đợi tải tệp hoàn tất trước khi lưu hồ sơ.', true); return; }
    if (!(await window.HeritageGallery.save())) { tellAction('Chưa lưu được ảnh phụ. Kiểm tra thông báo ở mục ảnh phụ.', true); return; }
    saving = true;
    imageForm.querySelector('button[type="submit"]').disabled = true;
    const body = values();
    if (publishNow) body.publish_now = true;
    setActionBusy(saveButton, true, 'Đang lưu...');
    tellAction('Đang lưu hồ sơ...');
    try {
      const result = currentId ? await HeritageAPI.apiPut(`/tu-lieu/?id=${currentId}`, body) : await HeritageAPI.apiPost('/tu-lieu/', body);
      if (!result.success) { tellAction(result.error || result.message || 'Không thể lưu tư liệu.', true); return; }
      if (!currentId) {
        currentId = Number(result.id);
        await window.HeritageGallery.select(currentId);
        document.getElementById('current-state').textContent = result.trang_thai || 'nhap';
        document.getElementById('current-id').textContent = result.ma_tiep_nhan || `ID ${currentId}`;
      }
      history.replaceState(null, '', `them-tu-lieu.php?id=${currentId}`);
      imageDirty = false;
      audioDirty = false;
      tellAction(result.message || 'Đã lưu hồ sơ.');
      showMainImage(form.elements.anh_chinh.value);
      await loadList(); await loadFiles();
    } catch (error) {
      tellAction('Không thể hoàn tất lưu hồ sơ. Vui lòng kiểm tra kết nối và thử lại.', true);
    } finally {
      saving = false;
      imageForm.querySelector('button[type="submit"]').disabled = false;
      setActionBusy(saveButton, false);
    }
  }
  async function edit(id) {
    if (window.HeritageGallery?.busy) { tellAction('Đợi tải ảnh phụ hoàn tất trước khi đổi hồ sơ.',true); return; }
    if (window.HeritageGallery?.dirty && !(await window.HeritageGallery.save())) return;
    const result = await HeritageAPI.apiGet('/tu-lieu/', {id});
    if (!result.success || !result.data) { tell(result.error || 'Không tìm thấy tư liệu.', true); return; }
    const item = result.data;
    currentId = id;
    imageDirty = false;
    audioDirty = false;
    form.elements.item_name.value = item.ten_tu_lieu || '';
    form.elements.item_native_name.value = item.ten_ban_dia || '';
    form.elements.ethnic_group.value = item.dan_toc_id;
    const topicSelect = form.elements.heritage_theme;
    topicSelect.querySelectorAll('[data-hidden-current-topic]').forEach(option => option.remove());
    if (![...topicSelect.options].some(option => Number(option.value) === Number(item.chu_de_id))) {
      const option = new Option(`${item.ten_chu_de || 'Chủ đề hiện tại'} (đã ẩn)`, String(item.chu_de_id));
      option.dataset.hiddenCurrentTopic = '1'; topicSelect.add(option);
    }
    form.elements.heritage_theme.value = item.chu_de_id;
    form.elements.media_type.value = item.loai_dinh_dang;
    form.elements.access_tier.value = item.cap_do_truy_cap;
    for (const name of fields) form.elements[name].value = item[name] || '';
    let englishMetadata = item.qr_metadata_en || {};
    if (typeof englishMetadata === 'string') {
      try { englishMetadata = JSON.parse(englishMetadata); } catch (_) { englishMetadata = {}; }
    }
    for (const name of ['ten_ban_dia','ten_chu_de','dc_creator','dc_date','dc_coverage_spatial'])
      form.elements['qr_en_' + name].value = englishMetadata[name] || '';
    linkedVideos = Array.isArray(item.video_lien_ket) ? item.video_lien_ket : []; renderLinkedVideos();
    imageForm.reset();
    showMainImage(item.anh_chinh);
    tellImage('');
    document.getElementById('current-id').textContent = item.ma_tiep_nhan;
    document.getElementById('current-state').textContent = item.trang_thai;
    history.replaceState(null, '', `them-tu-lieu.php?id=${id}`);
    tell('Đã mở hồ sơ để chỉnh sửa.');
    await window.HeritageGallery.select(currentId);
    await loadFiles();
  }
  function reset() {
    if (window.HeritageGallery?.busy) { tellAction('Đợi tải ảnh phụ hoàn tất trước khi đổi hồ sơ.',true); return; }
    if (window.HeritageGallery?.dirty && !confirm('Bỏ chú thích/thứ tự ảnh phụ chưa lưu? Ảnh đã tải vẫn được giữ.')) return;
    window.HeritageGallery.select(0);
    linkedVideos = []; renderLinkedVideos();
    document.getElementById('view-archive-qr').hidden = true;
    currentId = null; form.reset(); fileForm.reset(); imageForm.reset(); narrationForm.reset();
    imageDirty = false;
    audioDirty = false;
    showMainImage(''); tellImage('');
    tellAction('');
    updateFileAccept();
    document.getElementById('current-id').textContent = 'Hồ sơ mới';
    document.getElementById('current-state').textContent = 'Chưa lưu';
    document.getElementById('file-list').innerHTML = '<li>Lưu hồ sơ trước khi tải tệp.</li>';
    narrationFiles.textContent = 'Lưu hồ sơ trước khi tải giọng đọc.';
    tellNarration('');
    history.replaceState(null, '', 'them-tu-lieu.php'); tell('Đã tạo biểu mẫu mới.');
  }
  async function loadList() {
    const result = await HeritageAPI.apiGet('/tu-lieu/', {trang_thai:'all',per_page:50,admin_order:'created'});
    const list = document.getElementById('admin-archive-list');
    if (!result.success || !Array.isArray(result.data)) { list.textContent = result.error || 'Không thể tải tư liệu.'; return; }
    list.innerHTML = result.data.length ? result.data.map(item => `<tr class="border-b"><td data-label="Mã" class="p-2">${esc(item.ma_tiep_nhan)}</td><td data-label="Tên" class="p-2">${esc(item.ten_tu_lieu)}</td><td data-label="Trạng thái" class="p-2"><span class="admin-pill">${esc(item.trang_thai)}</span></td><td data-label="Ngày giờ tạo" class="p-2">${esc(HeritageAdminTime.format(item.created_at))}</td><td data-label="Thao tác" class="p-2"><button type="button" data-edit="${Number(item.id)}" class="text-[#7e2112] underline">Sửa</button> ${HeritageAPI.hasRole('admin') ? `<button type="button" data-delete="${Number(item.id)}" class="text-red-700 underline ml-2">Xóa</button>` : ''} <a class="text-[#7e2112] underline ml-2" href="../chi-tiet-tu-lieu.php?id=${Number(item.id)}">Xem</a></td></tr>`).join('') : '<tr><td colspan="5" class="p-3">Chưa có tư liệu.</td></tr>';
    list.querySelectorAll('[data-delete]').forEach(btn => btn.addEventListener('click', () => remove(Number(btn.dataset.delete))));
    list.querySelectorAll('[data-edit]').forEach(btn => btn.addEventListener('click', () => edit(Number(btn.dataset.edit))));
  }
  async function loadFiles() {
    const list = document.getElementById('file-list');
    if (!currentId) { list.innerHTML = '<li>Lưu hồ sơ trước khi tải tệp.</li>'; return; }
    const result = await HeritageAPI.apiGet('/tu-lieu/', {id:currentId});
    if (!result.success) { list.textContent = result.error || 'Không thể tải tệp.'; return; }
    const qrLink = document.getElementById('view-archive-qr');
    const qr = (result.data.qr_codes || []).find(q => !q.revoked_at && q.kieu_tem === 'tem_bao_tang');
    qrLink.hidden = !qr;
    if (qr) qrLink.href = '../tra-cuu-qr.php?token=' + encodeURIComponent(qr.ma_qr_token);
    else qrLink.removeAttribute('href');
    showNarrationFiles(result.data);
    form.elements.audio_preview.value = result.data.audio_preview || '';
    audioDirty = false;
    const files = result.data.tep_dinh_kem || [];
    list.innerHTML = files.length ? files.map(file => {
      const audioHref = file.loai_file === 'audio' ? HeritageAPI.resolveImageUrl(file.duong_dan_luu_tru) : '';
      return `<li class="flex justify-between gap-3 border-b py-2"><span class="min-w-0 break-all">${esc(file.ten_file_goc)} · ${esc(file.loai_file)}${Number(file.la_master_file) ? ' · Tệp gốc' : ''}<small class="block text-gray-500">${esc(file.duong_dan_luu_tru)}</small>${file.loai_file === 'video' ? `<a class="text-[#7e2112] underline" target="_blank" rel="noopener" href="../api/tu-lieu/?action=stream-video&fid=${Number(file.id)}">Xem video</a>` : ''}${audioHref ? `<a class="text-[#7e2112] underline" target="_blank" rel="noopener noreferrer" href="${esc(audioHref)}">Nghe tệp</a>` : ''}</span><button type="button" data-file="${Number(file.id)}" class="shrink-0 text-red-700 underline">Xóa tệp</button></li>`;
    }).join('') : '<li>Chưa có tệp đính kèm.</li>';
    list.querySelectorAll('[data-file]').forEach(btn => btn.addEventListener('click', async () => {
      if (!confirm('Xóa tệp này?')) return;
      const response = await HeritageAPI.apiDelete(`/tu-lieu/?action=del-file&fid=${Number(btn.dataset.file)}`);
      tellUpload(response.success ? 'Đã xóa tệp.' : (response.error || 'Không thể xóa tệp.'), !response.success);
      if (response.success) await loadFiles();
    }));
  }
  function showNarrationFiles(item) {
    const entries = [['vi', 'Tiếng Việt', item.thuyet_minh_vi], ['en', 'English', item.thuyet_minh_en]];
    narrationFiles.innerHTML = entries.map(([lang, label, path]) => path
      ? `<div class="border-t py-3"><strong>${label}</strong><audio controls preload="metadata" class="w-full max-w-lg mt-2" src="../api/tu-lieu/narration.php?id=${currentId}&amp;lang=${lang}"></audio><button type="button" data-remove-narration="${lang}" class="text-red-700 underline mt-2">Gỡ MP3 ${label}</button></div>`
      : `<p class="border-t py-3">${label}: chưa có MP3 giới thiệu.</p>`).join('');
    narrationFiles.querySelectorAll('[data-remove-narration]').forEach(button => button.addEventListener('click', async () => {
      if (!confirm('Gỡ MP3 giới thiệu ' + (button.dataset.removeNarration === 'vi' ? 'tiếng Việt' : 'tiếng Anh') + '?')) return;
      const lang = button.dataset.removeNarration;
      tellNarration('Đang gỡ MP3 giới thiệu...');
      const response = await HeritageAPI.apiDelete(`/tu-lieu/narration.php?id=${currentId}&lang=${lang}`);
      tellNarration(response.success ? 'Đã gỡ MP3 giới thiệu.' : (response.error || 'Không thể gỡ MP3.'), !response.success);
      if (response.success) await loadFiles();
    }));
  }
  async function uploadNarration(event) {
    event.preventDefault();
    if (!currentId) { tellNarration('Lưu hồ sơ trước khi tải giọng đọc.', true); return; }
    if (saving || imageUploading || fileUploading || narrationUploading) {
      tellNarration('Đợi thao tác hiện tại hoàn tất.', true); return;
    }
    const file = narrationForm.elements.file.files[0];
    if (!file || !/\.mp3$/i.test(file.name) || file.size < 1 || file.size > 20 * 1048576) {
      tellNarration('Chọn MP3 hợp lệ, tối đa 20 MB.', true); return;
    }
    const lang = narrationForm.elements.lang.value;
    if (!['vi', 'en'].includes(lang)) { tellNarration('Ngôn ngữ không hợp lệ.', true); return; }
    const button = narrationForm.querySelector('button[type="submit"]');
    const body = new FormData();
    body.set('file', file);
    narrationUploading = true;
    button.disabled = true;
    saveButton.disabled = true;
    publishButton.disabled = true;
    button.textContent = 'Đang tải MP3...';
    tellNarration('Đang tải giọng đọc ' + (lang === 'vi' ? 'tiếng Việt' : 'tiếng Anh') + '...');
    try {
      const response = await HeritageAPI.apiPost(`/tu-lieu/narration.php?id=${currentId}&lang=${lang}`, body, true);
      if (!response.success) { tellNarration(response.error || 'Không thể tải MP3.', true); return; }
      narrationForm.elements.file.value = '';
      await loadFiles();
      tellNarration('Đã lưu MP3 giới thiệu ' + (lang === 'vi' ? 'tiếng Việt' : 'tiếng Anh') + '.');
    } catch (_) {
      tellNarration('Không thể tải MP3. Vui lòng kiểm tra kết nối.', true);
    } finally {
      narrationUploading = false;
      button.disabled = false;
      saveButton.disabled = false;
      publishButton.disabled = false;
      button.textContent = 'Tải giọng đọc';
    }
  }
  async function uploadMainImage(event) {
    event.preventDefault();
    if (saving) { tellImage('Đợi lưu hồ sơ hoàn tất trước khi tải ảnh.', true); return; }
    if (!currentId) { tellImage('Lưu hồ sơ trước khi tải ảnh chính.', true); return; }
    const file = imageForm.elements.file.files[0];
    if (!file) { tellImage('Chọn ảnh cần tải lên.', true); return; }
    if (!/\.(?:jpe?g|png|webp)$/i.test(file.name) || file.size <= 0 || file.size > 10 * 1024 * 1024) {
      tellImage('Chọn JPEG, PNG hoặc WebP hợp lệ, dung lượng tối đa 10 MB.', true); return;
    }
    const previousPath = form.elements.anh_chinh.value;
    const body = new FormData(imageForm);
    body.set('tu_lieu_id', String(currentId));
    body.set('loai_file', 'image');
    body.set('set_as_main', '1');
    const button = imageForm.querySelector('button[type="submit"]');
    imageUploading = true;
    saveButton.disabled = true;
    publishButton.disabled = true;
    button.disabled = true;
    button.classList.add('opacity-60', 'cursor-wait');
    button.textContent = 'Đang tải ảnh...';
    tellImage('Đang tải ảnh chính lên máy chủ...');
    try {
      const result = await HeritageAPI.apiPost('/tu-lieu/?action=add-file', body, true);
      if (!result.success || !result.anh_chinh) {
        showMainImage(previousPath);
        tellImage(result.error || result.message || 'Không thể tải ảnh chính.', true);
        return;
      }
      form.elements.anh_chinh.value = result.anh_chinh;
      imageDirty = false;
      imageForm.reset();
      showMainImage(result.anh_chinh);
      await loadFiles();
      tellImage('Đã lưu ảnh chính vào hồ sơ. Ảnh cũ vẫn được giữ trong tệp đính kèm.');
    } catch (error) {
      showMainImage(previousPath);
      tellImage('Không thể hoàn tất tải ảnh. Vui lòng kiểm tra kết nối và thử lại.', true);
    } finally {
      imageUploading = false;
      saveButton.disabled = false;
      publishButton.disabled = false;
      button.disabled = false;
      button.classList.remove('opacity-60', 'cursor-wait');
      button.textContent = 'Tải ảnh chính';
    }
  }
  async function uploadVideo(event) {
    event.preventDefault();
    if (!currentId) { tellVideo('Lưu hồ sơ trước khi tải video.', true); return; }
    const file = videoForm.elements.file.files[0];
    if (!file) { tellVideo('Chọn video MP4 cần tải lên.', true); return; }
    const maxBytes = Number(videoForm.dataset.maxBytes) || 0;
    if (!/\.mp4$/i.test(file.name)) { tellVideo('Chỉ hỗ trợ tệp MP4 (H.264/AAC).', true); return; }
    if (file.size <= 0 || !maxBytes || file.size > maxBytes) {
      tellVideo(`Video phải có dung lượng từ 1 byte đến ${(maxBytes / 1048576).toFixed(1)} MB theo giới hạn máy chủ.`, true);
      return;
    }
    const body = new FormData(videoForm);
    body.set('tu_lieu_id', String(currentId));
    body.set('loai_file', 'video');
    const button = videoForm.querySelector('button[type="submit"]');
    button.disabled = true;
    button.textContent = 'Đang tải video...';
    tellVideo(`Đang tải ${file.name} (${(file.size / 1048576).toFixed(1)} MB) lên máy chủ...`);
    try {
      const result = await HeritageAPI.apiPost('/tu-lieu/?action=add-file', body, true);
      if (!result.success) {
        tellVideo(result.error || result.message || 'Không thể tải video lên.', true);
        return;
      }
      videoForm.reset();
      await loadFiles();
      tellVideo('Đã tải video lên và lưu trong tệp đính kèm của tư liệu.');
    } catch (_) {
      tellVideo('Không thể hoàn tất tải video. Vui lòng kiểm tra kết nối và thử lại.', true);
    } finally {
      button.disabled = false;
      button.textContent = 'Tải video lên';
    }
  }
  async function upload(event) {
    event.preventDefault();
    if (saving || imageUploading || fileUploading) {
      tellUpload('Đợi thao tác hiện tại hoàn tất trước khi tải tệp.', true); return;
    }
    if (!currentId) { tellUpload('Lưu hồ sơ trước khi tải tệp.', true); return; }
    const file = fileForm.elements.file.files[0];
    if (!file) { tellUpload('Chọn tệp cần tải lên.', true); return; }
    if (file.size <= 0 || file.size > 50 * 1024 * 1024) {
      tellUpload('Tệp phải có dung lượng từ 1 byte đến 50 MB; máy chủ có thể đặt giới hạn thấp hơn.', true); return;
    }
    const selectedType = fileForm.elements.loai_file.value;
    const isMaster = fileForm.elements.la_master_file.checked;
    const data = new FormData(fileForm); data.set('tu_lieu_id', String(currentId));
    data.set('la_master_file', isMaster ? '1' : '0');
    const button = fileForm.querySelector('button[type="submit"]');
    fileUploading = true;
    saveButton.disabled = true;
    publishButton.disabled = true;
    button.disabled = true;
    button.classList.add('opacity-60', 'cursor-wait');
    button.textContent = 'Đang tải...';
    tellUpload(`Đang tải ${file.name} lên máy chủ...`);
    try {
      const result = await HeritageAPI.apiPost('/tu-lieu/?action=add-file', data, true);
      if (!result.success) {
        tellUpload(result.error || result.message || 'Tải tệp thất bại.', true);
        return;
      }
      fileForm.reset();
      updateFileAccept();
      await loadFiles();
      tellUpload(selectedType === 'audio'
        ? (result.audio_preview ? 'Đã tải âm thanh và gắn làm bản nghe thử.' : 'Đã lưu tệp âm thanh gốc; tệp gốc không được đưa vào trình phát công khai.')
        : 'Đã tải tệp lên và lưu vào hồ sơ.');
    } catch (error) {
      tellUpload('Không thể hoàn tất tải tệp. Vui lòng kiểm tra kết nối và thử lại.', true);
    } finally {
      fileUploading = false;
      saveButton.disabled = false;
      publishButton.disabled = false;
      button.disabled = false;
      button.classList.remove('opacity-60', 'cursor-wait');
      button.textContent = 'Tải lên';
    }
  }
  function updateFileAccept() {
    const accepts = {
      audio: '.mp3,.wav,.flac', image: '.tiff,.tif,.jpg,.jpeg,.png',
      video: '.mp4', document: '.pdf', model_3d: '.glb'
    };
    fileForm.elements.file.accept = accepts[fileForm.elements.loai_file.value] || '';
  }
  async function clearAudioPreview() {
    if (!currentId) { tellUpload('Chọn hồ sơ cần gỡ liên kết âm thanh.', true); return; }
    if (!form.elements.audio_preview.value.trim()) { tellUpload('Hồ sơ chưa có URL âm thanh nghe thử.'); return; }
    const result = await HeritageAPI.apiPut(`/tu-lieu/?id=${currentId}`, {audio_preview:null});
    tellUpload(result.success ? 'Đã gỡ URL âm thanh nghe thử; tư liệu vẫn được giữ nguyên.' :
      (result.error || 'Không thể gỡ liên kết âm thanh.'), !result.success);
    if (result.success) await loadFiles();
  }
  async function publish() {
    if (imageUploading || fileUploading || narrationUploading || saving) { tellAction('Đợi thao tác hiện tại hoàn tất trước khi xuất bản.', true); return; }
    if (!currentId) { if (form.reportValidity()) await save(null,true); return; }
    setActionBusy(publishButton, true, 'Đang xuất bản...');
    tellAction('Đang xuất bản hồ sơ...');
    try {
      const result = await HeritageAPI.apiPost(`/tu-lieu/?action=publish&id=${currentId}`, {});
      if (!result.success) { tellAction(result.error || result.message || 'Không thể xuất bản.', true); return; }
      document.getElementById('current-state').textContent = 'da_xuat_ban';
      tellAction(result.message || 'Đã xuất bản hồ sơ.');
      await loadList(); await loadFiles();
    } catch (error) {
      tellAction('Không thể hoàn tất xuất bản. Vui lòng kiểm tra kết nối và thử lại.', true);
    } finally {
      setActionBusy(publishButton, false);
    }
  }
  async function remove(id = currentId) {
    if (window.HeritageGallery?.busy) { tellAction('Đợi tải ảnh phụ hoàn tất trước khi xóa hồ sơ.',true); return; }
    if (!id) { tellAction('Chọn hồ sơ cần xóa.', true); return; }
    const record = await HeritageAPI.apiGet('/tu-lieu/', {id});
    if (!record.success) { tellAction(record.error || 'Không tìm thấy tư liệu.', true); return; }
    if (!confirm(`Xóa vĩnh viễn tư liệu “${record.data.ten_tu_lieu}”? Tệp đính kèm, yêu thích, QR và nhật ký liên quan sẽ bị xóa. QR cũ báo tư liệu không còn tồn tại. Tệp dùng chung được giữ. Không thể hoàn tác.`)) return;
    const result = await HeritageAPI.apiDelete(`/tu-lieu/?id=${id}`);
    if (result.success) { if (currentId === id) reset(); await loadList(); }
    tellAction(result.success ? 'Đã xóa tư liệu.' : (result.error || 'Không thể xóa tư liệu.'), !result.success);
  }
})();
