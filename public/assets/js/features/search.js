import { api } from '../shared/api.js';
import { $ } from '../shared/dom.js';
import { escapeHtml, formatMoney, pretty } from '../shared/format.js';

export async function runSearch(query = '?q=mechanical') {
  const payload = await api(`/api/search${query}`);
  const hits = payload.data?.hits?.hits || [];
  const results = $('.js-search-results');
  if (hits.length === 0) {
    results.innerHTML = '<div class="empty-state">Совпадений нет</div>';
    return;
  }

  results.innerHTML = hits.map((hit) => {
    const source = hit._source;
    const name = hit.highlight?.name?.[0] || escapeHtml(source.name);
    const description = hit.highlight?.description?.[0] || escapeHtml(source.description);
    return `
      <article class="result-card">
        <div class="section-head">
          <div>
            <h3>${name}</h3>
            <p>${description}</p>
          </div>
          <span class="pill">score ${Number(hit._score || 0).toFixed(2)}</span>
        </div>
        <div class="meta-line">${escapeHtml(source.brand)} · ${escapeHtml(source.category)} · ${formatMoney(source.price)}</div>
        <div class="card-actions card-actions--compact">
          <button class="button button--secondary js-show-document" type="button" data-show-document="${source.id}" data-document-target="search">JSON</button>
        </div>
      </article>
    `;
  }).join('');
}

export async function showSearchDocument(productId, target = 'catalog') {
  const payload = await api(`/api/search/doc/${productId}`);
  const output = target === 'search' ? $('.js-search-document-output') : $('.js-document-output');
  const label = target === 'search' ? $('.js-search-document-label') : $('.js-document-label');
  label.textContent = `products/_doc/${productId}`;
  output.textContent = pretty(payload.data);
}
