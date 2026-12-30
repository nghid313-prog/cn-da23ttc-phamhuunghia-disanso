/* Public archive carousel. Its data and timer are independent of the story filters. */
document.addEventListener('DOMContentLoaded', async () => {
  'use strict';
  const root = document.getElementById('home-feature');
  if (!root) return;
  const esc = HeritageAPI.escapeHtml;
  const motion = matchMedia('(prefers-reduced-motion: reduce)');
  const interval = 5000;
  let items = [], index = 0, enabled = !motion.matches, focused = false, keyboardMode = true;
  let timer = null, deadline = 0, remaining = interval, gesture = null, suppressClickUntil = 0;
  const suspended = () => !enabled || focused || gesture !== null || document.hidden || items.length < 2;
  function stop() {
    if (timer !== null) { clearTimeout(timer); timer = null; remaining = Math.max(0, deadline - performance.now()); }
  }
  function syncTimer() {
    stop();
    root.dataset.autoplay = String(enabled);
    root.dataset.running = String(!suspended());
    if (!suspended()) { deadline = performance.now() + remaining; timer = setTimeout(() => { timer = null; remaining = interval; show(index + 1, false); }, remaining); }
  }
  function show(next, manual = true) {
    stop(); remaining = interval;
    index = (next + items.length) % items.length;
    const item = items[index];
    const stage = root.querySelector('.carousel-viewport');
    const restoreFocus = stage.contains(document.activeElement) && document.activeElement !== stage;
    stage.setAttribute('aria-live', manual ? 'polite' : 'off');
    stage.setAttribute('aria-label', `Tư liệu ${index + 1} trên ${items.length}`);
    stage.innerHTML = `<a class="hero-feature" href="chi-tiet-tu-lieu.php?id=${Number(item.id)}"><figure><div class="hero-feature__media">${HeritageAPI.renderImage(item.anh_chinh, item.ten_tu_lieu, 'hero-feature__image', 'Chưa có ảnh tư liệu')}</div><figcaption><p class="hero-feature__community">${esc(item.ten_dan_toc)}</p><h2>${esc(item.ten_tu_lieu)}</h2><span class="hero-feature__note">Đọc câu chuyện <span aria-hidden="true">↗</span></span></figcaption></figure></a>`;
    root.querySelector('.carousel-credit').innerHTML = HeritageMedia.credit(item.anh_chinh, false);
    root.dataset.archiveId = String(item.id);
    const photo = stage.querySelector('img');
    if (photo) {
      photo.draggable = false;
      const focalPoints = {'a2bb9726815e2fa1009e944178ca6312.jpg':'65% 100%', '235e4e6056fc3d0864e4560e39c4d993.jpg':'50% 10%', '3bc704e4246d9414eec7b0ba6c1d09ff.jpg':'0% 35%'};
      const fitPhoto = () => {
        photo.classList.toggle('carousel-portrait', photo.naturalHeight > photo.naturalWidth);
        photo.style.objectPosition = focalPoints[String(item.anh_chinh).split('/').pop()] || '50% 35%';
      };
      photo.addEventListener('load', fitPhoto, {once:true}); if (photo.complete) fitPhoto();
    }
    if (restoreFocus) stage.querySelector('.hero-feature').focus({preventScroll:true});
    syncTimer();
  }
  try {
    let page = 1, total = Infinity;
    while (items.length < total) {
      const response = await HeritageAPI.apiGet('/tu-lieu/', {per_page:50, page});
      if (!response.success || !Array.isArray(response.data)) throw Error('Không tải được tư liệu');
      total = Number(response.pagination?.total ?? response.data.length);
      items.push(...response.data);
      if (!response.data.length) break;
      page++;
    }
    items = [...new Map(items.filter(x => x.trang_thai === 'da_xuat_ban' && x.cap_do_truy_cap === 'open_access').map(x => [x.id, x])).values()];
    if (!items.length) { root.innerHTML = '<p role="status">Chưa có tư liệu công khai.</p>'; return; }
    root.classList.add('home-carousel');
    root.setAttribute('role', 'region'); root.setAttribute('aria-roledescription', 'carousel');
    root.setAttribute('aria-label', 'Khám phá các tư liệu công khai'); root.removeAttribute('aria-live');
    root.innerHTML = `<div class="carousel-viewport" id="home-carousel-slide" role="group" aria-roledescription="slide" tabindex="0" aria-description="Vuốt hoặc dùng phím mũi tên trái, phải để đổi tư liệu."></div><div class="carousel-credit"></div>`;
    focused = root.contains(document.activeElement);
    document.addEventListener('pointerdown', () => { keyboardMode = false; focused = false; syncTimer(); }, true);
    document.addEventListener('keydown', () => { keyboardMode = true; focused = root.contains(document.activeElement); syncTimer(); }, true);
    root.addEventListener('focusin', () => { focused = keyboardMode; syncTimer(); });
    root.addEventListener('focusout', e => { if (!root.contains(e.relatedTarget)) { focused = false; syncTimer(); } });
    document.addEventListener('visibilitychange', () => { if (document.hidden && gesture) finishGesture(null, true); syncTimer(); });
    motion.addEventListener('change', e => { enabled = !e.matches; syncTimer(); });
    const stage = root.querySelector('.carousel-viewport');
    stage.addEventListener('keydown', e => {
      if (e.key === 'ArrowLeft' || e.key === 'ArrowRight') { e.preventDefault(); show(index + (e.key === 'ArrowRight' ? 1 : -1)); }
    });
    stage.addEventListener('dragstart', e => e.preventDefault());
    stage.addEventListener('pointerdown', e => {
      if (!e.isPrimary || (e.pointerType === 'mouse' && e.button !== 0) || gesture) return;
      suppressClickUntil = 0;
      gesture = {id:e.pointerId,x:e.clientX,y:e.clientY,dx:0,dy:0,moved:false,horizontal:false};
      root.classList.add('is-dragging'); root.dataset.dragging = 'true'; syncTimer();
    });
    window.addEventListener('pointermove', e => {
      if (!gesture || e.pointerId !== gesture.id) return;
      gesture.dx = e.clientX - gesture.x; gesture.dy = e.clientY - gesture.y;
      if (Math.hypot(gesture.dx, gesture.dy) >= 8) gesture.moved = true;
      if (!gesture.horizontal && Math.abs(gesture.dx) >= 8 && Math.abs(gesture.dx) > Math.abs(gesture.dy) * 1.5) {
        gesture.horizontal = true;
        try { stage.setPointerCapture(e.pointerId); } catch { /* The pointer may already have been cancelled. */ }
      }
    }, {passive:true});
    function finishGesture(e, cancelled = false) {
      if (!gesture || (e && e.pointerId !== gesture.id)) return;
      const g = gesture; gesture = null;
      if (e && !cancelled) { g.dx = e.clientX - g.x; g.dy = e.clientY - g.y; g.moved ||= Math.hypot(g.dx,g.dy) >= 8; }
      root.classList.remove('is-dragging'); root.dataset.dragging = 'false';
      if (stage.hasPointerCapture(g.id)) stage.releasePointerCapture(g.id);
      if (g.moved) suppressClickUntil = performance.now() + 800;
      stop(); remaining = interval;
      if (!cancelled && Math.abs(g.dx) >= 45 && Math.abs(g.dx) > Math.abs(g.dy) * 1.5) show(index + (g.dx < 0 ? 1 : -1));
      else syncTimer();
    }
    window.addEventListener('pointerup', e => finishGesture(e));
    window.addEventListener('pointercancel', e => finishGesture(e, true));
    stage.addEventListener('lostpointercapture', e => { if (e.target === stage && !stage.hasPointerCapture(e.pointerId)) finishGesture(e, true); });
    window.addEventListener('blur', () => finishGesture(null, true));
    stage.addEventListener('click', e => { if (performance.now() < suppressClickUntil) { e.preventDefault(); e.stopPropagation(); } }, true);
    show(0, false);
    root.dataset.loaded = 'true';
  } catch (error) { root.innerHTML = '<p role="alert">Không tải được tư liệu nổi bật. <a href="kho-tu-lieu.php">Mở kho tư liệu</a></p>'; }
});
