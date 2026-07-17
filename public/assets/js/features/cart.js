import { api } from '../shared/api.js';
import { $, toast } from '../shared/dom.js';
import { pretty } from '../shared/format.js';

export async function addToCart(cartId, productId, quantity) {
  const payload = await api('/api/cart/items', {
    method: 'POST',
    body: JSON.stringify({ cart_id: cartId, product_id: Number(productId), quantity: Number(quantity) }),
  });
  $('.js-cart-output').textContent = pretty(payload.data);
  toast('Товар добавлен в Redis-корзину');
}

export async function loadCart(cartId) {
  const payload = await api(`/api/cart?cart_id=${encodeURIComponent(cartId)}`);
  $('.js-cart-output').textContent = pretty(payload.data);
}
