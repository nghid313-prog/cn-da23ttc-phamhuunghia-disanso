(function(){
  'use strict';
  const esc=HeritageAPI.escapeHtml,status=document.getElementById('users-status'),table=document.getElementById('users-list'),filters=document.getElementById('users-filters');
  let page=1,last=1,request=0,timer;
  const prev=document.getElementById('users-prev'),next=document.getElementById('users-next'),info=document.getElementById('users-page');
  function notice(message,error=false){status.textContent=message;status.className=`mb-3 text-sm ${error?'text-red-700':'text-gray-600'}`;}
  async function load(){
    const seq=++request;notice('Đang tải tài khoản...');
    const result=await HeritageAPI.apiGet('/nguoi-dung/',{page,per_page:20,q:filters.elements.q.value.trim(),trang_thai:filters.elements.state.value});
    if(seq!==request)return;
    if(!result.success){table.innerHTML='<tr><td colspan="5">Không thể tải tài khoản.</td></tr>';notice(result.error||'Không tải được tài khoản.',true);return;}
    last=result.pagination.last_page;prev.disabled=page<=1;next.disabled=page>=last;info.textContent=`Trang ${page}/${last} · ${result.pagination.total} tài khoản`;
    table.innerHTML=result.data.length?result.data.map(user=>`<tr><td data-label="Người dùng"><strong>${esc(user.ho_ten)}</strong><br><small>${esc(user.email)}</small></td><td data-label="Vai trò"><span class="admin-pill">${esc(user.vai_tro)}</span></td><td data-label="Trạng thái"><span class="admin-pill">${esc(user.trang_thai)}</span></td><td data-label="Ngày giờ tạo">${esc(HeritageAdminTime.format(user.created_at))}</td><td data-label="Thao tác"><div class="admin-row-actions">${user.trang_thai!=='active'?`<button type="button" data-id="${Number(user.id)}" data-action="approve" class="admin-row-approve">Kích hoạt</button>`:''}${user.trang_thai!=='locked'?`<button type="button" data-id="${Number(user.id)}" data-action="lock" class="admin-row-delete">Khóa</button>`:''}</div><span class="admin-row-status" role="status" aria-live="polite"></span></td></tr>`).join(''):'<tr><td colspan="5">Không có tài khoản phù hợp.</td></tr>';
    notice(`${result.data.length} tài khoản hiển thị / ${result.pagination.total} tài khoản phù hợp`);
  }
  function filter(){page=1;load();}
  filters.addEventListener('submit',e=>{e.preventDefault();filter();});filters.elements.q.addEventListener('input',()=>{clearTimeout(timer);timer=setTimeout(filter,250);});filters.elements.state.addEventListener('change',filter);
  prev.addEventListener('click',()=>{if(page>1){page--;load();}});next.addEventListener('click',()=>{if(page<last){page++;load();}});
  table.addEventListener('click',async event=>{const button=event.target.closest('button[data-action]');if(!button)return;const nextState=button.dataset.action==='approve'?'active':'locked';if(!confirm(`${nextState==='active'?'Kích hoạt':'Khóa'} tài khoản này?`))return;button.disabled=true;const result=await HeritageAPI.apiPut(`/nguoi-dung/?id=${Number(button.dataset.id)}`,{trang_thai:nextState});if(!result.success){button.disabled=false;notice(result.error||'Không thể cập nhật.',true);return;}await load();notice('Đã cập nhật tài khoản trong MySQL.');});
  load();
})();
