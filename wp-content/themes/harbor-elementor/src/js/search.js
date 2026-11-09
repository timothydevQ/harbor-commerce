/*
 * Live product suggestions under the header search field (WooCommerce Store API).
 * Progressive enhancement: without JS the form still submits to the normal search page.
 * ARIA combobox pattern: arrow keys move through suggestions, Enter opens the highlighted one
 * (or runs the full search when none is highlighted), Escape is handled by header.js.
 */

const MIN_CHARS = 2;
const LIMIT = 5;

function formatPrice(p) {
  const minor = Number(p.currency_minor_unit ?? 2);
  const value = (Number(p.price) / 10 ** minor).toFixed(minor);
  return `${p.currency_prefix || ''}${value}${p.currency_suffix || ''}`;
}

function el(tag, attrs = {}, text = '') {
  const node = document.createElement(tag);
  Object.entries(attrs).forEach(([k, v]) => node.setAttribute(k, v));
  if (text) node.textContent = text;
  return node;
}

export function initLiveSearch() {
  const form = document.querySelector('.harbor-search__form[data-endpoint]');
  const input = form?.querySelector('input[type="search"]');
  if (!form || !input || !window.fetch) return;

  const list = el('ul', { id: 'harbor-search-suggestions', role: 'listbox', class: 'harbor-suggest', hidden: '' });
  const status = el('p', { class: 'screen-reader-text', 'aria-live': 'polite' });
  form.after(list, status);
  input.setAttribute('role', 'combobox');
  input.setAttribute('aria-autocomplete', 'list');
  input.setAttribute('aria-controls', list.id);
  input.setAttribute('aria-expanded', 'false');

  let timer;
  let controller;
  let active = -1;

  const options = () => [...list.querySelectorAll('[role="option"]')];
  const close = () => {
    list.hidden = true;
    input.setAttribute('aria-expanded', 'false');
    input.removeAttribute('aria-activedescendant');
    active = -1;
  };
  const highlight = (i) => {
    const opts = options();
    if (!opts.length) return;
    active = (i + opts.length) % opts.length;
    opts.forEach((o, n) => o.setAttribute('aria-selected', String(n === active)));
    input.setAttribute('aria-activedescendant', opts[active].id);
  };

  function render(products, term) {
    list.replaceChildren();
    active = -1;
    if (!products.length) {
      list.append(el('li', { class: 'harbor-suggest__empty' }, `No products match “${term}”.`));
    }
    products.forEach((p, i) => {
      const li = el('li', { role: 'option', id: `harbor-suggest-${i}`, 'aria-selected': 'false' });
      const a = el('a', { href: p.permalink, tabindex: '-1' });
      const img = p.images?.[0];
      if (img) a.append(el('img', { src: img.thumbnail, alt: '', width: '48', height: '48', loading: 'lazy' }));
      const text = el('span', { class: 'harbor-suggest__text' });
      text.append(el('span', { class: 'harbor-suggest__name' }, p.name.replace(/&amp;/g, '&')));
      const prices = p.prices;
      const onSale = p.on_sale && prices.regular_price !== prices.price;
      const price = el('span', { class: 'harbor-suggest__price' + (onSale ? ' is-sale' : '') },
        (p.type === 'variable' && prices.price_range ? 'From ' : '') + formatPrice(prices));
      text.append(price);
      a.append(text);
      li.append(a);
      li.addEventListener('mousedown', (e) => e.preventDefault()); // keep focus in the input
      list.append(li);
    });
    const all = el('li', { class: 'harbor-suggest__all' });
    const url = new URL(form.action);
    url.searchParams.set('s', term);
    url.searchParams.set('post_type', 'product');
    all.append(el('a', { href: url.toString() }, `See all results for “${term}”`));
    list.append(all);
    list.hidden = false;
    input.setAttribute('aria-expanded', 'true');
    status.textContent = products.length ? `${products.length} suggestions. Use up and down arrows to choose.` : 'No suggestions.';
  }

  async function lookup(term) {
    controller?.abort();
    controller = new AbortController();
    const url = new URL(form.dataset.endpoint);
    url.searchParams.set('search', term);
    url.searchParams.set('per_page', LIMIT);
    form.classList.add('is-loading');
    try {
      const res = await fetch(url, { signal: controller.signal, headers: { Accept: 'application/json' } });
      if (!res.ok) throw new Error(res.status);
      if (input.value.trim() === term) render(await res.json(), term);
    } catch (e) {
      if (e.name !== 'AbortError') close(); // fall back silently to the normal search page
    } finally {
      form.classList.remove('is-loading');
    }
  }

  input.addEventListener('input', () => {
    clearTimeout(timer);
    const term = input.value.trim();
    if (term.length < MIN_CHARS) {
      controller?.abort();
      close();
      return;
    }
    timer = setTimeout(() => lookup(term), 200);
  });

  input.addEventListener('keydown', (e) => {
    if (list.hidden) return;
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
      e.preventDefault();
      highlight(active + (e.key === 'ArrowDown' ? 1 : -1));
    } else if (e.key === 'Enter' && active >= 0) {
      e.preventDefault();
      window.location.assign(options()[active].querySelector('a').href);
    }
  });

  input.addEventListener('blur', () => setTimeout(close, 150));
  input.addEventListener('focus', () => { if (list.children.length && input.value.trim().length >= MIN_CHARS) { list.hidden = false; input.setAttribute('aria-expanded', 'true'); } });
}
