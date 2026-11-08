/*
 * Harbor Pay client: mounts the processor's hosted card field and exchanges it for a
 * single-use token before WooCommerce submits the form. Raw card numbers never reach
 * WordPress. In test mode without the processor SDK, a sandbox field is rendered so the
 * whole flow can be exercised locally.
 */
(function ($) {
  'use strict';
  const cfg = window.HarborPay || {};
  let card = null;
  // WooCommerce re-renders the payment section whenever the address changes (updated_checkout),
  // which recreates the sandbox field: remember what was typed so it survives the re-render.
  let sandboxValue = '';
  $(document.body).on('input', '#harbor-sandbox-card', function () { sandboxValue = this.value; });

  function mount() {
    const el = document.getElementById('harbor-pay-card');
    if (!el || el.dataset.mounted) return;
    el.dataset.mounted = '1';

    if (window.HarborPaySDK) {
      card = window.HarborPaySDK(cfg.publishableKey).elements().create('card');
      card.mount(el);
      return;
    }

    if (cfg.testmode) {
      // Sandbox stand-in for the hosted iframe.
      el.innerHTML =
        '<label class="screen-reader-text" for="harbor-sandbox-card">Card number</label>' +
        '<input id="harbor-sandbox-card" inputmode="numeric" autocomplete="cc-number" placeholder="4242 4242 4242 4242" class="input-text">';
      document.getElementById('harbor-sandbox-card').value = sandboxValue;
      card = {
        createToken: function () {
          const digits = (document.getElementById('harbor-sandbox-card').value || '').replace(/\D/g, '');
          if (digits.length < 12) return Promise.resolve({ error: { message: cfg.i18n.cardRequired } });
          return Promise.resolve({ token: { id: 'tok_sandbox_' + digits.slice(-4) + '_' + Date.now() } });
        }
      };
    }
  }

  $(document.body).on('updated_checkout payment_method_selected', mount);

  // Intercept submit only for Harbor Pay; tokenise, then let WooCommerce continue.
  $('form.checkout').on('checkout_place_order_harbor_pay', function () {
    const $form = $(this);
    if ($('#harbor_pay_token').val()) return true;
    if (!card) return true; // validate_fields() server-side will show the error

    card.createToken().then(function (result) {
      if (result.error) {
        $(document.body).trigger('checkout_error', [result.error.message]);
        $form.prepend('<div class="woocommerce-error" role="alert">' + $('<div>').text(result.error.message).html() + '</div>');
        return;
      }
      $('#harbor_pay_token').val(result.token.id);
      $form.trigger('submit');
    });
    return false;
  });

  // Tokens are single-use: clear after any error so a retry gets a fresh one.
  $(document.body).on('checkout_error', function () { $('#harbor_pay_token').val(''); });
})(jQuery);
