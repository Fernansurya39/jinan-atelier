export function attachPractice(section: HTMLElement) {
  const stage = section.querySelector<HTMLElement>('.practice-stage');
  const first = stage?.querySelector<HTMLAnchorElement>('a.practice-plate');
  if (!stage || !first || !stage.dataset.initial) return;
  const initial = stage.dataset.initial;
  const plates = new Map<string, HTMLAnchorElement>([[initial, first.cloneNode(true) as HTMLAnchorElement]]);
  for (const template of stage.querySelectorAll<HTMLTemplateElement>('template[data-practice-plate]')) {
    const key = template.dataset.practicePlate;
    const plate = template.content.querySelector<HTMLAnchorElement>('a.practice-plate');
    if (key && plate) plates.set(key, plate);
  }

  const reduced = matchMedia('(prefers-reduced-motion: reduce)');
  const narrow = matchMedia('(max-width: 780px)');
  const index = section.querySelector<HTMLElement>('.practice-index')!;
  const place = (note: HTMLDetailsElement | null) => {
    if (narrow.matches && note) {
      if (stage.parentElement !== note) note.append(stage);
    } else if (!narrow.matches && stage.parentElement !== index.parentElement) {
      index.before(stage);
    }
  };
  const activeNote = () => section.querySelector<HTMLDetailsElement>('.practice-note[open]');
  place(activeNote());
  narrow.addEventListener('change', () => place(activeNote()));
  let visible = first;
  let revision = 0;
  section.addEventListener('toggle', async event => {
    const note = event.target;
    if (!(note instanceof HTMLDetailsElement) || !note.matches('.practice-note') || !note.open) return;
    const change = ++revision;
    const source = plates.get(note.dataset.practiceKey || initial) ?? plates.get(initial)!;
    if (visible.href === source.href) { place(note); return; }
    const next = document.importNode(source, true);
    const image = next.querySelector('img');
    if (!image) return;
    image.loading = 'eager';
    try { await image.decode(); } catch { return; }
    if (revision !== change || !note.open) return;
    // Keep the previous photograph underneath the entrance, then release it.
    const previous = visible;
    previous.inert = true;
    place(note);
    stage.append(next);
    visible = next;
    if (reduced.matches) { previous.remove(); return; }
    const fade = next.animate([{ opacity:0 }, { opacity:1 }], { duration:260, easing:'ease-out' });
    fade.finished.then(() => previous.remove(), () => previous.remove());
  }, true);
}
