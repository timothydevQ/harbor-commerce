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
      card = {
        createToken: function () {
          const digits = (document.getElementById('harbor-sandbox-card').value || '').replace(/\D/g, '');
