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
  });

  // Validate email on blur rather than after submit — catches typos like gmial.com.
  const typos = { 'gmial.com': 'gmail.com', 'gmai.com': 'gmail.com', 'gnail.com': 'gmail.com', 'hotmial.com': 'hotmail.com', 'yaho.com': 'yahoo.com', 'outlok.com': 'outlook.com' };
  $(document.body).on('blur', '#billing_email', function () {
    const $f = $(this);
    const [user, domain] = ($f.val() || '').split('@');
    $f.siblings('.harbor-suggest').remove();
    if (user && domain && typos[domain.toLowerCase()]) {
      const fixed = user + '@' + typos[domain.toLowerCase()];
      $('<p class="harbor-suggest" role="alert"></p>')
        .append('Did you mean ', $('<button type="button"></button>').text(fixed).on('click', function () {
          $f.val(fixed).trigger('change'); $(this).closest('p').remove();
        }), '?')
        .insertAfter($f);
    }
  });

  // Recalculate shipping as soon as postcode is complete (not on every keystroke).
  let timer;
  $(document.body).on('input', '#billing_postcode, #shipping_postcode', function () {
    clearTimeout(timer);
    timer = setTimeout(function () { $(document.body).trigger('update_checkout'); }, 600);
  });

  // Prevent double submits while a payment is processing.
  $('form.checkout').on('checkout_place_order', function () {
    $('#place_order').attr('aria-busy', 'true');
  });
  $(document.body).on('checkout_error', function () {
    $('#place_order').removeAttr('aria-busy');
    // Move focus to the error summary for screen-reader and keyboard users.
    const $err = $('.woocommerce-NoticeGroup-checkout, .woocommerce-error').first();
    if ($err.length) $err.attr('tabindex', '-1').trigger('focus');
  });
})(jQuery);
