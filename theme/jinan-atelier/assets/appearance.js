(() => {
  const key = 'jinan-color-mode';
  const preference = matchMedia('(prefers-color-scheme: dark)');
  const root = document.documentElement;
  if (root.dataset.type === 'service' && 'IntersectionObserver' in window) {
    root.dataset.deferRelief = '';
    document.addEventListener('DOMContentLoaded', () => {
      const sections = document.querySelectorAll('.studio-home .jinan-relief');
      const observer = new IntersectionObserver(entries => {
        for (const entry of entries) {
          if (!entry.isIntersecting) continue;
          entry.target.classList.add('relief-visible');
          observer.unobserve(entry.target);
        }
      }, { rootMargin: '600px 0px' });
      sections.forEach(section => observer.observe(section));
    }, { once: true });
  }
  let chosen;
  function read() {
    try {
      const value = localStorage.getItem(key);
      return value === 'dark' || value === 'light' ? value : undefined;
    } catch { return undefined; }
  }
  function sync() {
    const mode = chosen || (preference.matches ? 'dark' : 'light');
    root.dataset.theme = mode;
    document.querySelectorAll('input[data-theme-toggle]').forEach(input => { input.checked = mode === 'dark'; });
  }
  chosen = read();
  sync();
  try {
    if (!location.hash && !matchMedia('(prefers-reduced-motion: reduce)').matches && !sessionStorage.getItem('jinan-arrival')) {
      root.dataset.arrival = 'loading';
      sessionStorage.setItem('jinan-arrival', 'seen');
    }
  } catch { /* Content is immediately usable when storage is unavailable. */ }
  document.addEventListener('DOMContentLoaded', sync, { once: true });
  document.addEventListener('change', event => {
    if (!(event.target instanceof HTMLInputElement) || !event.target.matches('[data-theme-toggle]')) return;
    chosen = event.target.checked ? 'dark' : 'light';
    sync();
    try { localStorage.setItem(key, chosen); } catch { /* Keep the choice for this page. */ }
  });
  preference.addEventListener('change', sync);
  window.addEventListener('storage', event => {
    if (event.key === key || event.key === null) { chosen = read(); sync(); }
  });
  window.addEventListener('pageshow', event => { if (event.persisted) { chosen = read() || chosen; sync(); } });
})();
