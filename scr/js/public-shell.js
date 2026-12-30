(() => {
  window.HeritageAPI?.updateHeaderAuthUI();
  const main = document.querySelector('main');
  if (main) {
    main.id ||= 'main-content';
    main.setAttribute('tabindex', '-1');
    const skip = document.createElement('a');
    skip.href = '#' + main.id;
    skip.className = 'skip-link';
    skip.textContent = 'Đến nội dung chính';
    document.body.prepend(skip);
  }
  const header = document.querySelector('header');
  const desktopNav = header?.querySelector('nav');
  const currentPage = location.pathname.split('/').pop() || 'index.php';
  desktopNav?.querySelectorAll('a').forEach(link => {
    const active = link.getAttribute('href') === currentPage ||
      (['chi-tiet-tu-lieu.php', 'tim-kiem.php'].includes(currentPage) && link.getAttribute('href') === 'kho-tu-lieu.php');
    if (active) link.setAttribute('aria-current', 'page');
  });
  const headerActions = desktopNav?.nextElementSibling;
  if (header && desktopNav && headerActions) {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'site-menu-button';
    button.setAttribute('aria-label', 'Mở menu');
    button.setAttribute('aria-expanded', 'false');
    button.innerHTML = '<span class="material-symbols-outlined">menu</span>';
    const menu = document.createElement('nav');
    menu.className = 'site-mobile-menu';
    menu.id = 'site-mobile-menu';
    menu.setAttribute('aria-label', 'Menu chính trên điện thoại');
    button.setAttribute('aria-controls', menu.id);
    desktopNav.querySelectorAll('a').forEach(link => menu.append(link.cloneNode(true)));
    if (window.HeritageAPI?.isLoggedIn()) {
      const profile = document.createElement('a');
      profile.href = 'ho-so.php';
      profile.textContent = 'Hồ sơ';
      menu.append(profile);
      if (window.HeritageAPI.hasRole('admin')) {
        const admin = document.createElement('a');
        admin.href = 'admin/index.php';
        admin.textContent = 'Quản trị';
        menu.append(admin);
      }
      const logout = document.createElement('button');
      logout.type = 'button';
      logout.className = 'site-menu-logout';
      logout.textContent = 'Đăng xuất';
      logout.addEventListener('click', () => window.HeritageAPI.handleLogout());
      menu.append(logout);
    } else {
      const login = document.createElement('a');
      login.href = 'dang-nhap.php';
      login.textContent = 'Đăng nhập';
      menu.append(login);
    }
    headerActions.append(button);
    header.append(menu);
    button.addEventListener('click', () => {
      const open = menu.classList.toggle('is-open');
      button.setAttribute('aria-expanded', String(open));
      button.setAttribute('aria-label', open ? 'Đóng menu' : 'Mở menu');
      button.querySelector('span').textContent = open ? 'close' : 'menu';
    });
    document.addEventListener('keydown', event => {
      if (event.key === 'Escape' && menu.classList.contains('is-open')) button.click();
    });
    document.addEventListener('click', event => {
      if (menu.classList.contains('is-open') && !header.contains(event.target)) button.click();
    });
  }

  const slider = document.getElementById('ethnicSlider');
  const featured = document.getElementById('featuredArchivesGrid');
  if (!slider && !featured) return;
  const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const image = (value, alt) => HeritageAPI.renderImage(value, alt, 'w-full object-cover bg-surface-container');
  const get = async path => {
    const response = await fetch(path, {credentials:'same-origin'});
    const result = await response.json();
    if (!response.ok || !result.success) throw new Error('Không thể tải dữ liệu. Vui lòng thử lại.');
    return result.data || [];
  };
  if (slider) {
    slider.innerHTML = '<p role="status">Đang tải danh sách dân tộc...</p>';
    get('api/dan-toc/').then(items => {
      const count = document.getElementById('statTotalEthnics');
      if (count) count.textContent = new Intl.NumberFormat('vi-VN').format(items.length);
      slider.innerHTML = items.length ? items.map(item => `<a class="ethnic-card" href="dan-toc.php?id=${encodeURIComponent(item.id)}">${image(item.anh_dai_dien, item.ten_dan_toc)}<div><h3>${escapeHtml(item.ten_dan_toc)}</h3><p>${escapeHtml(item.dia_ban_cu_tru || item.nhom_ngu_he)}</p><span>Xem tư liệu của dân tộc</span></div></a>`).join('') : '<p role="status">Chưa có dân tộc để hiển thị.</p>';
    }).catch(() => { slider.innerHTML = '<p role="alert">Không tải được danh sách dân tộc. Hãy tải lại trang.</p>'; document.getElementById('statTotalEthnics').textContent = '—'; });
  }
  if (featured) {
    let request = 0;
    const loadFeatured = (topicId = 0, selectedButton = null) => {
      const current = ++request;
      document.querySelectorAll('#homeFilterPills button').forEach(button => {
        const active = button === (selectedButton || document.querySelector('#homeFilterPills button'));
        button.setAttribute('aria-pressed', String(active));
      });
      featured.setAttribute('aria-busy', 'true');
      document.getElementById('home-topic').value = String(topicId);
      featured.innerHTML = '<p role="status">Đang tải tư liệu...</p>';
      get('api/tu-lieu/?per_page=8' + (topicId ? '&chu_de_id=' + topicId : '')).then(items => {
        if (current !== request) return;
        featured.setAttribute('aria-busy', 'false');
        const first = items.find(record => record.anh_chinh) || items[0];
        const stories = (!topicId && items.length > 1 ? items.filter(record => Number(record.id) !== Number(first.id)) : items).slice(0, 4);
        featured.dataset.count = String(stories.length);
        featured.innerHTML = stories.length ? stories.map(item => HeritageCards.render(item)).join('') : '<p role="status">Chưa có tư liệu xuất bản trong chủ đề này. Hãy thử chủ đề khác hoặc chọn Tất cả.</p>';
      }).catch(() => { if (current === request) { featured.setAttribute('aria-busy', 'false'); featured.innerHTML = '<p role="alert">Không tải được tư liệu. Hãy tải lại trang.</p>'; } });
    };
    window.filterHomeFeatured = loadFeatured;
    document.getElementById('home-topic')?.addEventListener('change', event => {
      const value = Number(event.target.value);
      loadFeatured(value, document.querySelector('#homeFilterPills button[data-topic="' + value + '"]'));
    });
    document.querySelector('#homeFilterPills button')?.setAttribute('data-topic', '0');
    loadFeatured();
    const format = number => new Intl.NumberFormat('vi-VN').format(number);
    get('api/chu-de/').then(items => {
      document.getElementById('statTotalFiles').textContent = format(items.length);
      const pills = document.getElementById('homeFilterPills');
      items.forEach(item => {
        const button = document.createElement('button');
        button.type = 'button';
        button.textContent = item.ten_chu_de;
        button.dataset.topic = String(item.id);
        const option = document.createElement('option'); option.value = String(item.id); option.textContent = item.ten_chu_de;
        document.getElementById('home-topic')?.append(option);
        button.setAttribute('aria-pressed', 'false');
        button.addEventListener('click', () => loadFeatured(Number(item.id), button));
        pills.append(button);
      });
    }).catch(() => document.getElementById('statTotalFiles').textContent = '—');
    (async () => {
        const response = await fetch('api/tu-lieu/?per_page=1', {credentials:'same-origin'});
        const result = await response.json();
        if (!response.ok || !result.success) throw Error('stats');
      document.getElementById('statTotalArchives').textContent = format(Number(result.pagination?.total || 0));
    })().catch(() => { document.getElementById('statTotalArchives').textContent = '—'; });
  }
})();
