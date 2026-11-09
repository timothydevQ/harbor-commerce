/* Harbor theme front-end. Vanilla JS, no jQuery dependency (jQuery only touched for Woo events). */

import { initStickyAddToCart } from './sticky-atc.js';
import { initQuantitySteppers } from './quantity.js';
import { initHeader } from './header.js';
import { initLiveSearch } from './search.js';

function ready(fn) {
  if (document.readyState !== 'loading') fn();
  else document.addEventListener('DOMContentLoaded', fn);
}

ready(() => {
  initHeader();
  initLiveSearch();
  initStickyAddToCart();
  initQuantitySteppers();

  // Announce AJAX add-to-cart to screen readers (WooCommerce only updates visually).
  const live = document.createElement('div');
  live.className = 'screen-reader-text';
  live.setAttribute('aria-live', 'polite');
  document.body.appendChild(live);
  if (window.jQuery) {
    window.jQuery(document.body).on('added_to_cart', () => {
      live.textContent = 'Added to cart.';
    });
  }
});
