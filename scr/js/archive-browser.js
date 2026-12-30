(function () {
  'use strict';

  const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, ch => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
  })[ch]);
  const params = new URLSearchParams(location.search);
  let page = Math.max(1, Number(params.get('page')) || 1);
  const perPage = 12;
  let request = 0;

  document.addEventListener('DOMContentLoaded', async () => {
    HeritageAPI.updateHeaderAuthUI();
    const form = document.getElementById('archive-search-form');
    const query = document.getElementById('archive-query');
    const ethnic = document.getElementById('archive-ethnic');
    const topic = document.getElementById('archive-topic');
    query.value = params.get('q') || '';
    document.getElementById('archive-sort').value = ['newest', 'views', 'name'].includes(params.get('sort')) ? params.get('sort') : 'newest';
    const [ethnicResponse, topicResponse] = await Promise.all([
      HeritageAPI.apiGet('/dan-toc/', {per_page: 100}),
      HeritageAPI.apiGet('/chu-de/')
    ]);
    if (ethnic && ethnicResponse.success && Array.isArray(ethnicResponse.data)) {
      ethnic.innerHTML += ethnicResponse.data.map(item => `<option value="${Number(item.id)}">${escapeHtml(item.ten_dan_toc)}</option>`).join('');
      ethnic.value = params.get('dan_toc_id') || '';
    }
    if (topic && topicResponse.success && Array.isArray(topicResponse.data)) {
      topic.innerHTML += topicResponse.data.map(item => `<option value="${Number(item.id)}">${escapeHtml(item.ten_chu_de)}</option>`).join('');
      topic.value = params.get('chu_de_id') || '';
    }
    document.getElementById('archive-reset').addEventListener('click', () => {
      query.value = ''; ethnic.value = ''; topic.value = ''; document.getElementById('archive-sort').value = 'newest'; page = 1; load();
    });
    document.getElementById('archive-active-filters').addEventListener('click', event => {
      const button = event.target.closest('button[data-filter]'); if (!button) return;
      document.getElementById(button.dataset.filter).value = ''; page = 1; load();
    });
    form.addEventListener('submit', event => { event.preventDefault(); page = 1; load(); });
    [ethnic, topic, document.getElementById('archive-sort')].forEach(control => {
      control?.addEventListener('change', () => { page = 1; load(); });
    });
    load();
  });

  async function load() {
    const current = ++request;
    const grid = document.getElementById('archive-results');
    const query = document.getElementById('archive-query').value.trim();
    const ethnic = document.getElementById('archive-ethnic').value;
    const topic = document.getElementById('archive-topic').value;
    const sort = document.getElementById('archive-sort').value;
    grid.removeAttribute('data-count');
    document.getElementById('archive-suggestions').hidden = true;
    const active = document.getElementById('archive-active-filters');
    const chips = [['archive-query', query, 'Từ khóa'], ['archive-ethnic', ethnic, 'Dân tộc'], ['archive-topic', topic, 'Chủ đề']].filter(([,value]) => value);
    active.hidden = chips.length === 0;
    active.innerHTML = chips.map(([id,value,label]) => {
      const control = document.getElementById(id); const display = control.tagName === 'SELECT' ? control.selectedOptions[0]?.textContent || value : value;
      return `<button type="button" data-filter="${id}" aria-label="Bỏ ${escapeHtml(label.toLowerCase() + ': ' + display)}">${escapeHtml(label + ': ' + display)} <span aria-hidden="true">×</span></button>`;
    }).join('');
    grid.innerHTML = HeritageAPI.renderLoading('Đang tìm tư liệu...');
    grid.setAttribute('aria-busy', 'true');
    const response = await HeritageAPI.apiGet('/tu-lieu/', {
      page, per_page: perPage, q: query, dan_toc_id: ethnic, chu_de_id: topic,
      sort: sort === 'name' ? 'ten_tu_lieu' : sort === 'views' ? 'luot_xem' : 'ngay_xuat_ban',
      dir: sort === 'name' ? 'ASC' : 'DESC'
    });
    if (current !== request) return;
    grid.setAttribute('aria-busy', 'false');
    if (!response.success || !Array.isArray(response.data)) {
      grid.innerHTML = HeritageAPI.renderErrorState(response.error || 'Không thể tải tư liệu.');
      document.getElementById('archive-count').textContent = 'Chưa tải được kết quả. Vui lòng thử lại.';
      document.getElementById('archive-pages').innerHTML = '';
      return;
    }
    const records = response.data;
    grid.dataset.count = String(records.length);
    const pagination = response.pagination || {total: records.length, page: 1, last_page: 1};
    document.getElementById('archive-count').textContent = `${pagination.total} tư liệu phù hợp`;
    grid.innerHTML = records.length ? records.map(item => HeritageCards.render(item, 'h2')).join('') : HeritageAPI.renderEmptyState('Không tìm thấy tư liệu phù hợp. Thử từ khóa khác hoặc bỏ bớt bộ lọc.');
    const pages = document.getElementById('archive-pages');
    pages.innerHTML = Array.from({length: Number(pagination.last_page) > 1 ? Number(pagination.last_page) : 0}, (_, i) => `<button type="button" data-page="${i + 1}" ${Number(pagination.page) === i + 1 ? 'aria-current="page"' : ''} aria-label="Trang ${i + 1}" class="px-3 py-1 rounded ${Number(pagination.page) === i + 1 ? 'bg-primary text-on-primary' : 'bg-surface-container'}">${i + 1}</button>`).join('');
    pages.querySelectorAll('button').forEach(button => button.addEventListener('click', () => {
      page = Number(button.dataset.page);
      load();
    }));
    if (records.length < 3 && (query || ethnic || topic)) {
      const suggestions = document.getElementById('archive-suggestions');
      suggestions.hidden = false;
      suggestions.innerHTML = '<p>Khám phá thêm trong kho</p><a href="kho-tu-lieu.php">Xem tất cả tư liệu <span aria-hidden="true">→</span></a><a href="dan-toc.php">Tìm theo dân tộc</a><a href="chu-de.php">Tìm theo chủ đề</a>';
    }
    const next = new URLSearchParams();
    if (query) next.set('q', query);
    if (ethnic) next.set('dan_toc_id', ethnic);
    if (topic) next.set('chu_de_id', topic);
    if (sort !== 'newest') next.set('sort', sort);
    if (page > 1) next.set('page', String(page));
    history.replaceState(null, '', `${location.pathname}${next.size ? '?' + next : ''}`);
  }
})();
