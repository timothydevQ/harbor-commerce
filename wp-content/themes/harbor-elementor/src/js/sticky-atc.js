/**
 * Mobile sticky add-to-cart. IntersectionObserver (no scroll listeners → no jank / INP cost).
 */
export function initStickyAddToCart() {
  const bar = document.querySelector('[data-harbor-sticky-atc]');
  const form = document.querySelector('form.cart');
  if (!bar || !form || !('IntersectionObserver' in window)) return;

  const show = (visible) => {
    bar.hidden = !visible;
    document.body.classList.toggle('has-sticky-atc', visible);
  };

  new IntersectionObserver(
    ([entry]) => {
      // Only show once the form has scrolled *above* the viewport, not before reaching it.
      show(!entry.isIntersecting && entry.boundingClientRect.top < 0);
    },
    { threshold: 0 }
  ).observe(form);

  bar.querySelector('[data-harbor-sticky-submit]')?.addEventListener('click', () => {
    const btn = form.querySelector('button[type="submit"], .single_add_to_cart_button');
    btn?.click();
  });

  bar.querySelector('[data-harbor-sticky-scroll]')?.addEventListener('click', () => {
    form.scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'center' });
    form.querySelector('select, input')?.focus({ preventScroll: true });
  });
}
