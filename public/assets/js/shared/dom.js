export const $ = (selector) => document.querySelector(selector);
export const $$ = (selector) => Array.from(document.querySelectorAll(selector));

export function toast(message) {
  const node = $('.js-toast');
  node.textContent = message;
  node.classList.add('toast--show');
  window.setTimeout(() => node.classList.remove('toast--show'), 2600);
}
