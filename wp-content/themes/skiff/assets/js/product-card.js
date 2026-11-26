/**
 * Skiff product card: the brief "Added" state after WooCommerce's AJAX add-to-cart.
 * The mini cart itself is opened by cart-drawer.js on the same added_to_cart event.
 *
 * Needs: window.skiffCard { i18n }.
 */
(function () {
  "use strict";

  var i18n = (window.skiffCard && window.skiffCard.i18n) || {};

  /* "Added" feedback, as in the design: label + icon swap for 1.4s. */
  if (window.jQuery) {
    window.jQuery(document.body).on("added_to_cart", function (e, fragments, hash, $button) {
      var el = $button && $button[0];
      if (!el || !el.classList.contains("sk-card__add")) return;
      var lbl = el.querySelector("span:last-child");
      var ic = el.querySelector(".sk-ms");
      el.classList.add("is-added");
      if (lbl) lbl.textContent = i18n.added;
      if (ic) ic.textContent = "check";
      setTimeout(function () {
        el.classList.remove("is-added", "added");
        if (lbl) lbl.textContent = i18n.addToCart;
        if (ic) ic.textContent = "add_shopping_cart";
      }, 1400);
    });
  }
})();
