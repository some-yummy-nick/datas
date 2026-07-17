import { api } from '../shared/api.js';
import { $ } from '../shared/dom.js';
import { escapeHtml, formatMoney } from '../shared/format.js';
import { state } from '../shared/state.js';

export async function loadProducts(query = '') {
  const payload = await api(`/api/products${query}`);
  state.products = payload.data || [];
  $('.js-catalog-cache').textContent = `cache: ${payload.cache || 'unknown'}`;
  renderProducts(state.products);
}

export function currentCatalogQuery() {
  const form = new FormData($('.js-catalog-form'));
  const params = new URLSearchParams();
  for (const [key, value] of form.entries()) {
    if (value !== '') {
      params.set(key, value);
    }
  }
  const query = params.toString();
  return query ? `?${query}` : '';
}

function renderProducts(products) {
  const grid = $('.js-product-grid');
  if (products.length === 0) {
    grid.innerHTML = '<div class="empty-state">Товары не найдены</div>';
    return;
  }

  grid.innerHTML = products.map((product) => `
    <article class="product-card">
      <header class="product-card__head">
        <div>
          <strong class="product-card__title">${escapeHtml(product.name)}</strong>
          <div class="meta-line">${escapeHtml(product.brand)} · ${escapeHtml(product.category_name)}</div>
        </div>
        <span class="pill">ID ${product.id}</span>
      </header>
      <small class="product-card__description">${escapeHtml(product.description)}</small>
      <div class="metric-grid">
        <div class="metric"><span>Цена</span><strong>${formatMoney(product.price)}</strong></div>
        <div class="metric"><span>Рейтинг</span><strong>${product.rating}</strong></div>
        <div class="metric"><span>Остаток</span><strong>${product.quantity}</strong></div>
      </div>
      <div class="card-actions">
        <button class="button button--secondary js-add-product" type="button" data-add-product="${product.id}">В корзину</button>
        <button class="button button--secondary js-show-document" type="button" data-show-document="${product.id}" data-document-target="catalog">JSON</button>
      </div>
    </article>
  `).join('');
}
