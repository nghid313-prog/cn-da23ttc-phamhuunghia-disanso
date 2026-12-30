(function(){
  'use strict';
  const form=document.getElementById('contribution-form');
  if(!form)return;
  const authGate=document.getElementById('contribution-auth-gate');
  const accountBar=document.getElementById('contribution-account-bar');
  const status=document.getElementById('contribution-status');
  const submit=form.querySelector('[type=submit]');
  const emailInput=document.getElementById('contribution-email');
  const nameInput=form.querySelector('input[name="ho_ten"]');
  const picker=document.getElementById('contribution-images');
  const preview=document.getElementById('contribution-image-preview');
  const count=document.getElementById('contribution-image-count');
  const esc=HeritageAPI.escapeHtml;
  let token=null,busy=false,done=false,images=[];

  function message(text,error=false){
    status.textContent=text;
    status.classList.toggle('is-error',error);
  }

  function showAuthGate(){
    form.hidden=true;
    if(accountBar)accountBar.hidden=true;
    if(authGate)authGate.hidden=false;
    message('');
  }

  function normalizeGmail(raw){
    const value=String(raw||'').trim();
    if(!value||value.length>254||/[\x00-\x1F\x7F]/.test(value))return null;
    const parts=value.split('@');
    if(parts.length!==2)return null;
    const local=parts[0].toLowerCase(),domain=parts[1].toLowerCase();
    if(domain!=='gmail.com'||!local||local.length>64||local.includes('..'))return null;
    if(!/^[a-z0-9](?:[a-z0-9.]*[a-z0-9])?(?:\+[a-z0-9._+-]+)?$/.test(local))return null;
    return `${local}@${domain}`;
  }

  function imageError(file){
    if(!/\.(jpe?g|png|webp)$/i.test(file.name)||file.type&&!['image/jpeg','image/png','image/webp'].includes(file.type))return 'Chỉ nhận ảnh JPEG, PNG hoặc WebP.';
    if(!file.size||file.size>2*1024*1024)return 'Ảnh phải lớn hơn 0 byte và tối đa 2 MB.';
    return '';
  }

  function renderImages(){
    count.textContent=images.length?`Đã chọn ${images.length}/5 ảnh.`:'Chưa chọn ảnh.';
    preview.innerHTML=images.map((entry,index)=>`<li>${entry.error?'<div class="contribution-image-placeholder" aria-hidden="true">Ảnh cần kiểm tra</div>':`<img src="${entry.url}" alt="Xem trước ảnh ${index+1}">`}<div><p class="contribution-image-name">${esc(entry.file.name)}</p><p class="contribution-image-error" role="status">${esc(entry.error||'')}</p><button type="button" data-remove-image="${index}" ${busy||done?'disabled':''} aria-label="Bỏ ảnh ${esc(entry.file.name)}">Bỏ ảnh</button></div></li>`).join('');
    preview.querySelectorAll('img').forEach((image)=>{
      image.onerror=()=>{const index=Array.from(preview.children).indexOf(image.closest('li'));if(images[index]&&!images[index].error){images[index].error='Không thể đọc ảnh xem trước. Hãy bỏ ảnh và chọn tệp hợp lệ.';renderImages();}};
      image.onload=()=>{if(image.naturalWidth>6000||image.naturalHeight>6000||image.naturalWidth*image.naturalHeight>12000000){const index=Array.from(preview.children).indexOf(image.closest('li'));if(images[index]){images[index].error='Ảnh vượt 6000 px mỗi chiều hoặc 12 triệu điểm ảnh.';renderImages();}}};
    });
  }

  if(emailInput){
    emailInput.addEventListener('input',()=>{
      emailInput.setCustomValidity('');
    });
  }

  picker.addEventListener('change',()=>{
    const files=Array.from(picker.files);picker.value='';
    if(images.length+files.length>5){message(`Chưa thêm đợt chọn này: mỗi đóng góp tối đa 5 ảnh. Hiện đã có ${images.length} ảnh.`,true);return;}
    for(const file of files){const error=imageError(file);images.push({file,error,url:error?'':URL.createObjectURL(file)});}
    renderImages();message(images.some(x=>x.error)?'Vui lòng bỏ hoặc thay các ảnh được báo lỗi. Nội dung nhập được giữ nguyên.':'',images.some(x=>x.error));
  });

  preview.addEventListener('click',event=>{
    const button=event.target.closest('[data-remove-image]');
    if(!button||busy||done)return;
    const index=Number(button.dataset.removeImage);
    URL.revokeObjectURL(images[index].url);
    images.splice(index,1);
    renderImages();
  });

  async function initialize(){
    submit.disabled=true;
    if(!HeritageAPI.isLoggedIn()){
      showAuthGate();
      return;
    }
    message('Đang chuẩn bị biểu mẫu…');
    const result=await HeritageAPI.apiGet('/dong-gop/',{action:'form'});
    if(!result.success){
      if(result.status===401){
        showAuthGate();
        return;
      }
      message(result.error||'Chưa tải được biểu mẫu. Vui lòng tải lại trang.',true);
      return;
    }
    token=result;
    if(result.user){
      if(nameInput&&!nameInput.value.trim()&&result.user.ho_ten){
        nameInput.value=result.user.ho_ten.slice(0,100);
      }
      if(emailInput&&!emailInput.value.trim()&&result.user.gmail_default){
        emailInput.value=result.user.gmail_default;
      }
    }
    submit.disabled=false;
    message('');
    if(result.upload && (result.upload.max_image_bytes<2*1024*1024 || result.upload.max_request_bytes<10*1024*1024+65536)){
      picker.disabled=true;
      message('Máy chủ hiện chưa đủ giới hạn nhận 5 ảnh. Bạn vẫn có thể gửi nội dung văn bản.',true);
    }
  }

  form.addEventListener('submit',async event=>{
    event.preventDefault();
    if(busy||done||!token)return;
    const gmail=normalizeGmail(emailInput?emailInput.value:'');
    if(!gmail){
      const err='Vui lòng nhập địa chỉ Gmail hợp lệ có tên miền @gmail.com (cho phép dấu +).';
      if(emailInput){
        emailInput.setCustomValidity(err);
        emailInput.reportValidity();
        emailInput.focus();
      }
      message(err,true);
      return;
    }
    if(emailInput){
      emailInput.setCustomValidity('');
      emailInput.value=gmail;
    }
    if(images.some(x=>x.error)){
      message('Chưa gửi: vui lòng kiểm tra hoặc bỏ các ảnh được báo lỗi bên trên.',true);
      return;
    }
    const body=new FormData(form);
    body.set('email',gmail);
    body.set('csrf',token.csrf);
    body.set('submission_key',token.submission_key);
    images.forEach(entry=>body.append('images[]',entry.file));
    busy=true;
    form.querySelectorAll('input,textarea,button').forEach(e=>e.disabled=true);
    submit.textContent='Đang gửi…';
    message('Đang lưu đóng góp và ảnh đính kèm…');
    try{
      const result=await HeritageAPI.apiPost('/dong-gop/',body);
      if(result.status===401){
        showAuthGate();
        return;
      }
      if(Array.isArray(result.image_errors)){
        for(const error of result.image_errors){
          if(images[error.index])images[error.index].error=error.message;
        }
      }
      message(result.message||result.error||'Chưa gửi được đóng góp.',!result.success);
      if(result.success){
        done=true;
        document.getElementById('contribution-again').hidden=false;
        status.focus();
      }
    }finally{
      busy=false;
      form.querySelectorAll('input,textarea,button').forEach(e=>e.disabled=done);
      submit.textContent=done?'Đã gửi đóng góp':'Gửi đóng góp';
      renderImages();
    }
  });

  initialize();
})();
