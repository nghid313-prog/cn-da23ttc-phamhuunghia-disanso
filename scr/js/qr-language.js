(function () {
  'use strict';
  const data = JSON.parse(document.getElementById('qr-language-data').textContent);
  const storageKey = 'heritage.qr.language';
  const narration = document.getElementById('qr-narration');
  let language = 'vi';
  let controller = null;
  const labels = {
    vi: {header:'Tra cứu tư liệu bằng mã QR',errorTitle:'Không thể mở tư liệu',login:'Đăng nhập',accession:'Mã tiếp nhận',
      detail:'Mở hồ sơ tư liệu',share:'Chia sẻ liên kết QR',inputLabel:'Nhập mã QR',lookup:'Tra cứu',videos:'Video tư liệu',sourceVideo:'Xem video tại nguồn',
      placeholder:'Nhập token QR để tra cứu',help:'Khi quét tem bằng camera điện thoại, liên kết sẽ mở trang này. Quyền xem tư liệu được kiểm tra trước khi hiển thị.',
      copied:'Đã sao chép liên kết.',shareError:'Không thể chia sẻ liên kết trên trình duyệt này.'},
    en: {header:'Explore heritage by QR code',errorTitle:'Unable to open material',login:'Sign in',accession:'Accession number',
      detail:'Open full record (Vietnamese)',share:'Share QR link',inputLabel:'Enter QR code',lookup:'Look up',videos:'Material videos',sourceVideo:'Watch video at source',
      placeholder:'Enter a QR token to look up',help:'Scan the label with your phone camera to open this page. Access permissions are checked before material is displayed.',
      copied:'Link copied.',shareError:'Sharing is not available in this browser.'},
  };
  function node(tag, text, className) {
    const el = document.createElement(tag);
    el.textContent = text;
    if (className) el.className = className;
    return el;
  }
  function select(next, remember) {
    if (!['vi','en'].includes(next)) next = 'vi';
    controller?.destroy(); controller = null;
    document.querySelectorAll('video').forEach(video => video.pause());
    language = next;
    if (remember) { try { localStorage.setItem(storageKey, next); } catch (_) {} }
    document.documentElement.lang = next;
    document.querySelectorAll('[data-qr-language]').forEach(button => button.setAttribute('aria-pressed', String(button.dataset.qrLanguage === next)));
    document.querySelectorAll('[data-qr-label]').forEach(el => { el.textContent = labels[next][el.dataset.qrLabel]; });
    document.getElementById('token').placeholder = labels[next].placeholder;
    const error = document.querySelector('[data-qr-error-vi]');
    if (error) error.textContent = next === 'en' ? error.dataset.qrErrorEn : error.dataset.qrErrorVi;
    const shareStatus = document.getElementById('share-status');
    if (shareStatus) shareStatus.textContent = '';
    if (!data) { document.title = (next === 'en' ? 'QR lookup' : 'Tra cứu QR') + ' | Di Sản Số'; return; }
    const item = data[next];
    const content = document.getElementById('qr-content');
    content.lang = next;
    content.hidden = !item.available;
    document.getElementById('qr-translation-missing').hidden = item.available;
    narration.hidden = !item.available;
    content.replaceChildren();
    document.title = (item.available ? item.title : 'English translation is not available yet.') + ' | Di Sản Số';
    document.getElementById('qr-main-image')?.setAttribute('alt', item.available ? item.title : 'Heritage material');
    if (!item.available) { narration.replaceChildren(); return; }
    const title = node('h1', item.title, 'text-3xl font-semibold mt-2');
    title.dataset.qrRead = ''; content.append(title);
    if (item.native) content.append(node('p', item.native, 'text-[#dec0ba] mt-2'));
    content.append(narration);
    const metadata = node('div', '', 'grid sm:grid-cols-2 gap-3 text-sm mt-5'); metadata.id = 'qr-metadata';
    item.metadata.forEach(row => { const p = node('p', ''); p.append(node('strong', row.label), document.createTextNode(' ' + row.value)); metadata.append(p); });
    content.append(metadata);
    const description = node('div', '', 'space-y-5 mt-5'); description.id = 'qr-description';
    item.blocks.forEach(block => description.append(node(block.kind === 'heading' ? 'h2' : 'p', block.text,
      block.kind === 'heading' ? 'text-xl font-semibold pt-2' : 'leading-7 whitespace-pre-line')));
    content.append(description);
    narration.lang = next;
    narration.setAttribute('aria-label', next === 'en' ? 'Listen to this material' : 'Nghe giới thiệu tư liệu');
    controller = (next === 'en' ? HeritageEnglishNarration : HeritageNarration).mount(narration, {
      token: new URL(location.href).searchParams.get('token'), text: item.text, textHash: item.textHash,
    });
  }
  document.querySelectorAll('[data-qr-language]').forEach(button => button.addEventListener('click', () => {
    if (button.dataset.qrLanguage !== language) select(button.dataset.qrLanguage, true);
  }));
  document.querySelector('[data-qr-back]')?.addEventListener('click', () => select('vi', true));
  document.getElementById('share-link')?.addEventListener('click', async () => {
    const status = document.getElementById('share-status');
    try {
      if (navigator.share) await navigator.share({title: document.title, url: location.href});
      else { await navigator.clipboard.writeText(location.href); status.textContent = labels[language].copied; }
    } catch (error) { if (error.name !== 'AbortError') status.textContent = labels[language].shareError; }
  });
  let preferred = 'vi';
  try { preferred = localStorage.getItem(storageKey) || 'vi'; } catch (_) {}
  select(preferred, false);
  window.addEventListener('pagehide', () => controller?.destroy());
  window.addEventListener('pageshow', event => { if (event.persisted) select(language, false); });
})();
