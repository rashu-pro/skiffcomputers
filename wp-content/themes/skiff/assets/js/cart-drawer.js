/**
 * Skiff mini cart: opens after an AJAX add-to-cart, applies WooCommerce cart
 * fragments, and removes items via the wc-ajax "skiff_remove_item" endpoint.
 *
 * Needs: header.js (window.skiffOverlay) and window.skiffCart { ajaxUrl, nonce, isCartPage, i18n }.
 */
(function () {
  "use strict";

  var cfg = window.skiffCart || {};

  /* Replace each fragment selector with fresh server HTML (same contract as WooCommerce). */
  function applyFragments(fragments) {
    if (!fragments) return;
    Object.keys(fragments).forEach(function (selector) {
      document.querySelectorAll(selector).forEach(function (el) {
        var tpl = document.createElement("template");
        tpl.innerHTML = String(fragments[selector]).trim();
        if (tpl.content.firstElementChild) el.replaceWith(tpl.content.firstElementChild);
      });
    });
  }

  function removeItem(link) {
    var key = link.getAttribute("data-sk-remove");
    var item = link.closest(".sk-minicart__item");
    if (item) item.classList.add("is-loading");

    var body = new URLSearchParams();
    body.append("key", key);
    body.append("nonce", cfg.nonce || "");

    fetch(cfg.ajaxUrl, {
      method: "POST",
      credentials: "same-origin",
      headers: { "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8" },
      body: body.toString(),
    })
      .then(function (r) {
        return r.json();
      })
      .then(function (res) {
        if (!res || !res.success) throw new Error("remove failed");
        applyFragments(res.data.fragments);
        // Keep WooCommerce's sessionStorage fragment cache in step with the new cart.
        if (window.jQuery) {
          window.jQuery(document.body).trigger("removed_from_cart", [res.data.fragments, res.data.cart_hash, window.jQuery(link)]);
        }
        var close = document.querySelector("#mini-cart .sk-icon-btn[data-sk-close]");
        if (close) close.focus();
      })
      .catch(function () {
        if (item) item.classList.remove("is-loading");
        if (window.skiffOverlay && cfg.i18n) window.skiffOverlay.toast(cfg.i18n.removeError, "error");
      });
  }

  document.addEventListener("click", function (e) {
    var t = e.target instanceof Element ? e.target : e.target.parentElement;
    var link = t && t.closest("[data-sk-remove]");
    if (!link || !cfg.ajaxUrl) return;
    e.preventDefault();
    removeItem(link);
  });

  /* WooCommerce fires these jQuery events; listen through jQuery when it is present. */
  if (window.jQuery) {
    window.jQuery(document.body).on("added_to_cart", function (e, fragments) {
      applyFragments(fragments);
      if (!cfg.isCartPage && window.skiffOverlay) {
        window.skiffOverlay.open("mini-cart");
      }
    });
  }
})();
