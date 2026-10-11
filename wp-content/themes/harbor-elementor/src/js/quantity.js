/**
 * Adds −/+ buttons around WooCommerce quantity inputs (bigger touch targets than native spinners).
 * Works for content injected later (cart updates) via event delegation.
 */
export function initQuantitySteppers(root = document) {
  const enhance = (scope) => {
    scope.querySelectorAll('.quantity:not(.is-enhanced) input.qty').forEach((input) => {
      const wrap = input.closest('.quantity');
      if (input.type === 'hidden') return;
      wrap.classList.add('is-enhanced');
      const mk = (dir, label) => {
        const b = document.createElement('button');
        b.type = 'button';
        b.className = `harbor-qty harbor-qty--${dir}`;
        b.dataset.dir = dir;
        b.setAttribute('aria-label', label);
        b.textContent = dir === 'down' ? '−' : '+';
        return b;
      };
      input.before(mk('down', 'Decrease quantity'));
      input.after(mk('up', 'Increase quantity'));
    });
  };

  enhance(root);

  document.addEventListener('click', (e) => {
    const btn = e.target.closest('.harbor-qty');
    if (!btn) return;
    const input = btn.parentElement.querySelector('input.qty');
    const step = parseFloat(input.step) || 1;
    const min = input.min !== '' ? parseFloat(input.min) : 0;
    const max = input.max !== '' ? parseFloat(input.max) : Infinity;
    const next = (parseFloat(input.value) || 0) + (btn.dataset.dir === 'up' ? step : -step);
    input.value = Math.min(max, Math.max(min, next));
    input.dispatchEvent(new Event('change', { bubbles: true }));
    // Enables WooCommerce's "Update cart" button.
    window.jQuery?.(input).trigger('change');
  });

  window.jQuery?.(document.body).on('updated_cart_totals updated_wc_div', () => enhance(document));
}
