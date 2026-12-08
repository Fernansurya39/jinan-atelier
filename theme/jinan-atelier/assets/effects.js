(() => {
  const root = document.documentElement;
  const reduced = matchMedia('(prefers-reduced-motion: reduce)');
  const dismiss = () => {
    if (root.dataset.arrival === 'loading') root.dataset.arrival = 'ready';
  };
  if (root.dataset.arrival) {
    const ready = () => requestAnimationFrame(() => requestAnimationFrame(dismiss));
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', ready, { once: true });
    else ready();
    window.addEventListener('pageshow', dismiss, { once: true });
    for (const type of ['pointerdown', 'wheel', 'keydown']) window.addEventListener(type, dismiss, { once: true, passive: true });
  }

  const mist = document.querySelector('.studio-scroll-mist');
  let idle = 0;
  let lastScroll = 0;
  function settle() { clearTimeout(idle); idle = 0; mist?.classList.remove('visible'); }
  function checkIdle() {
    const remaining = 140 - (performance.now() - lastScroll);
    if (remaining > 1) idle = setTimeout(checkIdle, remaining);
    else settle();
  }
  document.addEventListener('scroll', () => {
    if (reduced.matches || !mist) return;
    if (window.scrollY <= 12) { settle(); return; }
    lastScroll = performance.now();
    if (!idle) { mist.classList.add('visible'); idle = setTimeout(checkIdle, 140); }
  }, { passive: true });
  window.addEventListener('pagehide', settle);
  reduced.addEventListener('change', () => { if (reduced.matches) { dismiss(); settle(); } });

  document.addEventListener('click', event => {
    if (reduced.matches || event.button !== 0 || !(event.target instanceof Element)) return;
    const control = event.target.closest('button, a[href], summary, label.studio-theme-switch');
    if (!control || control.matches(':disabled')) return;
    const host = document.fullscreenElement || control.closest('dialog[open]') || document.body;
    const pulse = document.createElement('i');
    pulse.className = 'studio-click-ring';
    pulse.setAttribute('aria-hidden', 'true');
    let x = event.clientX, y = event.clientY;
    if (!event.detail) {
      const rect = control.getBoundingClientRect();
      x = rect.left + rect.width / 2; y = rect.top + rect.height / 2;
    }
    if (host !== document.body) {
      const rect = host.getBoundingClientRect();
      pulse.style.position = 'absolute';
      x += host.scrollLeft - rect.left - host.clientLeft;
      y += host.scrollTop - rect.top - host.clientTop;
    }
    pulse.style.left = x + 'px'; pulse.style.top = y + 'px';
    host.append(pulse);
    setTimeout(() => pulse.remove(), 560);
  }, { capture: true, passive: true });
})();
