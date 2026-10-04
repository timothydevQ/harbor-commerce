/* Client-side GA4 funnel events for interactions that don't cause a page load. */
(function ($) {
  'use strict';
  window.dataLayer = window.dataLayer || [];
  const currency = (window.HarborFunnel || {}).currency || 'USD';

  function push(event, ecommerce) {
    window.dataLayer.push({ ecommerce: null });
    window.dataLayer.push({ event: event, ecommerce: Object.assign({ currency: currency }, ecommerce) });
  }

  // AJAX add-to-cart from archives / Elementor product grids.
  $(document.body).on('added_to_cart', function (e, fragments, hash, $button) {
    if (!$button || !$button.length) return;
    const price = parseFloat($button.data('price')) || undefined;
    push('add_to_cart', {
      value: price,
      items: [{ item_id: String($button.data('product_sku') || $button.data('product_id')), item_name: $button.attr('aria-label') || '', price: price, quantity: parseInt($button.data('quantity'), 10) || 1 }]
    });
  });

  // Single product form submit (non-AJAX add to cart).
  $('form.cart').on('submit', function () {
    const $f = $(this);
    push('add_to_cart', {
      items: [{ item_id: String($f.find('[name=add-to-cart]').val() || $f.find('[name=product_id]').val()), quantity: parseInt($f.find('[name=quantity]').val(), 10) || 1 }]
    });
  });

  // Checkout steps.
  $(document.body).on('change', 'input[name^="shipping_method"]', function () {
    push('add_shipping_info', { shipping_tier: $(this).closest('li').find('label').text().trim() });
  });
  $(document.body).on('payment_method_selected', function () {
    push('add_payment_info', { payment_type: $('input[name=payment_method]:checked').val() });
  });
})(jQuery);
