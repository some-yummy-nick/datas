import { api } from '../shared/api.js';
import { $ } from '../shared/dom.js';
import { escapeHtml, formatMoney } from '../shared/format.js';

export async function loadReports() {
  const [sales, top] = await Promise.all([
    api('/api/admin/reports/sales'),
    api('/api/admin/reports/top-products'),
  ]);

  renderRows('.js-sales-report', sales.data || [], (row) => [
    row.day || 'нет даты',
    `${row.orders_count || 0} заказов · ${formatMoney(row.revenue)}`,
  ]);

  renderRows('.js-top-products-report', top.data || [], (row) => [
    row.name || `Product ${row.id}`,
    `${row.units_sold || 0} шт. · ${formatMoney(row.revenue)}`,
  ]);
}

function renderRows(selector, rows, mapRow) {
  const node = $(selector);
  if (rows.length === 0) {
    node.innerHTML = '<div class="empty-state">Данных пока нет</div>';
    return;
  }

  node.innerHTML = rows.map((row) => {
    const [left, right] = mapRow(row);
    return `<div class="report-row"><span>${escapeHtml(left)}</span><strong>${escapeHtml(right)}</strong></div>`;
  }).join('');
}
