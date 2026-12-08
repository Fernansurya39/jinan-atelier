import React, { useState } from 'react';
import { createRoot } from 'react-dom/client';

export function mountPortfolio(section: HTMLElement) {
  const nav = section.querySelector<HTMLElement>('.folio-filter');
  const grid = section.querySelector<HTMLElement>('[data-portfolio-results]');
  const status = section.querySelector<HTMLElement>('[data-portfolio-status]');
  if (!nav || !grid || section.dataset.interactive) return;
  const choices = Array.from(nav.querySelectorAll<HTMLAnchorElement>('[data-filter]'), link => ({
    key: link.dataset.filter!, title: link.textContent || '', href: link.href,
  }));
  const initial = Array.from(grid.children);
  const groups = new Map<string, Element[]>([['all', initial]]);
  const cards = new Map(initial.map(card => [card.getAttribute('data-project-id'), card]));
  const templates = section.querySelectorAll<HTMLTemplateElement>('template[data-portfolio-term]');
  for (const template of templates) {
    for (const card of template.content.children) cards.set(card.getAttribute('data-project-id'), card);
  }
  for (const template of templates) {
    const ids = template.dataset.projects;
    const selected = ids === undefined ? Array.from(template.content.children) : ids.split(',').filter(Boolean).map(id => cards.get(id));
    if (selected.every((card): card is Element => card !== undefined)) groups.set(template.dataset.portfolioTerm!, selected);
  }
  function Filters() {
    const [selected, setSelected] = useState('all');
    const [listView, setListView] = useState(false);
    return <>{choices.map(choice => <a key={choice.key} href={choice.href} data-filter={choice.key}
      aria-current={selected === choice.key ? 'true' : undefined}
      onClick={event => {
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        const source = groups.get(choice.key);
        if (!source) return;
        event.preventDefault();
        grid!.replaceChildren(...source.map(card => card.cloneNode(true)));
        setSelected(choice.key);
        if (status) status.textContent = choice.title + ' · ' + grid!.childElementCount + ' proyek ditampilkan.';
      }}>{choice.title}</a>)}
      <button type="button" className="folio-view" aria-pressed={listView}
        onClick={() => {
          section.classList.toggle('is-list', !listView);
          setListView(!listView);
        }}><span aria-hidden="true" className="folio-view-icon"></span>Tampilan daftar</button>
    </>;
  }
  createRoot(nav).render(<Filters />);
  section.dataset.interactive = 'react';
}

