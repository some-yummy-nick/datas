import { $$ } from '../shared/dom.js';

export function switchView(view) {
  $$('.js-nav-item').forEach((button) => button.classList.toggle('nav__item--active', button.dataset.view === view));
  $$('.js-view').forEach((node) => node.classList.toggle('view--active', node.dataset.viewPanel === view));
}
