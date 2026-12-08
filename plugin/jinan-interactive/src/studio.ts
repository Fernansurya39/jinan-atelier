import { attachExhibit, attachEmbedInput } from './exhibit';
import { bindPanorama } from './panorama';
import { attachReviews } from './reviews';
import { attachPractice } from './practice';
const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');

function attachGalleries() {
  const galleries = document.querySelectorAll<HTMLElement>('[data-jinan-gallery]');
  for (const gallery of galleries) {
    if (gallery.dataset.ready) continue;
    gallery.dataset.ready = '1';
    const track = gallery.querySelector<HTMLElement>('.studio-gallery-track');
    const controls = gallery.querySelector<HTMLElement>('.studio-slider-controls');
    if (track && controls) {
      controls.hidden = false;
      controls.addEventListener('click', event => {
        const button = (event.target as Element).closest<HTMLButtonElement>('[data-scroll]');
        const [first, second] = track.children;
        if (button && first instanceof HTMLElement && second instanceof HTMLElement) {
          track.scrollBy({ left: Number(button.dataset.scroll) * (second.offsetLeft - first.offsetLeft), behavior: reduced.matches ? 'instant' : 'smooth' });
        }
      });
    }
    gallery.addEventListener('click', async event => {
      const link = (event.target as Element).closest<HTMLAnchorElement>('a[data-photo]');
      if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
      event.preventDefault();
      try {
        const { openViewer } = await import('./gallery');
        openViewer(gallery, link);
      } catch { window.location.assign(link.href); }
    });
  }
}

function attachForm() {
  const form = document.querySelector<HTMLFormElement>('[data-jinan-form]');
  if (!form || form.dataset.ready) return;
  form.dataset.ready = '1';
  form.addEventListener('input', event => {
    const field = event.target;
    if (field instanceof HTMLInputElement || field instanceof HTMLTextAreaElement) {
      field.setCustomValidity('');
      field.removeAttribute('aria-invalid');
    }
  });
  form.addEventListener('submit', async event => {
    event.preventDefault();
    const button = form.querySelector<HTMLButtonElement>('[type=submit]')!;
    const status = form.querySelector<HTMLElement>('[role=status]')!;
    if (button.disabled || !form.reportValidity()) return;
    button.disabled = true;
    status.textContent = 'Mengirim…';
    try {
      const response = await fetch(form.action, { method: 'POST', body: new FormData(form), credentials: 'same-origin' });
      const result = await response.json();
      const message = typeof result?.data?.message === 'string' ? result.data.message : '';
      const plain = new DOMParser().parseFromString(message, 'text/html').body.textContent;
      status.textContent = plain || (result.success ? 'Pesan terkirim.' : 'Pengiriman gagal. Periksa isian Anda.');
      if (result.success) form.reset();
      else {
        for (const [key, value] of Object.entries(result.data?.errors || {})) {
          const field = form.elements.namedItem('form_fields[' + key + ']');
          if ((field instanceof HTMLInputElement || field instanceof HTMLTextAreaElement) && typeof value === 'string') {
            field.setCustomValidity(new DOMParser().parseFromString(value, 'text/html').body.textContent || 'Periksa isian ini.');
            field.setAttribute('aria-invalid', 'true');
          }
        }
        form.reportValidity();
      }
    } catch { status.textContent = 'Pesan belum terkonfirmasi. Periksa koneksi Anda.'; }
    finally { button.disabled = false; }
  });
}

function attachVideos() {
  for (const link of document.querySelectorAll<HTMLAnchorElement>('.studio-video-link')) {
    const url = new URL(link.href);
    const id = url.hostname === 'youtu.be' ? url.pathname.slice(1) : url.searchParams.get('v') || url.pathname.split('/embed/')[1];
    if (!id || !/^[a-zA-Z0-9_-]{11}$/.test(id)) continue;
    const poster = 'https://i.ytimg.com/vi/' + id + '/';
    link.style.setProperty('--ja-video-poster', 'url("' + poster + 'hqdefault.jpg")');
    link.style.setProperty('--ja-video-poster-small', 'url("' + poster + 'mqdefault.jpg")');
    link.addEventListener('click', event => {
      if (event.metaKey || event.ctrlKey) return;
      event.preventDefault();
      const frame = document.createElement('iframe');
      frame.src = 'https://www.youtube.com/embed/' + id + '?autoplay=1';
      frame.title = link.getAttribute('aria-label') || link.textContent || 'Video';
      frame.allow = 'autoplay; fullscreen; picture-in-picture';
      frame.allowFullscreen = true;
      link.replaceWith(frame);
      frame.focus();
    });
  }
}

const exhibit = document.querySelector<HTMLElement>('[data-exhibit]');
if (exhibit) attachExhibit(exhibit);
const portfolio = document.querySelector<HTMLElement>('[data-portfolio]');
if (portfolio) {
  const load = () => import('./portfolio').then(module => module.mountPortfolio(portfolio)).catch(() => { /* The category links remain usable. */ });
  if ('IntersectionObserver' in window) {
    const observer = new IntersectionObserver(([entry]) => { if (entry.isIntersecting) { observer.disconnect(); void load(); } }, { rootMargin: '700px' });
    observer.observe(portfolio);
  } else { void load(); }
}

attachGalleries();
document.querySelectorAll<HTMLElement>('.review-stories').forEach(attachReviews);
document.querySelectorAll<HTMLElement>('.practice-section').forEach(attachPractice);
attachForm();
attachVideos();

const hero = document.querySelector<HTMLElement>('[data-hero-slides]');
const heroControls = document.querySelector<HTMLElement>('.studio-hero-controls');
if (hero && heroControls) {
  const current = hero.querySelector('img');
  const slides = [...hero.querySelectorAll('template')].map(template => template.content.querySelector('img')).filter((image): image is HTMLImageElement => !!image);
  if (current && slides.length) {
    slides.unshift(current.cloneNode(true) as HTMLImageElement);
    let index = 0;
    heroControls.hidden = false;
    heroControls.addEventListener('click', event => {
      const button = (event.target as Element).closest<HTMLElement>('[data-hero-step]');
      if (!button) return;
      index = (index + Number(button.dataset.heroStep) + slides.length) % slides.length;
      hero.querySelector('img')?.replaceWith(slides[index].cloneNode(true));
      heroControls.querySelector('[aria-live]')!.textContent = (index + 1) + ' / ' + slides.length;
    });
  }
}

for (const viewport of document.querySelectorAll<HTMLElement>('.studio-vr')) {
  const frame = viewport.querySelector('iframe');
  const status = viewport.querySelector<HTMLElement>('[role=status]');
  const toolbar = viewport.querySelector<HTMLElement>('figcaption');
  if (frame?.parentElement && toolbar) bindPanorama(frame, frame.parentElement, toolbar);
  if (frame && status) {
    const observer = new IntersectionObserver(entries => { if (entries[0].isIntersecting) status.hidden = false; });
    observer.observe(viewport);
    frame.addEventListener('load', () => { status.hidden = true; observer.disconnect(); }, { once: true });
    // A cross-origin frame may already have loaded before the module starts.
    window.addEventListener('load', () => { status.hidden = true; observer.disconnect(); }, { once: true });
  }
}

for (const surface of document.querySelectorAll<HTMLElement>('.studio-embedded-map')) {
  const button = surface.querySelector<HTMLButtonElement>('.studio-vr-toggle');
  if (button) attachEmbedInput(surface, button, 'Aktifkan peta');
}
