/**
 * Skiff cart page: live quantity / remove / undo / coupon / gift-wrap updates.
 * Every change goes to WooCommerce's own handlers (the cart form with its
 * nonce, the remove/undo links, wc-ajax apply_coupon / remove_coupon) or the nonce-protected
 * wc-ajax=skiff_gift_wrap; the server-rendered #sk-cart is then swapped in, and
 * wc_fragment_refresh updates the header count and mini cart. No price maths here.
 *
 * Without JS the same form posts normally ("Update cart" / "Apply").
 * Needs: header.js (window.skiffOverlay.toast), wc-cart-fragments, window.skiffCartPage.
 */
(function () {
  "use strict";

  var cfg = window.skiffCartPage || {};
  var i18n = cfg.i18n || {};
  var $ = window.jQuery;
  var qtyTimer = null;

  document.documentElement.classList.add("sk-cart-js");

  function root() {
    return document.getElementById("sk-cart");
  }
  function toast(msg, icon) {
    if (window.skiffOverlay && msg) window.skiffOverlay.toast(msg, icon || "info");
  }

  /* ───────── Swap in the server's fresh cart ───────── */
  function focusSelector(el) {
    if (!el || !root() || !root().contains(el)) return null;
    var line = el.closest("[data-cart-key]");
    if (line) {
      var base = '[data-cart-key="' + line.getAttribute("data-cart-key") + '"] ';
      if (el.matches("input.qty")) return base + "input.qty";
      if (el.hasAttribute("data-qty-step")) return base + '[data-qty-step="' + el.getAttribute("data-qty-step") + '"]';
      return null;
    }
    if (el.id) return "#" + el.id;
    if (el.hasAttribute("data-gift-wrap")) return "[data-gift-wrap]";
    return null;
  }

  function swap(html) {
    var doc = new DOMParser().parseFromString(html, "text/html");
    var fresh = doc.getElementById("sk-cart");
    if (!fresh || !root()) {
      window.location.reload();
      return;
    }
    var sel = focusSelector(document.activeElement);
    var had = root().contains(document.activeElement);
    root().replaceWith(fresh);

    // Keep focus where the user was; otherwise on the page heading.
    var target = sel ? fresh.querySelector(sel) : null;
    if (!target && had) {
      target = fresh.querySelector("h1");
      if (target) target.tabIndex = -1;
    }
    if (target) target.focus({ preventScroll: true });

    if ($) {
      // updated_wc_div also makes wc-cart-fragments refresh the header count, tab bar badge
      // and mini cart (one request; a separate wc_fragment_refresh would double it).
      $(document.body).trigger("updated_wc_div");
      $(document.body).trigger("updated_cart_totals");
    }
  }

  function setBusy(on) {
    var r = root();
    if (!r) return;
    r.classList.toggle("is-busy", on);
    if (on) r.setAttribute("aria-busy", "true");
    else r.removeAttribute("aria-busy");
  }

  function load(request) {
    setBusy(true);
    return request
      .then(function (res) {
        if (!res.ok) throw new Error("HTTP " + res.status);
        return res.text();
      })
      .then(swap)
      .catch(function () {
        setBusy(false);
        toast(i18n.error, "error");
      });
  }

  function get(url) {
    return load(fetch(url, { credentials: "same-origin" }));
  }
  function refresh() {
    return get(cfg.cartUrl);
  }
  function post(url, data) {
    return fetch(url, { method: "POST", credentials: "same-origin", body: data });
  }

  /* ───────── Quantity ───────── */
  function cartForm() {
    return document.querySelector("[data-cart-form]");
  }
  function updateCart() {
    clearTimeout(qtyTimer);
    var form = cartForm();
    if (!form) return;
    var fd = new FormData(form);
    fd.delete("apply_coupon");
    fd.set("update_cart", "1");
    fd.set("skiff_quiet", "1");
    load(post(form.getAttribute("action"), fd));
  }
  function scheduleUpdate(now) {
    clearTimeout(qtyTimer);
    // Visual only, so quick repeated +/− taps still register before the request goes out.
    if (root()) root().classList.add("is-pending");
    qtyTimer = setTimeout(updateCart, now ? 0 : 450);
  }
  function clamp(input) {
    var min = input.min === "" ? 0 : +input.min;
    var max = input.max === "" ? Infinity : +input.max;
    var v = Math.round(+input.value);
    if (isNaN(v)) v = min;
    input.value = Math.min(max, Math.max(min, v));
    return +input.value;
  }

  /* ───────── Coupon ───────── */
  function couponMessage(text) {
    var msg = document.getElementById("coupon-msg");
    var input = document.getElementById("coupon_code");
    if (msg) {
      msg.textContent = text || "";
      msg.classList.toggle("is-error", !!text);
    }
    if (input) {
      if (text) input.setAttribute("aria-invalid", "true");
      else input.removeAttribute("aria-invalid");
    }
  }
  function applyCoupon() {
    var input = document.getElementById("coupon_code");
    if (!input) return;
    var fd = new FormData();
    fd.set("security", cfg.applyCouponNonce || "");
    fd.set("coupon_code", input.value.trim());
    couponMessage("");
    setBusy(true);
    post(cfg.applyCouponUrl, fd)
      .then(function (r) {
        return r.text();
      })
      .then(function (html) {
        // WooCommerce answers with its notices markup.
        var doc = new DOMParser().parseFromString(html, "text/html");
        var err = doc.querySelector(".woocommerce-error, .is-error");
        if (err) {
          setBusy(false);
          couponMessage(err.textContent.trim().replace(/\s+/g, " "));
          input.focus();
          return;
        }
        refresh();
      })
      .catch(function () {
        setBusy(false);
        toast(i18n.error, "error");
      });
  }
  function removeCoupon(code) {
    var fd = new FormData();
    fd.set("security", cfg.removeCouponNonce || "");
    fd.set("coupon", code);
    setBusy(true);
    post(cfg.removeCouponUrl, fd)
      .then(refresh)
      .catch(function () {
        setBusy(false);
        toast(i18n.error, "error");
      });
  }

  /* ───────── Gift wrapping ───────── */
  function toggleGiftWrap(box) {
    var fd = new FormData();
    fd.set("nonce", cfg.nonce || "");
    fd.set("on", box.checked ? "1" : "0");
    setBusy(true);
    post(cfg.giftWrapUrl, fd)
      .then(function (r) {
        return r.json();
      })
      .then(function (res) {
        if (!res || !res.success) throw new Error("gift wrap");
        refresh();
      })
      .catch(function () {
        setBusy(false);
        box.checked = !box.checked;
        toast(i18n.error, "error");
      });
  }

  /* ───────── Events (delegated: #sk-cart is replaced after every change) ───────── */
  document.addEventListener("click", function (e) {
    var t = e.target instanceof Element ? e.target : e.target.parentElement;
    if (!t || !root() || !root().contains(t)) return;
    var el;

    if ((el = t.closest("[data-qty-step]"))) {
      var input = el.closest("[data-cart-stepper]").querySelector("input.qty");
      if (!input) return;
      input.value = (+input.value || 0) + +el.getAttribute("data-qty-step");
      var v = clamp(input);
      scheduleUpdate(v === 0);
      return;
    }
    if ((el = t.closest("[data-cart-remove]"))) {
      e.preventDefault();
      get(el.href);
      return;
    }
    if ((el = t.closest("a.restore-item"))) {
      // "Undo?" in the removed notice.
      e.preventDefault();
      get(el.href);
      return;
    }
    if ((el = t.closest(".woocommerce-remove-coupon[data-coupon]"))) {
      e.preventDefault();
      removeCoupon(el.getAttribute("data-coupon"));
      return;
    }
  });

  document.addEventListener("change", function (e) {
    var t = e.target;
    if (!(t instanceof Element) || !root() || !root().contains(t)) return;
    if (t.matches("input.qty")) {
      scheduleUpdate(clamp(t) === 0);
    } else if (t.matches("[data-gift-wrap]")) {
      toggleGiftWrap(t);
    }
  });

  document.addEventListener("submit", function (e) {
    var form = e.target;
    if (!form.matches || !form.matches("[data-cart-form]")) return;
    e.preventDefault();
    var btn = e.submitter;
    if (btn && btn.name === "apply_coupon") applyCoupon();
    else if (document.activeElement && document.activeElement.id === "coupon_code") applyCoupon(); // Enter in the coupon field
    else updateCart();
  });

  // Add-ons (card AJAX add) and the mini cart's remove button change the cart too.
  if ($) {
    $(document.body).on("added_to_cart removed_from_cart", function () {
      refresh();
    });
  }

})();
