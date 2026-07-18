import { api } from '../shared/api.js';
import { $ } from '../shared/dom.js';

export async function checkHealth() {
  const dot = $('.js-health-dot');
  const text = $('.js-health-text');

  if (!dot || !text) {
    return;
  }

  try {
    await api('/health');
    dot.className = 'status__dot status__dot--ok';
    text.textContent = 'API доступен';
  } catch (error) {
    dot.className = 'status__dot status__dot--fail';
    text.textContent = 'API недоступен';
  }
}
