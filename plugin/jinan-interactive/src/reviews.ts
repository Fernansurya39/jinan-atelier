export function attachReviews(gallery: HTMLElement) {
  const track = gallery.querySelector<HTMLElement>('.review-track');
  const controls = gallery.querySelector<HTMLElement>('.review-controls');
  const status = controls?.querySelector<HTMLElement>('.review-position');
  if (!track || !controls || !status) return;
  const count = track.children.length;
  const reduced = matchMedia('(prefers-reduced-motion: reduce)');
  let selected = 0;
  let requested: number | undefined;
  const announce = () => {
    const next = Math.round(track.scrollLeft / track.clientWidth);
    if (next === selected) return;
    selected = next;
    status.textContent = (selected + 1) + ' / ' + count;
  };
  const go = (step: number) => {
    requested = ((requested ?? selected) + step + count) % count;
    track.scrollTo({ left: track.clientWidth * requested, behavior: reduced.matches ? 'instant' : 'smooth' });
  };
  const resetRequest = () => { requested = undefined; };
  controls.hidden = false;
  controls.addEventListener('click', event => {
    const button = (event.target as Element).closest<HTMLButtonElement>('[data-step]');
    if (button) go(Number(button.dataset.step));
  });
  track.addEventListener('keydown', event => {
    if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
    event.preventDefault();
    go(event.key === 'ArrowLeft' ? -1 : 1);
  });
  track.addEventListener('scroll', announce, { passive: true });
  track.addEventListener('scrollend', () => { announce(); resetRequest(); });
  track.addEventListener('pointerdown', resetRequest, { passive: true });
  track.addEventListener('wheel', resetRequest, { passive: true });
}
