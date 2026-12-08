const main = document.querySelector<HTMLElement>('main#content');
const preference = window.matchMedia('(prefers-reduced-motion: reduce)');
const visitedTitles = new WeakSet<HTMLElement>();
let cleanupMotion: (() => void) | undefined;
let generation = 0;

function disconnect() {
  ++generation;
  cleanupMotion?.();
  cleanupMotion = undefined;
}

async function connect() {
  disconnect();
  if (!main || preference.matches) return;
  const current = generation;
  const [{ gsap }, { ScrollTrigger }, { SplitText }, { default: Lenis }] = await Promise.all([
    import('gsap'), import('gsap/ScrollTrigger'), import('gsap/SplitText'), import('lenis'),
  ]);
  if (current !== generation || preference.matches) return;
  gsap.registerPlugin(ScrollTrigger, SplitText);
  const lenis = new Lenis({
    autoRaf: false, smoothWheel: true, lerp: 0.105, syncTouch: false, anchors: false,
    prevent: element => element.matches('dialog, .studio-nav.is-open #studio-menu'),
    // Shift + wheel is a horizontal gallery gesture even on mice that report deltaY.
    virtualScroll: ({ event }) => !(event.type === 'wheel' && event.shiftKey
      && event.target instanceof Element && event.target.closest('[data-lenis-prevent-horizontal]')),
  });
  let frame = 0;
  let previous = 0;
  let clock = 1;
  lenis.raf(clock);
  const tick = (now: number) => {
    frame = 0;
    if (lenis.isScrolling !== 'smooth') return;
    // Retain Lenis's animation clock across wheel bursts without counting idle time.
    clock += Math.min(now - previous, 64);
    previous = now;
    lenis.raf(clock);
    if (lenis.isScrolling === 'smooth') frame = requestAnimationFrame(tick);
  };
  function wake() {
    if (frame) return;
    previous = performance.now();
    frame = requestAnimationFrame(tick);
  }
  lenis.on('scroll', ScrollTrigger.update);
  lenis.on('virtual-scroll', ({ event }) => { if (event.type === 'wheel') wake(); });

  function followFragment(event: MouseEvent) {
    if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    const link = event.target instanceof Element ? event.target.closest<HTMLAnchorElement>('a[href*="#"]') : null;
    if (!link || link.hasAttribute('download') || (link.target && link.target !== '_self') || link.matches('.skip-link')) return;
    const url = new URL(link.href);
    if (!url.hash || url.origin !== location.origin || url.pathname !== location.pathname || url.search !== location.search) return;
    let id: string;
    try { id = decodeURIComponent(url.hash.slice(1)); } catch { return; }
    const target = document.getElementById(id);
    if (!target) return;
    event.preventDefault();
    if (url.hash !== location.hash) history.pushState(history.state, '', url.hash);
    if (target.tabIndex < 0 && !target.hasAttribute('tabindex')) {
      target.setAttribute('tabindex', '-1');
      target.addEventListener('blur', () => target.removeAttribute('tabindex'), { once: true });
    }
    target.focus({ preventScroll: true });
    lenis.scrollTo(target);
    wake();
  }
  document.addEventListener('click', followFragment);

  let reveals: IntersectionObserver | undefined;
  const ctx = gsap.context(context => {
    const candidates = main.querySelectorAll<HTMLElement>([
      '.jinan-profile .studio-page > .studio-section:first-of-type > .wp-block-group__inner-container > .studio-group',
      '.studio-activity .studio-card', '.atelier-services article', '.atelier-project-grid .studio-card',
      '.studio-archive .studio-card', '.studio-project .studio-gallery-track > .studio-frame',
    ].join(','));
    if (candidates.length && !document.body.classList.contains('search-results')) {
      let initial = true;
      reveals = new IntersectionObserver(entries => {
        const entering = entries.filter(entry => entry.isIntersecting).map(entry => entry.target);
        entering.forEach(node => reveals?.unobserve(node));
        if (!initial && entering.length) context.add(() => {
          gsap.from(entering, { opacity: .68, y: 12, duration: .53,
            stagger: { amount: Math.min(.12, (entering.length - 1) * .04) },
            ease: 'power2.out', clearProps: 'opacity,transform' });
        });
        initial = false;
      });
      candidates.forEach(node => reveals!.observe(node));
    }
    const heroImage = main.querySelector('.atelier-plate img, .studio-hero-image img');
    if (heroImage) gsap.from(heroImage, { scale: 1.022, duration: 1.45, ease: 'sine.out', clearProps: 'transform' });
    const headings = new Set(main.querySelectorAll<HTMLElement>('h1'));
    if (main.classList.contains('studio-home')) {
      for (const section of main.querySelectorAll(':scope > section')) {
        const heading = section.querySelector<HTMLElement>('h2');
        if (heading) headings.add(heading);
      }
    }
    for (const heading of headings) {
      if (visitedTitles.has(heading) || heading.querySelector('a, button') || heading.closest('[data-moment]')) continue;
      if (heading.id === 'atelier-headline') {
        const initial = getComputedStyle(heading);
        const alreadyVisible = initial.animationName === 'studio-title-fallback' && initial.opacity === '1'
          && heading.getBoundingClientRect().top < window.innerHeight;
        heading.classList.add('studio-title-ready');
        if (alreadyVisible) { visitedTitles.add(heading); continue; }
      }
      const split = SplitText.create(heading, {
        type: 'words', tag: 'span', wordsClass: 'studio-title-word', aria: 'auto', ignore: '.atelier-eyebrow',
      });
      gsap.from(split.words, {
        opacity: 0, yPercent: 22, duration: 0.74, ease: 'power2.out',
        stagger: { amount: Math.min(0.40, 0.075 * Math.max(0, split.words.length - 1)) },
        scrollTrigger: { trigger: heading, start: 'top 94%', once: true },
        onStart: () => { visitedTitles.add(heading); },
        onComplete: () => { split.revert(); },
      });
    }
    for (const node of main.querySelectorAll<HTMLElement>('[data-count]')) {
      const value = Number(node.dataset.count);
      const state = { n: 0 };
      gsap.to(state, {
        n: value, duration: 0.55, snap: { n: 1 },
        scrollTrigger: { trigger: node, start: 'top bottom', once: true },
        onUpdate: () => { node.textContent = String(state.n); },
      });
    }
  }, main);
  cleanupMotion = () => {
    reveals?.disconnect();
    document.removeEventListener('click', followFragment);
    if (frame) cancelAnimationFrame(frame);
    lenis.destroy();
    ctx.revert();
    main.querySelectorAll<HTMLElement>('[data-count]').forEach(node => { node.textContent = node.dataset.count!; });
  };
}

// The HTML titles, links and native scrolling are already usable before enhancement.
const start = () => { void connect().catch(disconnect); };
if (main) {
  preference.addEventListener('change', start);
  window.addEventListener('pagehide', disconnect);
  window.addEventListener('pageshow', event => { if (event.persisted) start(); });
  start();
}
