import { loadActivity } from './js/features/activity.js';
import { addToCart, loadCart } from './js/features/cart.js';
import { currentCatalogQuery, loadProducts } from './js/features/catalog.js';
import { checkHealth } from './js/features/health.js';
import { loadReports } from './js/features/reports.js';
import { runSearch, showSearchDocument } from './js/features/search.js';
import { switchView } from './js/features/navigation.js';
import { api } from './js/shared/api.js';
import { $, $$, toast } from './js/shared/dom.js';
import { pretty } from './js/shared/format.js';
import { state } from './js/shared/state.js';

async function createOrder() {
  const payload = await api('/api/orders', {
    method: 'POST',
    body: JSON.stringify({ user_id: 1, cart_id: state.cartId }),
  });
  state.lastOrderId = payload.data.id;
  $('.js-order-output').textContent = pretty(payload.data);
  await loadCart(state.cartId);
  toast('Заказ создан в MySQL-транзакции');
  await loadProducts(currentCatalogQuery());
  await loadReports();
  await loadActivity();
}

function bindEvents() {
  $$('.js-nav-item').forEach((button) => {
    button.addEventListener('click', () => switchView(button.dataset.view));
  });

  $('.js-refresh-all').addEventListener('click', async () => {
    try {
      await bootstrapData();
      toast('Данные обновлены');
    } catch (error) {
      toast(error.message);
    }
  });

  $('.js-catalog-form').addEventListener('submit', async (event) => {
    event.preventDefault();
    try {
      await loadProducts(currentCatalogQuery());
    } catch (error) {
      toast(error.message);
    }
  });

  $('.js-search-form').addEventListener('submit', async (event) => {
    event.preventDefault();
    try {
      const params = new URLSearchParams(new FormData(event.currentTarget));
      await runSearch(`?${params.toString()}`);
    } catch (error) {
      toast(error.message);
    }
  });

  $('.js-cart-form').addEventListener('submit', async (event) => {
    event.preventDefault();
    try {
      const form = new FormData(event.currentTarget);
      state.cartId = form.get('cart_id') || 'frontend-cart';
      await addToCart(state.cartId, form.get('product_id'), form.get('quantity'));
    } catch (error) {
      toast(error.message);
    }
  });

  $('.js-create-order').addEventListener('click', async () => {
    try {
      await createOrder();
    } catch (error) {
      toast(error.message);
    }
  });

  $('.js-load-activity').addEventListener('click', async () => {
    try {
      await loadActivity();
    } catch (error) {
      toast(error.message);
    }
  });

  document.addEventListener('click', async (event) => {
    const button = event.target.closest('.js-add-product');
    if (!button) {
      return;
    }
    try {
      await addToCart(state.cartId, button.dataset.addProduct, 1);
    } catch (error) {
      toast(error.message);
    }
  });

  document.addEventListener('click', async (event) => {
    const button = event.target.closest('.js-show-document');
    if (!button) {
      return;
    }
    try {
      await showSearchDocument(button.dataset.showDocument, button.dataset.documentTarget);
      toast('JSON документ загружен из Elasticsearch');
    } catch (error) {
      toast(error.message);
    }
  });
}

async function bootstrapData() {
  await checkHealth();
  await Promise.all([
    loadProducts(''),
    runSearch('?q=mechanical'),
    loadCart(state.cartId),
    loadReports(),
    loadActivity(),
  ]);
}

bindEvents();
bootstrapData().catch((error) => {
  toast(error.message);
  console.error(error);
});
