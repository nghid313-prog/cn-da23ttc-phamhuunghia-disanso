window.HeritageSupplementaryViewer = {
  bind(target) {
    if (!target.querySelector('[data-gallery-image]')) return;
    const dialog = document.createElement('dialog');
    dialog.className = 'supplementary-viewer';
    dialog.setAttribute('aria-label','Xem ảnh phụ kích thước lớn');
    dialog.innerHTML = '<button type="button" class="viewer-close" autofocus>Đóng ảnh ×</button><img alt=""><p></p>';
    document.body.append(dialog);
    const close = () => dialog.close();
    dialog.querySelector('button').addEventListener('click',close);
    dialog.addEventListener('click', e=>{if(e.target===dialog){const b=dialog.getBoundingClientRect();if(e.clientX<b.left||e.clientX>b.right||e.clientY<b.top||e.clientY>b.bottom)close();}});
    dialog.addEventListener('close',()=>{dialog.querySelector('img').removeAttribute('src');});
    target.querySelectorAll('[data-gallery-image]').forEach(button=>button.addEventListener('click',()=>{
      const image = button.querySelector('img');
      const large = dialog.querySelector('img');large.src = image.src;large.alt = image.alt;
      dialog.querySelector('p').textContent = button.closest('figure').querySelector('figcaption')?.textContent || '';
      dialog.showModal();
    }));
  }
};
