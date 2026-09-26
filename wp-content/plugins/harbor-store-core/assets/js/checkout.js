/* Harbor checkout UX: progressive disclosure, inline coupon, inline validation. */
(function ($) {
  'use strict';
  if (!window.HarborCheckout) return;
  const cfg = window.HarborCheckout;

  // Collapse rarely-needed fields behind a link (address line 2, delivery notes).
  function collapse(selector, label) {
    const $row = $(selector);
    if (!$row.length || $row.find('input,textarea').val()) return;
    $row.hide();
    $('<button type="button" class="harbor-reveal"></button>')
      .text(label)
      .insertBefore($row)
      .on('click', function () {
        $(this).remove();
        $row.slideDown(120).find('input,textarea').trigger('focus');
      });
  }
  collapse('#billing_address_2_field', cfg.i18n.addLine2);
  collapse('#shipping_address_2_field', cfg.i18n.addLine2);
  collapse('#order_comments_field', cfg.i18n.addNotes);

  // Inline coupon (uses WooCommerce's own wc-ajax=apply_coupon endpoint).
  $(document.body).on('click', '[data-harbor-apply-coupon]', function () {
    const $btn = $(this);
    const code = $('#harbor_coupon_code').val().trim();
    if (!code) return;
    $btn.prop('disabled', true);
    $.post(cfg.applyCouponUrl, { security: cfg.couponNonce, coupon_code: code })
      .done(function (html) {
        $('.woocommerce-error, .woocommerce-message').remove();
        $('form.checkout').before(html);
        $(document.body).trigger('applied_coupon_in_checkout', [code]).trigger('update_checkout');
      })
      .always(function () { $btn.prop('disabled', false); });
