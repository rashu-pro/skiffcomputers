/**
 * Skiff checkout (classic WooCommerce checkout: woocommerce/checkout/*, template-parts/checkout/*).
 *
 * - District → Area / Thana options (window.skiffCheckout.areas) with an "Other" text field;
 *   a district change refreshes totals (update_checkout) so the delivery fee follows it.
 * - Delivery cards are server-rendered (#sk-zones fragment); they dim while totals refresh.
 * - Payment cards: .is-on follows the real payment_method radios.
 * - Gift wrapping: the cart's wc-ajax=skiff_gift_wrap endpoint/nonce, then update_checkout.
 * - Inline validation before submit (name, BD phone, email, district, area, address), server
 *   errors kept under their fields, scroll to the first invalid field, Place Order loading state.
 *
 * All amounts come from WooCommerce (fragments). jQuery is used only for WooCommerce's checkout
 * events (update_checkout, updated_checkout, checkout_place_order, checkout_error,
 * payment_method_selected) and the jQuery-triggered district change.
 * Needs: wc-checkout, header.js (window.skiffOverlay.toast), window.skiffCheckout.
 */
(function () {
  "use strict";

  var cfg = window.skiffCheckout;
  var $ = window.jQuery;
  var form = document.querySelector("form.checkout");
  if (!cfg || !$ || !form) return;

  var i18n = cfg.i18n || {};
  var PHONE_RE = /^0?1[3-9]\d{8}$/;
  var EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  var body = $(document.body);

  function toast(msg, icon) {
    if (window.skiffOverlay && msg) window.skiffOverlay.toast(msg, icon || "error");
  }

  /* BD mobile → "01XXXXXXXXX" (or "" when invalid). Display/validation only; the server normalises too. */
  function phoneDigits(raw) {
    var d = String(raw || "").replace(/\D+/g, "");
    if (d.length === 13 && d.indexOf("880") === 0) d = d.slice(2);
    if (!PHONE_RE.test(d)) return "";
    return d.length === 10 ? "0" + d : d;
  }

  /* ───────── inline errors (same markup as WooCommerce's own) ───────── */

  function visibleInput(row) {
    return row.querySelector(
      "input:not([type=hidden]):not([hidden]), select:not([hidden]), textarea",
    );
  }
  function clearError(row) {
    if (!row) return;
    row.classList.remove("woocommerce-invalid", "woocommerce-invalid-required-field");
    row.querySelectorAll(".checkout-inline-error-message").forEach(function (n) {
      n.remove();
    });
    row.querySelectorAll("[aria-invalid]").forEach(function (n) {
      n.removeAttribute("aria-invalid");
    });
  }
  function setError(row, msg) {
    clearError(row);
    row.classList.remove("woocommerce-validated");
    row.classList.add("woocommerce-invalid");
    var p = document.createElement("p");
    p.className = "checkout-inline-error-message";
    p.id = row.id + "_error";
    p.textContent = msg;
    row.appendChild(p);
    var input = visibleInput(row);
    if (input) {
      input.setAttribute("aria-invalid", "true");
      input.setAttribute("aria-describedby", p.id);
    }
  }
  function scrollToRow(row) {
    $("html, body").stop(true); // Cancel WooCommerce's scroll to the notice group.
    var hdr =
      parseInt(getComputedStyle(document.documentElement).getPropertyValue("--hdr-vis"), 10) || 0;
    window.scrollTo({
      top: row.getBoundingClientRect().top + window.pageYOffset - hdr - 24,
      behavior: "smooth",
    });
    var input = visibleInput(row);
    if (input) input.focus({ preventScroll: true });
  }

  /* ───────── district → areas ───────── */

  function areaParts() {
    var row = form.querySelector("[data-area-field]");
    if (!row) return null;
    return {
      row: row,
      label: row.querySelector("label"),
      select: row.querySelector("[data-area-select]"),
      other: row.querySelector("[data-area-other]"),
    };
  }
  function syncArea(a) {
    var listed = a.select.options.length > 1;
    a.select.hidden = !listed;
    a.other.hidden = a.select.value !== cfg.areaOther;
    a.label.setAttribute("for", listed ? a.select.id : a.other.id);
  }
  function fillAreas(state) {
    var a = areaParts();
    if (!a) return;
    var list = (cfg.areas && cfg.areas[state]) || [];
    a.select.textContent = "";
    list.concat([cfg.areaOther]).forEach(function (name) {
      var o = document.createElement("option");
      o.value = name;
      o.textContent = name === cfg.areaOther ? cfg.otherLabel : name;
      a.select.appendChild(o);
    });
    a.select.value = list.length ? list[0] : cfg.areaOther;
    if (list.length) a.other.value = "";
    syncArea(a);
    clearError(a.row);
  }

  var lastState = String($("#billing_state").val() || "");
  // WooCommerce's country-select rebuilds/triggers this select with jQuery, so listen with jQuery.
  body.on("change", "#billing_state", function () {
    var state = String(this.value || "");
    if (state === lastState) return;
    lastState = state;
    fillAreas(state);
    body.trigger("update_checkout");
  });

  /* ───────── delivery cards ───────── */

  function zonesUpdating(on) {
    var z = document.getElementById("sk-zones");
    if (z) z.classList.toggle("is-updating", on);
  }
  // WooCommerce only swaps a fragment when it changed, so clear the state explicitly.
  body.on("update_checkout", function () {
    zonesUpdating(true);
  });
  body.on("updated_checkout", function () {
    zonesUpdating(false);
  });

  /* ───────── payment cards ───────── */

  function syncPayments() {
    form.querySelectorAll(".wc_payment_method").forEach(function (li) {
      var radio = li.querySelector('input[name="payment_method"]');
      li.classList.toggle("is-on", !!(radio && radio.checked));
    });
  }
  body.on("payment_method_selected updated_checkout", syncPayments);

  /* ───────── form events ───────── */

  form.addEventListener("change", function (e) {
    var t = e.target;
    if (!(t instanceof Element)) return;

    if (t.matches('input[name="payment_method"]')) {
      syncPayments();
      return;
    }
    if (t.matches("[data-area-select]")) {
      var a = areaParts();
      syncArea(a);
      clearError(a.row);
      if (t.value === cfg.areaOther) a.other.focus();
      return;
    }
    if (t.matches("[data-gift-wrap]")) {
      toggleGiftWrap(t);
    }
  });

  form.addEventListener("input", function (e) {
    var t = e.target;
    if (t instanceof Element && t.matches("[data-area-other]")) clearError(t.closest(".form-row"));
  });

  // Tidy a valid phone number as the design writes it: "01712 345 678".
  form.addEventListener("focusout", function (e) {
    if (!e.target || e.target.id !== "billing_phone") return;
    var d = phoneDigits(e.target.value);
    if (d) e.target.value = d.slice(0, 5) + " " + d.slice(5, 8) + " " + d.slice(8);
  });

  /* ───────── gift wrapping (shared session fee with the cart) ───────── */

  function toggleGiftWrap(input) {
    var on = input.checked;
    var fd = new FormData();
    fd.append("on", on ? "1" : "0");
    fd.append("nonce", cfg.nonce);
    input.disabled = true;
    fetch(cfg.giftWrapUrl, { method: "POST", body: fd, credentials: "same-origin" })
      .then(function (r) {
        return r.json();
      })
      .then(function (res) {
        if (!res || !res.success) throw new Error("gift wrap");
        body.trigger("update_checkout");
      })
      .catch(function () {
        input.checked = !on;
        toast(i18n.error);
      })
      .then(function () {
        input.disabled = false;
      });
  }

  /* ───────── validation ───────── */

  function value(id) {
    var el = document.getElementById(id);
    return el ? el.value.trim() : null;
  }
  function validate() {
    var bad = [];
    function check(id, ok, msg) {
      var el = document.getElementById(id);
      var row = el && el.closest(".form-row");
      if (!row) return;
      if (ok) {
        clearError(row);
      } else {
        setError(row, msg);
        bad.push(row);
      }
    }
    var name = value("billing_first_name");
    if (name !== null) check("billing_first_name", name.length >= 2, i18n.name);
    var phone = value("billing_phone");
    // Phone is optional: only a filled-in number has to be a valid BD mobile.
    if (phone !== null) check("billing_phone", phone === "" || !!phoneDigits(phone), i18n.phone);
    var email = value("billing_email");
    if (email !== null) check("billing_email", EMAIL_RE.test(email), i18n.email);
    var state = value("billing_state");
    if (state !== null) check("billing_state", state !== "", i18n.state);
    var a = areaParts();
    if (a) {
      var area = a.select.value === cfg.areaOther ? a.other.value.trim() : a.select.value;
      check(a.select.id, area !== "", i18n.city);
    }
    var address = value("billing_address_1");
    if (address !== null) check("billing_address_1", address.length >= 6, i18n.address);
    return bad;
  }

  // Runs before WooCommerce posts the form; returning false stops the submit.
  $(form).on("checkout_place_order", function () {
    var bad = validate();
    if (bad.length) {
      scrollToRow(bad[0]);
      toast(i18n.check);
      return false;
    }
  });

  // Server-side errors: WooCommerce prints them above the form and under their fields. Keep the
  // field ones inline only, then scroll to the first invalid field.
  body.on("checkout_error", function () {
    setTimeout(function () {
      var group = form.querySelector(".woocommerce-NoticeGroup-checkout");
      if (group) {
        group.querySelectorAll("li[data-id]").forEach(function (li) {
          var field = document.getElementById(li.getAttribute("data-id"));
          if (field && field.closest(".form-row") && field.closest(".form-row").querySelector(".checkout-inline-error-message")) {
            li.remove();
          }
        });
        group.querySelectorAll("ul").forEach(function (ul) {
          if (!ul.querySelector("li")) ul.remove();
        });
        if (!group.textContent.trim()) group.remove();
      }
      var first = form.querySelector(".form-row.woocommerce-invalid");
      if (first) {
        scrollToRow(first);
        toast(i18n.check);
      }
    }, 0);
  });

  /* ───────── Place Order loading state ───────── */

  // WooCommerce adds .processing to the form while the order is being placed.
  new MutationObserver(function () {
    var btn = document.getElementById("place_order");
    if (!btn) return;
    var busy = form.classList.contains("processing");
    btn.classList.toggle("is-loading", busy);
    btn.setAttribute("aria-busy", busy ? "true" : "false");
  }).observe(form, { attributes: true, attributeFilter: ["class"] });
})();
