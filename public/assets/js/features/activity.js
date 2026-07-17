import { api } from '../shared/api.js';
import { $ } from '../shared/dom.js';
import { escapeHtml, pretty } from '../shared/format.js';

export async function loadActivity() {
  const payload = await api('/api/users/1/activity');
  const rows = payload.data || [];
  const list = $('.js-activity-list');

  if (rows.length === 0) {
    list.innerHTML = '<div class="empty-state">Событий для user_id=1 пока нет</div>';
    return;
  }

  list.innerHTML = rows.map((row) => `
    <article class="activity-item">
      <div class="section-head">
        <div>
          <h3>${escapeHtml(row.type || 'event')}</h3>
          <p>${escapeHtml(pretty(row.payload || {}))}</p>
        </div>
      </div>
    </article>
  `).join('');
}
