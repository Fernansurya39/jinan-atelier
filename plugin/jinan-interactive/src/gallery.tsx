import React, { useEffect, useLayoutEffect, useRef, useState } from 'react';
import { createRoot } from 'react-dom/client';
import { LazyMotion, domAnimation, m, useReducedMotion } from 'framer-motion';

type Photo = { src: string; srcSet?: string; thumb: string; alt: string };
type GalleryProps = { photos: Photo[]; start: number; title: string; ratio: number; close: () => void };
const scales = [1, 1.5, 2, 3];

function Viewer({ photos, start, title, ratio, close }: GalleryProps) {
  const [index, setIndex] = useState(start);
  const [failedSrc, setFailedSrc] = useState('');
  const [level, setLevel] = useState(0);
  const [nativeFull, setNativeFull] = useState(false);
  const [expanded, setExpanded] = useState(false);
  const dialog = useRef<HTMLDialogElement>(null);
  const shell = useRef<HTMLDivElement>(null);
  const viewport = useRef<HTMLDivElement>(null);
  const drag = useRef<{ x: number; y: number; left: number; top: number } | null>(null);
  const rail = useRef<HTMLDivElement>(null);
  const firstPosition = useRef(true);
  const swipe = useRef<{ x: number; y: number } | null>(null);
  const reduce = useReducedMotion();
  const photo = photos[index];
  const multiple = photos.length > 1;
  const full = nativeFull || expanded;
  const change = (step: number) => { setLevel(0); setIndex(i => (i + step + photos.length) % photos.length); };
  const select = (next: number) => { setLevel(0); setIndex(next); };
  const zoom = (step: number) => setLevel(current => Math.max(0, Math.min(scales.length - 1, current + step)));
  async function toggleFull() {
    if (document.fullscreenElement === shell.current) { await document.exitFullscreen(); return; }
    if (expanded) { setExpanded(false); return; }
    try {
      if (!document.fullscreenEnabled || !shell.current?.requestFullscreen) { setExpanded(true); return; }
      // Browsers allow a dialog's content, but not a dialog itself, in native fullscreen.
      await shell.current.requestFullscreen();
    } catch { setExpanded(true); }
  }
  useEffect(() => {
    const sync = () => setNativeFull(document.fullscreenElement === shell.current);
    document.addEventListener('fullscreenchange', sync);
    return () => document.removeEventListener('fullscreenchange', sync);
  }, []);
  useLayoutEffect(() => {
    const view = viewport.current;
    if (!view) return;
    drag.current = null;
    view.scrollLeft = (view.scrollWidth - view.clientWidth) / 2;
    view.scrollTop = (view.scrollHeight - view.clientHeight) / 2;
  }, [index, level, full]);

  useEffect(() => {
    const element = dialog.current!;
    const overflow = document.documentElement.style.overflow;
    element.showModal();
    document.documentElement.style.overflow = 'hidden';
    return () => { element.close(); document.documentElement.style.overflow = overflow; };
  }, []);

  useEffect(() => {
    const strip = rail.current;
    const active = strip?.children[index] as HTMLButtonElement | undefined;
    if (!strip || !active) return;
    if (strip.contains(document.activeElement)) active.focus({ preventScroll: true });
    const left = strip.scrollLeft + active.getBoundingClientRect().left - strip.getBoundingClientRect().left
      - (strip.clientWidth - active.offsetWidth) / 2;
    strip.scrollTo({ left, behavior: reduce || firstPosition.current ? 'instant' : 'smooth' });
    firstPosition.current = false;
  }, [index, reduce]);

  return <dialog ref={dialog} className={'studio-dialog' + (expanded ? ' is-expanded' : '')} aria-labelledby="studio-viewer-title" data-lenis-prevent
    onCancel={event => { event.preventDefault(); if (full) void toggleFull(); else close(); }}
    onKeyDown={event => {
      if (event.ctrlKey || event.altKey || event.metaKey) return;
      if (event.target === viewport.current && level > 0 && event.key.startsWith('Arrow')) {
        const offsets: Record<string, [number, number]> = { ArrowRight: [64, 0], ArrowLeft: [-64, 0], ArrowUp: [0, -64], ArrowDown: [0, 64] };
        const offset = offsets[event.key];
        if (offset) { viewport.current?.scrollBy(...offset); event.preventDefault(); return; }
      }
      switch (event.key) {
        case '+': case '=': zoom(1); break;
        case '-': zoom(-1); break;
        case '0': setLevel(0); break;
        case 'ArrowRight': if (!multiple) return; change(1); break;
        case 'ArrowLeft': if (!multiple) return; change(-1); break;
        case 'Home': select(0); break;
        case 'End': select(photos.length - 1); break;
        default: return;
      }
      event.preventDefault();
    }}>
    <div ref={shell} className="viewer-shell"><header className="viewer-head">
      <h2 id="studio-viewer-title">{title}</h2>
      <label className="studio-theme-switch" title="Ganti mode terang atau gelap">
        <input type="checkbox" role="switch" aria-label="Mode gelap" data-theme-toggle="" defaultChecked={document.documentElement.dataset.theme === 'dark'} />
        <span className="studio-theme-glyph" aria-hidden="true" />
      </label>
      <button type="button" className="viewer-full" aria-label={full ? 'Keluar layar penuh' : 'Layar penuh'} aria-pressed={full}
        onClick={() => void toggleFull()} title={full ? 'Keluar layar penuh' : 'Layar penuh'}><i aria-hidden="true" /></button>
      <button type="button" className="viewer-close" onClick={close} autoFocus aria-label="Tutup galeri" title="Tutup galeri">×</button>
    </header>
    <figure>
      <div className="viewer-stage" data-zoomed={level > 0 || undefined} style={{ aspectRatio: ratio }}
        onTouchStart={event => {
          const point = event.touches[0];
          swipe.current = event.touches.length === 1 ? { x: point.clientX, y: point.clientY } : null;
        }}
        onTouchCancel={() => { swipe.current = null; }}
        onTouchEnd={event => {
          const origin = swipe.current;
          swipe.current = null;
          if (!origin || !multiple || level > 0 || event.touches.length) return;
          const dx = event.changedTouches[0].clientX - origin.x;
          const dy = event.changedTouches[0].clientY - origin.y;
          if (Math.abs(dx) >= 48 && Math.abs(dx) > Math.abs(dy) * 1.5) change(dx < 0 ? 1 : -1);
        }}>
        <div ref={viewport} className="viewer-viewport" tabIndex={level > 0 ? 0 : undefined}
          role={level > 0 ? 'region' : undefined} aria-label={level > 0 ? 'Foto diperbesar. Gunakan tombol panah untuk menggeser.' : undefined}
          onDoubleClick={() => setLevel(current => current ? 0 : 2)}
          onPointerDown={event => {
            if (event.pointerType !== 'mouse' || event.button !== 0 || !level) return;
            const view = event.currentTarget;
            drag.current = { x: event.clientX, y: event.clientY, left: view.scrollLeft, top: view.scrollTop };
            view.setPointerCapture(event.pointerId);
          }}
          onPointerMove={event => {
            const start = drag.current;
            if (start) event.currentTarget.scrollTo(start.left + start.x - event.clientX, start.top + start.y - event.clientY);
          }}
          onLostPointerCapture={() => { drag.current = null; }}>
        <div className="viewer-canvas" style={{ width: scales[level] * 100 + '%', height: scales[level] * 100 + '%' }}>
        {failedSrc === photo.src ? <a href={photo.src}>Buka gambar asli</a> :
          <LazyMotion features={domAnimation}><m.img key={photo.src} className="viewer-image" src={photo.src} srcSet={level || full ? undefined : photo.srcSet}
            sizes="(max-width: 700px) 94vw, (max-width: 1300px) 90vw, 1170px"
            alt={photo.alt || `Foto ${index + 1} · ${title}`} draggable={false}
            initial={reduce ? false : { opacity: .65 }} animate={{ opacity: 1 }} transition={{ duration: .16 }}
            onError={event => {
              const img = event.currentTarget;
              if (img.hasAttribute('srcset')) { img.removeAttribute('srcset'); img.src = photo.src; }
              else setFailedSrc(photo.src);
            }} /></LazyMotion>}
        </div></div>
        {multiple && <div className="viewer-controls">
          <button type="button" onClick={() => change(-1)} aria-label="Foto sebelumnya"><i className="ja-arrow ja-arrow-left" aria-hidden="true"></i></button>
          <button type="button" onClick={() => change(1)} aria-label="Foto berikutnya"><i className="ja-arrow ja-arrow-right" aria-hidden="true"></i></button>
        </div>}
      </div>
      <figcaption><span aria-live="polite">Foto {index + 1} / {photos.length}</span>{photo.alt && <span className="viewer-caption">{photo.alt}</span>}
        <span className="viewer-zoom" role="group" aria-label="Zoom foto">
          <button type="button" disabled={!level} aria-label="Perkecil foto" onClick={() => zoom(-1)}>−</button>
          <button type="button" aria-label={'Kembalikan ukuran asli, zoom ' + scales[level] * 100 + '%'} onClick={() => setLevel(0)}>{scales[level] * 100}%</button>
          <button type="button" disabled={level === scales.length - 1} aria-label="Perbesar foto" onClick={() => zoom(1)}>+</button>
        </span>
      </figcaption>
    </figure>
    {multiple && <div ref={rail} className="viewer-thumbs" role="group" aria-label="Pilih foto">
      {photos.map((item, i) => <button key={item.src} type="button" tabIndex={i === index ? 0 : -1}
        aria-label={`Lihat foto ${i + 1}${item.alt ? ' · ' + item.alt : ''}`} aria-current={i === index || undefined} onClick={() => select(i)}>
        <img src={item.thumb} srcSet={item.srcSet} sizes="76px" loading="lazy" decoding="async" alt="" draggable={false} />
      </button>)}
    </div>}</div>
  </dialog>;
}

export function openViewer(container: HTMLElement, trigger: HTMLAnchorElement) {
  if (document.querySelector('[data-jinan-viewer]')) return;
  const anchors = [...container.querySelectorAll<HTMLAnchorElement>('a[data-photo]')];
  const start = anchors.indexOf(trigger);
  if (start < 0) return;
  const photos = anchors.map(anchor => {
    const image = anchor.querySelector('img');
    return { src: anchor.href, thumb: anchor.dataset.thumb || image?.src || anchor.href, srcSet: image?.srcset || undefined, alt: image?.alt.trim() || '' };
  });
  const openingImage = trigger.querySelector('img');
  const ratio = openingImage?.naturalHeight ? openingImage.naturalWidth / openingImage.naturalHeight : 1.5;
  const title = container.closest('.studio-project')?.querySelector('h1')?.textContent?.trim()
    || container.closest('.studio-reviews')?.querySelector('h2')?.textContent?.trim() || 'Galeri foto';
  const node = document.createElement('div');
  node.dataset.jinanViewer = '1';
  document.body.append(node);
  const root = createRoot(node);
  const close = () => { root.unmount(); node.remove(); trigger.focus({ preventScroll: true }); };
  root.render(<Viewer photos={photos} start={start} ratio={Math.max(.7, Math.min(2, ratio))} title={title} close={close} />);
}
