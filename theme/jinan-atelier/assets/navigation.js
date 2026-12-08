(() => {
  const button = document.querySelector('.studio-menu-toggle');
  const list = document.querySelector('#studio-menu');
  if (!button || !list) return;
  const nav = button.closest('nav');
  button.hidden = false;
  nav.classList.add('has-menu');
  function toggle(open) {
    button.setAttribute('aria-expanded', String(open));
    nav.classList.toggle('is-open', open);
  }
  button.addEventListener('click', () => toggle(!nav.classList.contains('is-open')));
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && nav.contains(document.activeElement)) {
      toggle(false);
      button.offsetWidth ? button.focus() : document.activeElement.blur();
    }
  });
  document.addEventListener('click', event => { if (!nav.contains(event.target)) toggle(false); });
  matchMedia('(min-width: 901px)').addEventListener('change', () => toggle(false));
})();

(() => {
  const search = document.querySelector('.studio-search');
  const trigger = search?.querySelector('summary');
  const form = search?.querySelector('form');
  const field = form?.querySelector('[type="search"]');
  if (!trigger || !field) return;

  const motion = matchMedia('(prefers-reduced-motion: reduce)');
  const closed = { opacity: 0, transform: 'translateY(-7px) scale(.985)' };
  const opened = { opacity: 1, transform: 'none' };
  let expanded = search.open;
  let transition;

  function toggle(open, restoreFocus = false) {
    if (open === expanded) return;
    expanded = open;
    const style = getComputedStyle(form);
    const start = search.open ? { opacity: style.opacity, transform: style.transform } : closed;
    if (transition) {
      transition.onfinish = null;
      transition.cancel();
    }
    transition = undefined;
    trigger.setAttribute('aria-expanded', String(open));
    if (open) {
      search.open = true;
      form.inert = false;
      field.focus({ preventScroll: true });
    } else {
      if (restoreFocus) trigger.focus({ preventScroll: true });
      form.inert = true;
    }
    function finish() {
      search.open = expanded;
      form.inert = false;
      transition = undefined;
    }
    if (motion.matches || !form.animate) {
      finish();
      return;
    }
    transition = form.animate([start, open ? opened : closed], {
      duration: open ? 220 : 150, easing: open ? 'cubic-bezier(.2,.72,.25,1)' : 'ease-in',
    });
    transition.onfinish = finish;
  }

  trigger.addEventListener('click', event => {
    event.preventDefault();
    toggle(!expanded, expanded);
  });
  search.addEventListener('keydown', event => {
    if (expanded && event.key === 'Escape') {
      event.preventDefault();
      toggle(false, true);
    }
  });
  search.addEventListener('focusout', event => {
    if (event.relatedTarget && !search.contains(event.relatedTarget)) toggle(false);
  });
  document.addEventListener('click', event => {
    if (!search.contains(event.target)) toggle(false);
  });
  motion.addEventListener('change', () => { if (motion.matches) transition?.finish(); });
})();
