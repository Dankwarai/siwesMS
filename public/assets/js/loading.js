(() => {
  const main = document.querySelector('main');
  if (!main) return;
  let start, stop;
  function clear() {
    clearTimeout(start);
    clearTimeout(stop);
    main.classList.remove('is-loading');
    main.removeAttribute('aria-busy');
  }
  document.addEventListener('click', event => {
    const link = event.target.closest('a.nav-link');
    if (!link || link.target || link.hasAttribute('download') || event.defaultPrevented ||
        event.button !== 0 || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey ||
        link.origin !== location.origin || link.hash) return;
    clear();
    start = setTimeout(() => {
      if (event.defaultPrevented) return;
      main.classList.add('is-loading');
      main.setAttribute('aria-busy', 'true');
      stop = setTimeout(clear, 12000);
    }, 120);
  });
  window.addEventListener('pageshow', clear);
  window.addEventListener('pagehide', clear);
  window.addEventListener('keydown', event => { if (event.key === 'Escape') clear(); });
})();
