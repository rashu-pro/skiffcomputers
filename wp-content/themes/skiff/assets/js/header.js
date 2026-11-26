/**
 * Skiff header: slide-out drawers (menu + mini cart), scrim, Esc to close,
 * focus trap, sticky-header height and the toast.
 *
 * Exposes window.skiffOverlay = { open(id, opener), close() } for cart-drawer.js.
 */
(function () {
  "use strict";

  var DRAWERS = { menu: "menu-drawer", minicart: "mini-cart" };
  var FOCUSABLE =
    'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select, textarea, [tabindex]:not([tabindex="-1"])';
  var root = document.documentElement;
  var lastFocus = null;
  var current = null;

  function isMobile() {
    return window.matchMedia("(max-width: 819.98px)").matches;
  }

  function setExpanded(id, value) {
    document
      .querySelectorAll('[aria-controls="' + id + '"]')
      .forEach(function (el) {
        el.setAttribute("aria-expanded", value ? "true" : "false");
      });
  }

  function close(silent) {
    if (!current) return;
    current.classList.remove("is-open");
    current.setAttribute("aria-hidden", "true");
    setExpanded(current.id, false);
    current = null;
    root.classList.remove("sk-lock");
    if (!silent && lastFocus && lastFocus.focus) lastFocus.focus();
  }

  function open(id, opener) {
    var overlay = document.getElementById(id);
    if (!overlay) return;
    close(true);
    lastFocus = opener || document.activeElement;
    current = overlay;
    overlay.classList.add("is-open");
    overlay.setAttribute("aria-hidden", "false");
    setExpanded(id, true);
    root.classList.add("sk-lock");
    setTimeout(function () {
      var btn = overlay.querySelector(".sk-icon-btn[data-sk-close]");
      if (btn) btn.focus();
    }, 50);
  }

  function trapFocus(e) {
    if (!current || e.key !== "Tab") return;
    var items = Array.prototype.filter.call(
      current.querySelectorAll(FOCUSABLE),
      function (el) {
        return el.offsetParent !== null;
      },
    );
    if (!items.length) return;
    var first = items[0],
      last = items[items.length - 1];
    if (e.shiftKey && (document.activeElement === first || !current.contains(document.activeElement))) {
      e.preventDefault();
      last.focus();
    } else if (!e.shiftKey && (document.activeElement === last || !current.contains(document.activeElement))) {
      e.preventDefault();
      first.focus();
    }
  }

  var toastTimer;
  function toast(msg, icon) {
    var t = document.getElementById("sk-toast");
    if (!t || !msg) return;
    t.textContent = "";
    var ic = document.createElement("span");
    ic.className = "sk-ms";
    ic.setAttribute("aria-hidden", "true");
    ic.textContent = icon || "auto_awesome";
    var txt = document.createElement("span");
    txt.textContent = msg;
    t.appendChild(ic);
    t.appendChild(txt);
    t.classList.add("is-shown");
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () {
      t.classList.remove("is-shown");
    }, 2200);
  }

  /* Visible header height (excluding the desktop announcement bar, which scrolls away). */
  function syncHeaderHeight() {
    var h = document.getElementById("site-header");
    if (!h) return;
    var announce = h.querySelector(".sk-announce");
    var hidden = !isMobile() && announce ? announce.offsetHeight : 0;
    root.style.setProperty("--hdr-vis", h.offsetHeight - hidden + "px");
  }

  document.addEventListener("click", function (e) {
    var t = e.target instanceof Element ? e.target : e.target.parentElement;
    if (!t) return;
    var el;

    if ((el = t.closest("[data-sk-open]"))) {
      var key = el.getAttribute("data-sk-open");
      // The mini cart is pointless on the cart/checkout pages: follow the link instead.
      if (key === "minicart" && window.skiffCart && window.skiffCart.isCartPage) return;
      e.preventDefault();
      open(DRAWERS[key], el);
      return;
    }
    if (t.closest("[data-sk-close]")) {
      close();
    }
  });

  document.addEventListener("keydown", function (e) {
    if (e.key === "Escape" && current) {
      close();
      return;
    }
    trapFocus(e);
  });

  window.addEventListener("resize", syncHeaderHeight);
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", syncHeaderHeight);
  } else {
    syncHeaderHeight();
  }
  window.addEventListener("load", syncHeaderHeight);

  window.skiffOverlay = { open: open, close: close, toast: toast };
})();
