(() => {
  'use strict';
  const observeImage = image => {
    if (!(image instanceof HTMLImageElement) || image.dataset.readerObserved) return;
    image.dataset.readerObserved = 'true';
    image.decoding = 'async';
    if (!image.closest('.hero-feature')) image.loading = 'lazy';
    const apply = () => {
      if (!image.naturalWidth) return;
      const portrait = image.naturalHeight > image.naturalWidth * 1.13;
      image.classList.toggle('is-portrait', portrait);
      image.closest('.archive-card__image-link, .hero-feature__media')?.classList.toggle('has-portrait', portrait);
    };
    image.addEventListener('load', apply, {once:true}); apply();
  };
  const scan = root => {
    if (root instanceof HTMLImageElement) observeImage(root);
    root.querySelectorAll?.('.archive-card__image, .hero-feature__image, .detail-image').forEach(observeImage);
  };
  scan(document);
  new MutationObserver(changes => changes.forEach(change => change.addedNodes.forEach(scan)))
    .observe(document.body, {childList:true, subtree:true});
  document.addEventListener('click', event => {
    const link = event.target.closest('a[data-reader-jump]');
    if (!link) return;
    const target = document.getElementById(link.hash.slice(1));
    if (!target) return;
    event.preventDefault();
    target.scrollIntoView({behavior:matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth',block:'start'});
    if (!target.hasAttribute('tabindex')) target.tabIndex = -1;
    target.focus({preventScroll:true});
    history.replaceState(null, '', link.hash);
  });
})();
