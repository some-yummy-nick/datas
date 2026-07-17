export function formatMoney(value) {
  return new Intl.NumberFormat('ru-RU', { style: 'currency', currency: 'USD' }).format(Number(value || 0));
}

export function pretty(value) {
  return JSON.stringify(value, null, 2);
}

export function escapeHtml(value) {
  return String(value ?? '')
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#039;');
}
