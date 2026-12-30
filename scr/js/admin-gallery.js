(function () {
  'use strict';
  const list = document.getElementById('supplementary-list');
  const picker = document.getElementById('supplementary-picker');
  const queue = document.getElementById('supplementary-queue');
  const status = document.getElementById('supplementary-status');
  const uploadButton = document.getElementById('supplementary-upload');
  const saveButton = document.getElementById('supplementary-save');
  const esc = HeritageAPI.escapeHtml;
  let archiveId = 0, images = [], pending = [], busy = false, dirty = false;
  const isAdmin = HeritageAPI.hasRole('admin');
  const say = (text, error = false) => { status.textContent = text; status.style.color = error ? '#b91c1c' : '#166534'; };
  const endpoint = () => `/anh-phu/?id=${archiveId}`;
  function controls() {
    picker.disabled = busy || !archiveId || !isAdmin;
    uploadButton.disabled = busy || !archiveId || !pending.length || !isAdmin;
    saveButton.disabled = busy || !archiveId || !isAdmin;
    list.querySelectorAll('button,input,textarea').forEach(e => { e.disabled = busy || !isAdmin; });
    list.querySelectorAll('[data-move]').forEach(b => { b.disabled ||= b.dataset.edge === '1'; });
  }
  function render() {
    list.innerHTML = images.length ? images.map((image,index) => `<li data-gallery-id="${Number(image.id)}" class="gallery-editor-row">
      <a href="../api/anh-phu/?action=image&amp;fid=${Number(image.id)}" target="_blank" rel="noopener noreferrer"><img src="../api/anh-phu/?action=image&amp;fid=${Number(image.id)}" alt="Ảnh phụ ${index+1}" loading="lazy"></a>
      <div class="gallery-editor-fields"><p class="text-sm font-semibold break-all">${index+1}. ${esc(image.ten_file_goc)}</p>
      <label>Chú thích (tùy chọn)<textarea data-gallery-field="chu_thich_file" maxlength="255" rows="2">${esc(image.chu_thich_file || '')}</textarea></label>
      <label>Nguồn ảnh (tùy chọn)<input data-gallery-field="nguon_anh" maxlength="1000" value="${esc(image.nguon_anh || '')}" placeholder="Tên tác giả, đơn vị hoặc URL nguồn đã biết"></label>
      <div class="admin-row-actions"><button type="button" data-move="-1" data-edge="${index===0?1:0}" aria-label="Đưa ảnh ${index+1} lên trước">↑ Lên</button><button type="button" data-move="1" data-edge="${index===images.length-1?1:0}" aria-label="Đưa ảnh ${index+1} xuống sau">↓ Xuống</button><button type="button" data-gallery-delete class="admin-row-delete">Xóa ảnh phụ</button></div></div></li>`).join('') : '<li class="text-sm text-gray-600">Chưa có ảnh phụ.</li>';
    controls();
  }
  function clearQueue() { pending.forEach(x => URL.revokeObjectURL(x.url)); pending = []; picker.value = ''; queue.replaceChildren(); }
  async function select(id) {
    if (busy) return false;
    archiveId = Number(id) || 0; images = []; dirty = false; clearQueue(); render();
    if (!archiveId) { say('Lưu hồ sơ trước khi tải ảnh phụ.'); return true; }
    say('Đang tải ảnh phụ...');
    const selected = archiveId;
    busy = true; controls();
    try {
      const result = await HeritageAPI.apiGet(endpoint());
      if (selected !== archiveId) return false;
      if (!result.success) { say(result.error || 'Không tải được ảnh phụ.', true); return false; }
      images = result.data; render(); say(isAdmin ? '' : 'Chỉ quản trị viên được thay đổi ảnh phụ.'); return true;
    } finally { busy = false; controls(); }
  }
  async function request(method, url, body, onProgress) {
    const guard = await HeritageAPI.apiGet('/auth/delete-csrf.php');
    if (!guard.success) return guard;
    if (body instanceof FormData) {
      return new Promise(resolve => {
        const xhr = new XMLHttpRequest();
        xhr.open(method, HeritageAPI.API_CONFIG.BASE_URL + url);
        xhr.setRequestHeader('Authorization', 'Bearer ' + HeritageAPI.getToken());
        xhr.setRequestHeader('X-CSRF-Token', guard.csrf_token);
        xhr.upload.onprogress = e => { if (e.lengthComputable) onProgress?.(Math.round(e.loaded * 100 / e.total)); };
        xhr.onload = () => { try { resolve({...JSON.parse(xhr.responseText), status:xhr.status}); } catch { resolve({success:false,error:'Máy chủ không trả kết quả hợp lệ.'}); } };
        xhr.onerror = () => resolve({success:false,error:'Mất kết nối. Hãy tải lại danh sách trước khi thử lại.'});
        xhr.timeout = 120000; xhr.ontimeout = () => resolve({success:false,error:'Tải ảnh quá thời gian chờ. Hãy tải lại danh sách để kiểm tra.'});
        xhr.send(body);
      });
    }
    return HeritageAPI.apiFetch(url, {method, headers:{'X-CSRF-Token':guard.csrf_token}, body});
  }
  async function save() {
    if (!archiveId || !dirty) return true;
    if (busy) return false;
    busy = true; controls(); say('Đang lưu ảnh phụ...');
    try {
      const result = await request('PUT', endpoint(), {images:images.map(image => ({id:Number(image.id),chu_thich_file:image.chu_thich_file || '',nguon_anh:image.nguon_anh || ''}))});
      if (!result.success) { say(result.error || 'Không lưu được ảnh phụ.', true); return false; }
      dirty = false; say(result.message); return true;
    } finally { busy = false; controls(); }
  }
  picker.addEventListener('change', () => {
    const files = [...picker.files]; clearQueue();
    pending = files.map(file => ({file,url:URL.createObjectURL(file),state:'Chờ tải',ok:false}));
    queue.innerHTML = pending.map((x,index) => `<li class="gallery-queue-item"><img src="${x.url}" alt="Ảnh chọn để tải ${index+1}"><div><p class="break-all">${esc(x.file.name)}</p><progress max="100" value="0" aria-label="Tiến độ ${esc(x.file.name)}"></progress><p data-queue-status role="status">Chờ tải</p></div></li>`).join('');
    controls();
  });
  uploadButton.addEventListener('click', async () => {
    if (busy || !archiveId || !isAdmin) return;
    if (!(await save())) return;
    busy = true; controls(); say('Đang tải lần lượt từng ảnh...');
    let successes = 0;
    try {
      for (let i=0; i<pending.length; i++) {
        const entry = pending[i], row = queue.children[i], message = row.querySelector('[data-queue-status]'), progress = row.querySelector('progress');
        if (entry.ok) continue;
        if (!/\.(jpe?g|png|webp)$/i.test(entry.file.name) || !entry.file.size || entry.file.size > 10*1024*1024) {
          message.textContent = 'Không hợp lệ: chỉ JPEG/PNG/WebP, tối đa 10 MB mỗi ảnh.'; message.style.color = '#b91c1c'; continue;
        }
        message.textContent = 'Đang tải...';
        const data = new FormData(); data.append('file',entry.file);
        const result = await request('POST',endpoint()+'&action=upload',data,percent => {progress.value=percent;message.textContent=`Đang tải ${percent}%`;});
        entry.ok = !!result.success;
        message.textContent = result.success ? 'Đã lưu ảnh phụ' : result.error || 'Không tải được ảnh.';
        message.style.color = result.success ? '#166534' : '#b91c1c';
        if (entry.ok) {successes++;progress.value=100;}
      }
      const result = await HeritageAPI.apiGet(endpoint());
      if (result.success) images = result.data;
      render(); say(`Đã bổ sung ${successes} ảnh. Các ảnh đã lưu trước đó được giữ nguyên.`);
    } finally {busy=false;controls();}
  });
  list.addEventListener('input', event => {
    const row = event.target.closest('[data-gallery-id]'), field = event.target.dataset.galleryField;
    if (!row || !field) return;
    const image = images.find(x=>Number(x.id)===Number(row.dataset.galleryId));
    image[field] = event.target.value; dirty = true;
  });
  list.addEventListener('click', async event => {
    if (busy || !isAdmin) return;
    const row = event.target.closest('[data-gallery-id]'); if (!row) return;
    const index = images.findIndex(x=>Number(x.id)===Number(row.dataset.galleryId));
    const move = event.target.closest('[data-move]');
    if (move && !move.disabled) {
      const target = index + Number(move.dataset.move);
      if (target>=0 && target<images.length) {[images[index],images[target]]=[images[target],images[index]];dirty=true;render();}
    }
    if (event.target.closest('[data-gallery-delete]')) {
      if (!confirm(`Xóa riêng ảnh phụ “${images[index].ten_file_goc}”? Ảnh chính được giữ nguyên. Tệp còn dùng chung sẽ không bị xóa.`)) return;
      if (!(await save())) return;
      busy = true; controls();
      try {
        const result = await request('DELETE',endpoint()+`&fid=${Number(images[index].id)}`);
        if (result.success) {images.splice(index,1);render();dirty=false;}
        say(result.message || result.error || 'Không xóa được ảnh.',!result.success);
      } finally {busy=false;controls();}
    }
  });
  saveButton.addEventListener('click',save);
  window.addEventListener('beforeunload', e=>{if(dirty||busy){e.preventDefault();e.returnValue='';}});
  window.HeritageGallery = {select:async id=>{const ok=await select(id);return ok;},save,get busy(){return busy;},get dirty(){return dirty;}};
  select(0);
})();
