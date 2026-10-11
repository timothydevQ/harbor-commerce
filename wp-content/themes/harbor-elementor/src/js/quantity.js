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
