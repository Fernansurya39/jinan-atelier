// Phones use Kuula's native touch gestures. Wider touch layouts can keep page scrolling over the tour.
export function bindPanorama(frame: HTMLIFrameElement, surface: HTMLElement, toolbar: HTMLElement, mobilePreview?: MediaQueryList) {
  const origin = 'https://kuula.co';
  const touch = matchMedia('(any-pointer: coarse)');
  const phone = matchMedia('(max-width: 599px), (max-height: 599px) and (hover: none) and (pointer: coarse)');
  const fullSource = frame.src;
  const layer = document.createElement('div');
  const mode = document.createElement('button');
  const play = document.createElement('button');
  const tools = document.createElement('div');
  const reduced = matchMedia('(prefers-reduced-motion: reduce)');
  const listeners = new AbortController();
  const options = { signal: listeners.signal };
  layer.className = 'tour-gesture-surface';
  layer.setAttribute('aria-hidden', 'true');
  mode.className = 'tour-input-mode';
  mode.type = 'button';
  mode.textContent = 'Kontrol lengkap';
  mode.setAttribute('aria-pressed', 'false');
  play.type = 'button';
  play.className = 'tour-playback';
  tools.className = 'tour-tools';
  layer.hidden = mode.hidden = play.hidden = true;
  surface.append(layer);
  tools.append(play, mode);
  toolbar.append(tools);

  let frameId: number | undefined;
  let heading: number | undefined;
  let full = false;
  let canChangeMode = false;
  let drag: { id: number; x: number; y: number; heading: number; width: number; horizontal: boolean } | undefined;
  let target: number | undefined;
  let raf = 0;
  let visible = false;
  let holding = false;
  let resumeTimer = 0;
  let lastSpeed: number | undefined;
  function rotate() {
    if (frameId === undefined) return;
    const enabled = toolbar.dataset.rotation ? toolbar.dataset.rotation === 'on' : !reduced.matches;
    const speed = enabled && visible && !document.hidden && !holding ? 0.32 : 0;
    if (speed !== lastSpeed) {
      frame.contentWindow?.postMessage({ kuula: true, uuid: frameId, cmd: 'autorotate', value: speed }, origin);
      lastSpeed = speed;
    }
    play.hidden = false;
    play.textContent = enabled ? 'Jeda putaran' : 'Putar otomatis';
    play.dataset.playing = String(enabled);
  }
  const visibility = new IntersectionObserver(([entry]) => {
    visible = entry.isIntersecting;
    rotate();
  }, { threshold: 0.01 });
  visibility.observe(surface);
  document.addEventListener('visibilitychange', rotate, options);
  reduced.addEventListener('change', () => { delete toolbar.dataset.rotation; rotate(); }, options);
  play.addEventListener('click', () => {
    toolbar.dataset.rotation = play.dataset.playing === 'true' ? 'off' : 'on';
    clearTimeout(resumeTimer);
    holding = false;
    rotate();
  }, options);
  function sendTurn() {
    raf = 0;
    if (target === undefined || frameId === undefined) return;
    frame.contentWindow?.postMessage({ kuula: true, uuid: frameId, cmd: 'heading', value: target }, origin);
    target = undefined;
  }
  function refresh() {
    const compactPreview = mobilePreview?.matches;
    const splitInput = touch.matches && !phone.matches;
    const switchable = compactPreview || splitInput;
    const ready = switchable && heading !== undefined;
    canChangeMode ||= ready;
    mode.hidden = !switchable || !canChangeMode;
    layer.hidden = !splitInput || !ready || full;
    surface.classList.toggle('has-split-input', !layer.hidden);
    mode.setAttribute('aria-pressed', String(full));
    if (compactPreview) {
      mode.textContent = full ? 'Ringkas kontrol' : 'Jelajahi tur';
      mode.title = full ? 'Kembali ke tampilan tur ringkas' : 'Buka kontrol lengkap tur';
    } else {
      mode.textContent = full ? 'Kembali ke geser' : 'Kontrol lengkap';
      mode.title = full ? 'Aktifkan kembali gulir halaman dan geser horizontal' : 'Gunakan semua kontrol dan titik interaktif di dalam tur';
    }
  }
  function updatePlayer() {
    if (mobilePreview) {
      const compact = mobilePreview.matches && !full;
      const url = new URL(fullSource);
      if (compact) {
        url.searchParams.set('chromeless', '1');
        url.searchParams.set('thumbs', '-1');
        url.searchParams.set('info', '0');
        url.searchParams.set('fs', '0');
      }
      if (frame.src !== url.href) {
        frame.classList.remove('is-loaded');
        frameId = undefined;
        heading = undefined;
        lastSpeed = undefined;
        frame.src = url.href;
      }
    }
    refresh();
  }
  window.addEventListener('message', event => {
    const msg = event.data;
    if (event.origin !== origin || event.source !== frame.contentWindow || msg?.kuula !== true) return;
    if (msg.cmd === 'postready' && mobilePreview?.matches) frame.classList.add('is-loaded');
    if (msg.cmd !== 'orientation' || !Number.isFinite(msg.uuid) || !Number.isFinite(msg.data?.heading)) return;
    const first = heading === undefined;
    frameId = msg.uuid;
    heading = msg.data.heading;
    if (first) { refresh(); rotate(); }
  }, options);
  touch.addEventListener('change', refresh, options);
  phone.addEventListener('change', refresh, options);
  mobilePreview?.addEventListener('change', updatePlayer, options);
  mode.addEventListener('click', () => {
    full = !full;
    updatePlayer();
  }, options);
  frame.addEventListener('load', () => {
    if (mobilePreview && !mobilePreview.matches) frame.classList.add('is-loaded');
  }, options);
  updatePlayer();
  layer.addEventListener('pointerdown', event => {
    if (!event.isPrimary || heading === undefined) return;
    drag = { id: event.pointerId, x: event.clientX, y: event.clientY, heading, width: layer.clientWidth, horizontal: false };
    layer.setPointerCapture(event.pointerId);
  }, options);
  layer.addEventListener('pointermove', event => {
    if (!drag || event.pointerId !== drag.id) return;
    const dx = event.clientX - drag.x;
    const dy = event.clientY - drag.y;
    if (!drag.horizontal) {
      if (Math.max(Math.abs(dx), Math.abs(dy)) < 6) return;
      if (Math.abs(dy) >= Math.abs(dx)) { drag = undefined; return; }
      drag.horizontal = true;
      clearTimeout(resumeTimer);
      holding = true;
      rotate();
    }
    target = ((drag.heading - dx * 90 / drag.width) % 360 + 360) % 360;
    if (!raf) raf = requestAnimationFrame(sendTurn);
  }, options);
  function end(event: PointerEvent) {
    if (drag?.id !== event.pointerId) return;
    if (drag.horizontal) resumeTimer = window.setTimeout(() => { holding = false; rotate(); }, 3500);
    drag = undefined;
  }
  layer.addEventListener('pointerup', end, options);
  layer.addEventListener('pointercancel', end, options);
  layer.addEventListener('lostpointercapture', end, options);
  return () => {
    listeners.abort();
    cancelAnimationFrame(raf);
    clearTimeout(resumeTimer);
    visibility.disconnect();
    layer.remove();
    tools.remove();
    surface.classList.remove('has-split-input');
  };
}
