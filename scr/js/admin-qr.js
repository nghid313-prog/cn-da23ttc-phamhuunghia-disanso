(function () {
  'use strict';
  const esc = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const $ = id => document.getElementById(id);
  const status = $('qr-status');
  const createStatus = $('qr-create-status');
  const batchStatus = $('qr-batch-status');
  const listStatus = $('qr-list-status');
  const editStatus = $('qr-edit-status');
  const filterForm = $('qr-filters');
  let rows = [], archives = [], page = 1, pages = 1;
  const tell = (message, error=false, target=status) => { target.textContent = message; target.className = error ? 'text-red-700 min-h-6 text-sm' : 'text-green-700 min-h-6 text-sm'; };
  const qrFor = url => { const qr = qrcode(0, 'M'); qr.addData(url); qr.make(); return qr; };
  const svgFor = url => qrFor(url).createSvgTag({cellSize:4, margin:16, scalable:true});

  document.addEventListener('DOMContentLoaded', async () => {
    $('create-qr').addEventListener('submit', createOne);
    $('create-batch').addEventListener('click', createBatch);
    filterForm.addEventListener('submit', event => {event.preventDefault(); page=1; loadList();});
    $('reset-filters').addEventListener('click', () => {filterForm.reset(); page=1; loadList();});
    $('refresh-qr').addEventListener('click', refresh);
    $('prev-page').addEventListener('click', () => {if(page>1){page--;loadList();}});
    $('next-page').addEventListener('click', () => {if(page<pages){page++;loadList();}});
    $('select-all').addEventListener('change', event => document.querySelectorAll('.qr-select').forEach(x=>x.checked=event.target.checked));
    $('print-selected').addEventListener('click', () => {
      const selected = rows.filter(row => document.querySelector(`.qr-select[value="${row.id}"]`)?.checked);
      if (!selected.length) { tell('Chọn ít nhất một mã QR để in.', true, listStatus); return; }
      printRows(selected);
    });
    $('qr-list').addEventListener('click', handleRowAction);
    $('edit-qr-form').addEventListener('submit', saveEdit);
    $('close-edit').addEventListener('click', () => $('edit-qr').close());
    $('close-logs').addEventListener('click', () => $('qr-logs').close());
    await Promise.all([loadArchives(), loadEthnic()]);
    await refresh();
  });

  async function loadArchives() {
    let all = [], current = 1, total = Infinity;
    while (all.length < total && current <= 20) {
      const result = await HeritageAPI.apiGet('/tu-lieu/', {trang_thai:'da_xuat_ban',per_page:50,page:current++});
      if (!result.success) {tell(result.error || 'Không tải được tư liệu.',true);return;}
      all = all.concat(result.data || []);
      total = Number(result.pagination?.total ?? all.length);
      if (!(result.data || []).length) break;
    }
    archives = all;
    const options = '<option value="">Chọn tư liệu</option>' + all.map(x => `<option value="${Number(x.id)}">${esc(x.ma_tiep_nhan)} · ${esc(x.ten_tu_lieu)}</option>`).join('');
    $('create-qr').elements.tu_lieu_id.innerHTML = options;
    $('edit-qr-form').elements.tu_lieu_id.innerHTML = options;
    $('batch-archives').innerHTML = all.map(x => `<label class="flex gap-2 items-start"><input class="batch-select mt-1" type="checkbox" value="${Number(x.id)}"><span>${esc(x.ma_tiep_nhan)} · ${esc(x.ten_tu_lieu)}</span></label>`).join('') || 'Chưa có tư liệu đã xuất bản.';
  }
  async function loadEthnic() {
    const result = await HeritageAPI.apiGet('/dan-toc/', {per_page:100});
    if (result.success) filterForm.elements.dan_toc_id.innerHTML = '<option value="">Tất cả</option>' + result.data.map(x => `<option value="${Number(x.id)}">${esc(x.ten_dan_toc)}</option>`).join('');
  }
  async function refresh() { await Promise.all([loadStats(),loadList()]); }
  async function loadStats() {
    const result = await HeritageAPI.apiGet('/qr/', {action:'stats'});
    if (!result.success) {tell(result.error || 'Không tải được thống kê.', true);return;}
    const x=result.data;
    $('total-qr').textContent=Number(x.tong_ma).toLocaleString('vi-VN');
    $('printed-qr').textContent=Number(x.da_in_tem).toLocaleString('vi-VN');
    $('placed-qr').textContent=Number(x.da_dan_hien_truong).toLocaleString('vi-VN');
    $('scans-30').textContent=Number(x.quet_30_ngay).toLocaleString('vi-VN');
  }
  async function loadList() {
    const params={page,per_page:20};
    for(const [key,value] of new FormData(filterForm)) if(value) params[key]=value;
    const result=await HeritageAPI.apiGet('/qr/',params);
    if(!result.success){tell(result.error || 'Không tải được mã QR.',true,listStatus);return;}
    rows=result.data || [];
    pages=Math.max(1,Math.ceil(Number(result.pagination?.total ?? rows.length)/20));
    $('page-label').textContent=`Trang ${page}/${pages} · ${result.pagination?.total ?? rows.length} mã`;
    $('prev-page').disabled=page<=1; $('next-page').disabled=page>=pages;
    $('select-all').checked=false;
    $('qr-list').innerHTML=rows.length ? rows.map(row => {
      const id=Number(row.id), url=String(row.duong_dan_dich);
      return `<tr class="border-b align-top"><td data-label="Chọn" class="p-2"><input class="qr-select" type="checkbox" value="${id}" aria-label="Chọn mã ${id}"></td>
        <td data-label="Mã QR" class="p-2"><div class="qr-preview">${svgFor(url)}</div><small>${esc(row.ma_qr_token)}</small></td>
        <td data-label="Tư liệu" class="p-2"><strong>${esc(row.ten_tu_lieu)}</strong><br>${esc(row.ma_accession)}<br>${esc(row.ten_dan_toc)}<br><small>${esc(row.cap_do_truy_cap)} · ${esc(row.trang_thai_tu_lieu)}</small></td>
        <td data-label="Liên kết" class="p-2 max-w-56 break-all"><a class="text-[#7e2112] underline" href="${esc(url)}" target="_blank" rel="noopener">Mở QR</a><br><small>${esc(url)}</small></td>
        <td data-label="Trạng thái" class="p-2">${esc(row.kieu_tem)}<br>${esc(row.kich_thuoc_tem)}<br>${esc(row.trang_thai_in)}${row.revoked_at ? '<br><strong>Đã thu hồi</strong>' : ''}</td>
        <td data-label="Lượt quét" class="p-2">${Number(row.luot_quet).toLocaleString('vi-VN')}</td>
        <td data-label="Ngày giờ tạo" class="p-2">${esc(HeritageAdminTime.format(row.created_at))}</td><td data-label="Thao tác" class="p-2"><div class="flex flex-wrap gap-2 min-w-36">
          <button data-id="${id}" data-action="png" class="underline">PNG</button><button data-id="${id}" data-action="svg" class="underline">SVG</button>
          <button data-id="${id}" data-action="print" class="underline">In</button><button data-id="${id}" data-action="edit" class="underline">Sửa</button>
          <button data-id="${id}" data-action="logs" class="underline">Nhật ký</button><button data-id="${id}" data-action="delete" class="text-red-700 underline" ${row.revoked_at ? 'disabled' : ''}>Thu hồi</button>
        </div><span class="admin-row-status" role="status" aria-live="polite"></span></td></tr>`;
    }).join('') : '<tr><td colspan="8" class="p-4">Không có mã QR phù hợp.</td></tr>';
  }
  async function createOne(event) {
    event.preventDefault();
    const form=event.target, body=Object.fromEntries(new FormData(form));
    const button=form.querySelector('button[type=submit]');button.disabled=true;
    tell('Đang tạo mã QR...',false,createStatus);
    const result=await HeritageAPI.apiPost('/qr/',body);
    button.disabled=false;
    tell(result.success ? `Đã tạo QR #${result.id}: ${result.duong_dan_dich}` : result.error || 'Không tạo được QR.',!result.success,createStatus);
    if(result.success) { page=1; await refresh(); }
  }
  async function createBatch() {
    const ids=[...document.querySelectorAll('.batch-select:checked')].map(x=>Number(x.value));
    if(!ids.length){tell('Chọn tư liệu để tạo hàng loạt.',true,batchStatus);return;}
    const body={tu_lieu_ids:ids,kieu_tem:$('create-qr').elements.kieu_tem.value,kich_thuoc_tem:$('create-qr').elements.kich_thuoc_tem.value};
    const button=$('create-batch');button.disabled=true;
    tell('Đang tạo các mã QR...',false,batchStatus);
    const result=await HeritageAPI.apiPost('/qr/?action=batch',body);
    button.disabled=false;
    tell(result.success ? `${result.created.length} mã được tạo; ${result.skipped.length} tư liệu bỏ qua.` : result.error || 'Không tạo được QR.',!result.success,batchStatus);
    if(result.success) { page=1; await refresh(); }
  }
  async function handleRowAction(event) {
    const button=event.target.closest('[data-action]'); if(!button)return;
    const row=rows.find(x=>Number(x.id)===Number(button.dataset.id)); if(!row)return;
    const action=button.dataset.action;
    if(action==='png') return downloadPng(row);
    if(action==='svg') return downloadSvg(row);
    if(action==='print') return printRows([row]);
    if(action==='edit') {
      const f=$('edit-qr-form');f.elements.id.value=row.id;f.elements.tu_lieu_id.value=row.tu_lieu_id;
      f.elements.kieu_tem.value=row.kieu_tem;f.elements.kich_thuoc_tem.value=row.kich_thuoc_tem;f.elements.trang_thai_in.value=row.trang_thai_in;
      tell('',false,editStatus);
      $('edit-qr').showModal();return;
    }
    if(action==='logs') {
      const result=await HeritageAPI.apiGet('/qr/',{action:'logs',id:row.id});
      if(!result.success){tell(result.error || 'Không tải được nhật ký.',true,listStatus);return;}
      $('log-list').innerHTML=result.data.length ? result.data.map(x=>`<p class="border-b py-2">${esc(x.thoi_gian_quet)} · ${esc(x.thiet_bi)} · ${esc(x.ngon_ngu_trinh_duyet)}</p>`).join('') : '<p>Chưa có lượt quét ghi nhận.</p>';
      $('qr-logs').showModal();return;
    }
    if(action==='delete') {
      if(!confirm(`Thu hồi mã QR #${row.id}? Tem đã in sẽ ngừng hoạt động; token và nhật ký vẫn được giữ.`))return;
      const localStatus=button.closest('td').querySelector('.admin-row-status');
      localStatus.textContent='Đang thu hồi QR...';
      const result=await HeritageAPI.apiDelete(`/qr/?id=${row.id}`);
      if(!result.success)localStatus.textContent=result.error || 'Không xóa được QR.';
      tell(result.success ? 'Đã thu hồi QR.' : result.error || 'Không xóa được QR.',!result.success,listStatus);
      if(result.success) await refresh();
    }
  }
  async function saveEdit(event) {
    event.preventDefault();const f=event.target, body=Object.fromEntries(new FormData(f));const id=Number(body.id);delete body.id;
    const button=f.querySelector('button[type=submit]');button.disabled=true;
    tell('Đang lưu thay đổi QR...',false,editStatus);
    const result=await HeritageAPI.apiPut(`/qr/?id=${id}`,body);
    button.disabled=false;
    tell(result.success ? 'Đã cập nhật mã QR.' : result.error || 'Không cập nhật được QR.',!result.success,editStatus);
    if(result.success){$('edit-qr').close();tell('Đã cập nhật mã QR.',false,listStatus);await refresh();}
  }
  function downloadBlob(data,type,name) {
    const url=URL.createObjectURL(new Blob([data],{type}));const a=document.createElement('a');a.href=url;a.download=name;a.click();setTimeout(()=>URL.revokeObjectURL(url),3000);
  }
  function downloadSvg(row) {downloadBlob(svgFor(row.duong_dan_dich),'image/svg+xml',`qr-${row.id}.svg`);}
  function downloadPng(row) {
    const qr=qrFor(row.duong_dan_dich), modules=qr.getModuleCount(), canvas=document.createElement('canvas');
    canvas.width=1200;canvas.height=1200;const ctx=canvas.getContext('2d');ctx.fillStyle='#fff';ctx.fillRect(0,0,1200,1200);
    const cell=Math.floor(1200/(modules+8)), inset=Math.floor((1200-cell*modules)/2);
    ctx.fillStyle='#000';for(let y=0;y<modules;y++)for(let x=0;x<modules;x++)if(qr.isDark(y,x))ctx.fillRect(inset+x*cell,inset+y*cell,cell,cell);
    canvas.toBlob(blob=>{if(blob)downloadBlob(blob,'image/png',`qr-${row.id}-1200px.png`);else tell('Không tạo được PNG.',true);},'image/png');
  }
  function printRows(selected) {
    const windowRef=window.open('','_blank');if(!windowRef){tell('Trình duyệt đã chặn cửa sổ in.',true);return;}
    const cards=selected.map(row=>`<article><div class="qr">${svgFor(row.duong_dan_dich)}</div><strong>${esc(row.ma_accession)}</strong><p>${esc(row.ten_tu_lieu)}</p><small>${esc(row.duong_dan_dich)}</small></article>`).join('');
    windowRef.document.write(`<!doctype html><html lang="vi"><meta charset="utf-8"><title>Tem QR Di Sản Số</title><style>body{font-family:Arial;display:flex;flex-wrap:wrap;gap:8mm}article{box-sizing:border-box;width:60mm;min-height:90mm;border:1px solid #555;padding:4mm;text-align:center;break-inside:avoid}.qr svg{width:45mm;height:45mm}strong,p,small{overflow-wrap:anywhere}small{font-size:7px}@media print{article{page-break-inside:avoid}}</style>${cards}</html>`);
    windowRef.document.close();windowRef.focus();windowRef.print();
  }
})();
