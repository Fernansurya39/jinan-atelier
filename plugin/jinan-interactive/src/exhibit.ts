import { bindPanorama } from './panorama';
// Cross-origin viewers receive the wheel and touch stream before the parent page.
// Maps receive input only after activation; panoramas support direct dragging.
export function attachEmbedInput(surface: HTMLElement, button: HTMLButtonElement, label: string) {
  function setActive(active: boolean) {
    const frame = surface.querySelector('iframe');
    button.hidden = !frame;
    if (frame) frame.inert = !active;
    button.setAttribute('aria-pressed', String(active));
    button.textContent = active ? 'Selesai menjelajah' : label;
  }
  button.addEventListener('click', () => setActive(button.getAttribute('aria-pressed') !== 'true'));
  const observer = new IntersectionObserver(([entry]) => {
    if (!entry.isIntersecting && button.getAttribute('aria-pressed') === 'true') setActive(false);
  });
  observer.observe(surface);
  setActive(false);
}

export function attachExhibit(panel: HTMLElement) {
  const frame = panel.querySelector<HTMLElement>('.atelier-arch');
  const first = frame?.querySelector<HTMLElement>('.atelier-plate');
  const controls = panel.querySelector<HTMLElement>('.atelier-switch');
  if (!frame || !first || !controls) return;

  const hero = panel.closest<HTMLElement>('.has-panorama');
  const intro = hero?.querySelector<HTMLElement>('.atelier-intro');
  const toggle = panel.querySelector<HTMLButtonElement>('.atelier-panorama-toggle');
  const phone = matchMedia('(max-width: 599px)');
  let inView = false;
  let releaseTour: (() => void) | undefined;
  function mountTour() {
    const template = frame?.querySelector<HTMLTemplateElement>('.atelier-tour-cover template[data-live-tour]');
    if (!template) return;
    const viewer = template.content.querySelector('iframe')?.cloneNode(true) as HTMLIFrameElement | undefined;
    if (!viewer) return;
    const surface = template.parentElement;
    const toolbar = panel.querySelector<HTMLElement>('.atelier-tour-credit');
    if (surface && toolbar) releaseTour = bindPanorama(viewer, surface, toolbar, phone);
    template.replaceWith(viewer);
  }
  function showIntro(show: boolean) {
    if (!hero || !intro || !toggle) return;
    hero.classList.toggle('is-exploring', !show);
    intro.inert = !show;
    toggle.hidden = !frame?.querySelector('.atelier-tour-cover');
    toggle.setAttribute('aria-expanded', String(show));
    toggle.textContent = show ? 'Sembunyikan teks' : 'Tampilkan teks';
  }
  toggle?.addEventListener('click', () => showIntro(toggle.getAttribute('aria-expanded') !== 'true'));
  phone.addEventListener('change', () => { if (phone.matches) showIntro(true); });
  showIntro(true);
  if (hero) {
    const tourVisibility = new IntersectionObserver(([entry]) => {
      inView = entry.isIntersecting;
      if (inView) mountTour();
      else showIntro(true);
    });
    tourVisibility.observe(frame);
  }

  const credit = panel.querySelector<HTMLElement>('.atelier-tour-credit');
  const name = credit?.querySelector<HTMLAnchorElement>('.atelier-tour-name');
  const kicker = credit?.querySelector<HTMLElement>('.atelier-tour-kicker');
  const source = credit?.querySelector<HTMLAnchorElement>('.atelier-tour-source');
  const tourName = name?.textContent || '';
  const tourUrl = name?.href || '';
  const tourLabel = kicker?.textContent || '';
  const templates = [...frame.querySelectorAll<HTMLTemplateElement>(':scope > template[data-exhibit-template]')];
  const plates = [first.cloneNode(true), ...templates.map(item => item.content.firstElementChild)]
    .filter((item): item is HTMLElement => item instanceof HTMLElement);
  if (plates.length < 2) return;

  const reduced = matchMedia('(prefers-reduced-motion: reduce)');
  const position = controls.querySelector('[data-exhibit-position]');
  let visible = 0;
  let requested = 0;
  let request = 0;
  let fade: Animation | undefined;
  reduced.addEventListener('change', () => { if (reduced.matches) fade?.finish(); });
  controls.hidden = false;

  controls.addEventListener('click', async event => {
    const button = (event.target as Element).closest<HTMLButtonElement>('[data-direction]');
    if (!button) return;
    const revision = ++request;
    requested = (requested + Number(button.dataset.direction) + plates.length) % plates.length;
    if (requested === visible) return;

    // Template contents belong to an inert document. Import before decoding.
    const next = document.importNode(plates[requested], true);
    const image = next.querySelector('img');
    if (image) image.loading = 'eager';
    // Keep the current project visible and actionable until its successor has pixels.
    if (image && (!image.complete || !image.naturalWidth)) {
      try { await image.decode(); }
      catch { if (revision === request) requested = visible; return; }
    }
    if (revision !== request) return;
    const current = frame.querySelector<HTMLElement>('.atelier-plate');
    if (!current) return;
    fade?.finish();
    const previous = current.querySelector<HTMLImageElement>('img');
    const displayedSource = previous?.currentSrc;
    releaseTour?.();
    releaseTour = undefined;
    current.replaceWith(next);
    showIntro(true);
    if (inView) mountTour();
    visible = requested;
    if (hero && name && kicker && source) {
      const photoLink = next instanceof HTMLAnchorElement ? next : null;
      name.textContent = photoLink?.querySelector('strong')?.textContent || tourName;
      name.href = photoLink?.href || tourUrl;
      kicker.textContent = photoLink?.querySelector('small')?.textContent || tourLabel;
      source.hidden = !!photoLink;
    }
    if (position) position.textContent = String(visible + 1).padStart(2, '0') + ' / ' + String(plates.length).padStart(2, '0');
    if (previous && image && !reduced.matches) {
      previous.classList.add('atelier-outgoing-photo');
      previous.alt = '';
      previous.setAttribute('aria-hidden', 'true');
      previous.removeAttribute('srcset');
      if (displayedSource) previous.src = displayedSource;
      next.append(previous);
      fade = previous.animate([{ opacity: 1 }, { opacity: 0 }], {
        duration: 620, easing: 'cubic-bezier(.37,0,.25,1)', fill: 'forwards'
      });
      fade.finished.then(() => previous.remove(), () => previous.remove());
    }
  });
}
