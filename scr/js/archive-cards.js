/* Shared cards for home, search, archive and related records. Content comes from the API. */
(() => {
  'use strict';
  const esc = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const excerpt = value => {
    const text = String(value || '').replace(/^[^\n]{1,80}\n(?=\S)/, '').replace(/\s+/g, ' ').trim();
    return text.length > 190 ? text.slice(0, 190).replace(/\s+\S*$/, '') + '…' : text;
  };
  window.HeritageCards = {
    render(item, heading = 'h3') {
      const tag = heading === 'h2' ? 'h2' : 'h3';
      const href = `chi-tiet-tu-lieu.php?id=${Number(item.id)}`;
      const summary = excerpt(item.dc_description || item.dc_coverage_spatial);
      return `<article class="archive-card">
        <a class="archive-card__image-link" href="${href}" aria-label="${esc(item.ten_tu_lieu)}">
          ${HeritageAPI.renderImage(item.anh_chinh, item.ten_tu_lieu, 'archive-card__image', 'Chưa có ảnh tư liệu')}
        </a>
        <div class="archive-card__body">
          <p class="archive-card__meta">${esc(item.ten_dan_toc)} <span>· ${esc(item.ten_chu_de)}</span></p>
          <${tag} class="archive-card__title"><a href="${href}">${esc(item.ten_tu_lieu)}</a></${tag}>
          ${summary ? `<p class="archive-card__excerpt">${esc(summary)}</p>` : ''}
          ${HeritageMedia.credit(item.anh_chinh, false)}
          <a class="archive-card__read" href="${href}">Đọc câu chuyện <span aria-hidden="true">↗</span><span class="sr-only">: ${esc(item.ten_tu_lieu)}</span></a>
        </div>
      </article>`;
    }
  };
})();
