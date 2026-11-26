/**
 * Skiff single product page: gallery (thumbs, arrows, counter, swipe, keys, PhotoSwipe),
 * colour swatches driving WooCommerce's variation form, quantity stepper, AJAX Add to Cart
 * (cart fragments + mini cart via cart-drawer.js), inline error notices, tabs, reviews panel,
 * and the sticky mobile buy bar.
 *
 * The page works without it: the form posts normally, all tabs and reviews are visible.
 * Needs: header.js (window.skiffOverlay), cart-drawer.js (opens the mini cart on added_to_cart),
 * window.skiffPdp { addUrl, variationUrl, noticesUrl, nonce, i18n }; jQuery for WooCommerce's
 * variation form events and the added_to_cart event.
 */
(function () {
  "use strict";

  var cfg = window.skiffPdp || {};
  var i18n = cfg.i18n || {};
  var $ = window.jQuery;
  var root = document.documentElement;

  root.classList.add("sk-pdp-js");

  function fmt(str, args) {
    var i = 0;
    return String(str || "").replace(/%(\d+)\$s|%s/g, function (m, n) {
      return args[n ? n - 1 : i++];
    });
  }
  function toast(msg, icon) {
    if (window.skiffOverlay && msg) window.skiffOverlay.toast(msg, icon || "info");
  }

  /* ───────────────────────── Gallery ───────────────────────── */
  var gallery = document.querySelector("[data-gallery]");
  var dataEl = document.getElementById("pdp-gallery-data");
  var images = [];
  try {
    images = dataEl ? JSON.parse(dataEl.textContent) : [];
  } catch (e) {
    images = [];
  }
  var mainImg = document.getElementById("pdp-main-img");
  var mainLink = gallery ? gallery.querySelector("[data-lightbox]") : null;
  var counter = document.getElementById("pdp-shot-no");
  var thumbs = gallery ? gallery.querySelectorAll("[data-shot]") : [];
  var shot = 0;
  var tempImage = null; // a variation image that isn't part of the gallery

  function setMain(img) {
    if (!mainImg || !img) return;
    mainImg.src = img.src;
    if (img.srcset) mainImg.srcset = img.srcset;
    else mainImg.removeAttribute("srcset");
    if (img.sizes) mainImg.sizes = img.sizes;
    if (mainLink) mainLink.href = img.full || img.src;
  }

  function show(i) {
    if (!images.length) return;
    tempImage = null;
    shot = (i + images.length) % images.length;
    setMain(images[shot]);
    thumbs.forEach(function (t, k) {
      t.classList.toggle("is-on", k === shot);
      t.setAttribute("aria-pressed", k === shot ? "true" : "false");
    });
    if (thumbs[shot] && thumbs[shot].scrollIntoView && thumbs.length > 1) {
      var box = thumbs[shot].parentElement;
      var t = thumbs[shot];
      // Scroll the thumb strip only (never the page).
      if (box.scrollWidth > box.clientWidth) box.scrollLeft = t.offsetLeft - (box.clientWidth - t.offsetWidth) / 2;
      if (box.scrollHeight > box.clientHeight) box.scrollTop = t.offsetTop - (box.clientHeight - t.offsetHeight) / 2;
    }
    if (counter) counter.textContent = fmt(i18n.counter || "%1$s / %2$s", [shot + 1, images.length]);
  }

  // Show a variation's image: jump to it in the gallery, or show it on its own.
  function showVariationImage(img) {
    if (!img || !img.full_src) return;
    for (var k = 0; k < images.length; k++) {
      if (images[k].full === img.full_src) {
        show(k);
        return;
      }
    }
    tempImage = { src: img.src, srcset: img.srcset, sizes: img.sizes, full: img.full_src, w: +img.full_src_w, h: +img.full_src_h };
    setMain(tempImage);
  }

  if (gallery) {
    gallery.addEventListener("click", function (e) {
      var t = e.target instanceof Element ? e.target : null;
      if (!t) return;
      var b = t.closest("[data-shot]");
      if (b) {
        show(+b.getAttribute("data-shot"));
        return;
      }
      b = t.closest("[data-shot-step]");
      if (b) {
        show(shot + +b.getAttribute("data-shot-step"));
        return;
      }
      if (t.closest("[data-lightbox]")) openLightbox(e);
    });

    // ←/→ while focus is anywhere in the gallery.
    gallery.addEventListener("keydown", function (e) {
      if (images.length < 2) return;
      if (e.key === "ArrowLeft" || e.key === "ArrowRight") {
        e.preventDefault();
        show(shot + (e.key === "ArrowRight" ? 1 : -1));
        var on = gallery.querySelector(".sk-thumb.is-on");
        if (on && document.activeElement && document.activeElement.classList.contains("sk-thumb")) on.focus();
      }
    });

    // Swipe on the main image.
    var sx = null;
    var sy = null;
    var mainBox = gallery.querySelector(".sk-g-main");
    if (mainBox) {
      mainBox.addEventListener("touchstart", function (e) {
        sx = e.touches[0].clientX;
        sy = e.touches[0].clientY;
      }, { passive: true });
      mainBox.addEventListener("touchend", function (e) {
        if (sx === null || images.length < 2) return;
        var dx = e.changedTouches[0].clientX - sx;
        var dy = e.changedTouches[0].clientY - sy;
        if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy)) show(shot + (dx < 0 ? 1 : -1));
        sx = sy = null;
      });
    }
  }

  // PhotoSwipe (v4, shipped and printed by WooCommerce when the lightbox is supported).
  function openLightbox(e) {
    var el = document.querySelector(".pswp");
    if (!el || typeof window.PhotoSwipe === "undefined" || typeof window.PhotoSwipeUI_Default === "undefined") return; // fall back to the link
    e.preventDefault();
    var list = tempImage ? [tempImage] : images;
    var items = list.map(function (img) {
      return { src: img.full, w: img.w || 1200, h: img.h || 1200, title: mainImg ? mainImg.alt : "" };
    });
    var opts = (window.wc_single_product_params && window.wc_single_product_params.photoswipe_options) || {};
    opts = Object.assign({ shareEl: false, history: false, showHideOpacity: true }, opts, { index: tempImage ? 0 : shot });
    new window.PhotoSwipe(el, window.PhotoSwipeUI_Default, items, opts).init();
  }

  /* ───────────────────────── Form, quantity, stock ───────────────────────── */
  var form = document.querySelector("[data-sk-buy-form]");
  var qty = document.getElementById("pdp-qty");
  var priceBox = document.getElementById("pdp-price");
  var stockEl = document.getElementById("pdp-stock");
  var notices = document.getElementById("pdp-notices");
  var barPrice = document.getElementById("pdp-bar-price");
  var mainAdd = form ? form.querySelector("[data-pdp-add-main]") : null;
  var mainBuy = form ? form.querySelector("[data-pdp-buy-main]") : null;
  var bar = document.querySelector("[data-pdp-bar]");
  var isVariable = !!form && form.classList.contains("variations_form");
  var defaultMax = qty ? +qty.max || 20 : 20;
  var defaultBar = barPrice ? barPrice.innerHTML : "";

  function clampQty() {
    if (!qty) return;
    var min = +qty.min || 1;
    var max = +qty.max || 20;
    var v = Math.round(+qty.value) || min;
    qty.value = Math.min(max, Math.max(min, v));
  }
  function setMaxQty(n) {
    if (!qty) return;
    qty.max = n > 0 ? n : defaultMax;
    clampQty();
  }
  if (form && qty) {
    form.addEventListener("click", function (e) {
      var b = e.target instanceof Element ? e.target.closest("[data-qty-step]") : null;
      if (!b) return;
      qty.value = (+qty.value || 1) + +b.getAttribute("data-qty-step");
      clampQty();
      qty.dispatchEvent(new Event("change", { bubbles: true }));
    });
    qty.addEventListener("change", clampQty);
  }

  function setStock(text, state) {
    if (!stockEl) return;
    stockEl.textContent = text;
    stockEl.className = "sk-pdp-stock sk-pdp-stock--" + (state || "in");
  }
  function setBuyDisabled(off) {
    [mainAdd, mainBuy].concat(bar ? Array.prototype.slice.call(bar.querySelectorAll("button")) : []).forEach(function (b) {
      if (b) b.disabled = !!off;
    });
  }

  function clearNotices() {
    if (notices) notices.innerHTML = "";
  }
  function showNotices(html) {
    if (!notices) return;
    notices.innerHTML = html;
    var r = notices.getBoundingClientRect();
    if (r.top < 0 || r.bottom > window.innerHeight) notices.scrollIntoView({ behavior: "smooth", block: "center" });
  }

  /* ───────────────────────── Variations / swatches ───────────────────────── */
  var variants = document.getElementById("pdp-variants");

  function needsChoice() {
    if (!isVariable) return false;
    var id = form.querySelector("input.variation_id");
    return !id || !+id.value;
  }
  function promptChoice() {
    if (!variants) return;
    variants.scrollIntoView({ behavior: "smooth", block: "center" });
    variants.classList.remove("is-prompt");
    void variants.offsetWidth; // restart the animation
    variants.classList.add("is-prompt");
    toast(i18n.choose, "palette");
    var first = variants.querySelector(".sk-swatch, select");
    if (first) first.focus({ preventScroll: true });
  }

  function syncSwatches() {
    if (!variants) return;
    variants.querySelectorAll(".sk-variant--colour").forEach(function (group) {
      var select = group.querySelector("select");
      var name = group.querySelector("[data-variant-name]");
      var current = "";
      group.querySelectorAll(".sk-swatch").forEach(function (sw) {
        var on = !!select && select.value === sw.getAttribute("data-value");
        sw.classList.toggle("is-on", on);
        sw.setAttribute("aria-pressed", on ? "true" : "false");
        if (on) current = sw.getAttribute("data-label");
        // WooCommerce marks attached/possible options with .enabled.
        var opt = select ? select.querySelector('option[value="' + (window.CSS && CSS.escape ? CSS.escape(sw.getAttribute("data-value")) : sw.getAttribute("data-value")) + '"]') : null;
        var possible = !!opt && (!opt.classList.length || opt.classList.contains("enabled") || !opt.classList.contains("attached"));
        sw.classList.toggle("is-disabled", !possible);
      });
      if (name) name.textContent = current;
    });
  }

  if (isVariable && variants) {
    // Swatches replace the colour <select> once JS runs.
    variants.querySelectorAll("[data-swatches]").forEach(function (s) {
      s.hidden = false;
    });
    variants.querySelectorAll("[data-swatch-select]").forEach(function (s) {
      s.classList.add("is-js-hidden");
    });

    variants.addEventListener("click", function (e) {
      var sw = e.target instanceof Element ? e.target.closest(".sk-swatch") : null;
      if (!sw) return;
      var select = sw.closest(".sk-variant").querySelector("select");
      if (!select) return;
      var value = sw.getAttribute("data-value");
      if ($) $(select).val(value).trigger("change");
      else {
        select.value = value;
        select.dispatchEvent(new Event("change", { bubbles: true }));
      }
      variants.classList.remove("is-prompt");
      syncSwatches();
    });
  }

  if (isVariable && $) {
    var $form = $(form);
    $form.on("woocommerce_update_variation_values", syncSwatches);
    $form.on("found_variation", function (e, v) {
      clearNotices();
      if (priceBox && v.skiff_price_html) priceBox.innerHTML = v.skiff_price_html;
      if (barPrice && v.skiff_bar_price) barPrice.innerHTML = v.skiff_bar_price;
      if (v.skiff_stock_text) setStock(v.skiff_stock_text, v.skiff_stock_state);
      setMaxQty(+v.skiff_max_qty || defaultMax);
      setBuyDisabled(!v.skiff_purchasable);
      showVariationImage(v.image);
      syncSwatches();
    });
    $form.on("reset_data", function () {
      if (priceBox) priceBox.innerHTML = priceBox.getAttribute("data-default");
      if (barPrice) barPrice.innerHTML = defaultBar;
      if (stockEl) setStock(stockEl.getAttribute("data-default"), stockEl.getAttribute("data-default-state"));
      setMaxQty(defaultMax);
      setBuyDisabled(stockEl && stockEl.getAttribute("data-default-state") === "out");
      if (tempImage || shot !== 0) show(0);
      syncSwatches();
    });
    syncSwatches();
  }

  /* ───────────────────────── Add to Cart / Buy Now ───────────────────────── */
  // Guard both main buttons: a variable product needs a choice first (stops WooCommerce's alert()).
  [mainAdd, mainBuy].forEach(function (b) {
    if (!b) return;
    b.addEventListener("click", function (e) {
      if (b.disabled) return;
      if (needsChoice()) {
        e.preventDefault();
        e.stopPropagation();
        promptChoice();
      }
    });
  });

  function addToCart(btn) {
    clearNotices();
    var body = new URLSearchParams();
    new FormData(form).forEach(function (value, key) {
      if (key !== "skiff_buy_now" && key !== "add-to-cart") body.append(key, value);
    });
    var url = cfg.addUrl;
    if (isVariable) {
      url = cfg.variationUrl;
      body.set("nonce", cfg.nonce || "");
    } else {
      body.set("product_id", form.getAttribute("data-product_id"));
    }

    btn.classList.add("is-loading");
    btn.setAttribute("aria-busy", "true");

    fetch(url, {
      method: "POST",
      credentials: "same-origin",
      headers: { "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8" },
      body: body.toString(),
    })
      .then(function (r) {
        return r.json();
      })
      .then(function (res) {
        if (!res) throw new Error("empty");
        if (res.error) {
          if (res.notices) return showNotices(res.notices);
          return fetchNotices();
        }
        if (res.fragments && $) {
          // cart-drawer.js applies the fragments and opens the mini cart.
          $(document.body).trigger("added_to_cart", [res.fragments, res.cart_hash, $(btn)]);
        }
      })
      .catch(function () {
        toast(i18n.error, "error");
      })
      .finally(function () {
        btn.classList.remove("is-loading");
        btn.removeAttribute("aria-busy");
      });
  }

  // wc-ajax=add_to_cart only returns { error, product_url }; the reason is in the session notices.
  function fetchNotices() {
    var body = new URLSearchParams();
    body.set("nonce", cfg.nonce || "");
    return fetch(cfg.noticesUrl, { method: "POST", credentials: "same-origin", body: body })
      .then(function (r) {
        return r.json();
      })
      .then(function (res) {
        if (res && res.notices) showNotices(res.notices);
        else toast(i18n.error, "error");
      });
  }

  if (form && cfg.addUrl) {
    form.addEventListener("submit", function (e) {
      var btn = e.submitter;
      // Buy Now posts the form normally; the server redirects to checkout.
      if (btn && btn.name === "skiff_buy_now") return;
      e.preventDefault();
      if (needsChoice()) {
        promptChoice();
        return;
      }
      if (!mainAdd || mainAdd.disabled || mainAdd.classList.contains("is-loading")) return;
      clampQty();
      addToCart(mainAdd);
    });
  }

  /* ───────────────────────── Sticky mobile bar ───────────────────────── */
  var buyRow = document.getElementById("pdp-buy-row");
  if (bar && buyRow) {
    bar.hidden = false;
    var barShown = null;
    var ticking = false;
    // Shown once the main buy buttons are above the viewport. A scroll check (not an
    // IntersectionObserver) so fast flings/anchor jumps past the buttons are caught too.
    var updateBar = function () {
      ticking = false;
      var shown = buyRow.getBoundingClientRect().bottom < 0;
      if (shown === barShown) return;
      barShown = shown;
      bar.classList.toggle("is-shown", shown);
      bar.setAttribute("aria-hidden", shown ? "false" : "true");
      bar.inert = !shown;
      document.body.classList.toggle("sk-pdp-bar-on", shown);
    };
    var requestBar = function () {
      if (!ticking) {
        ticking = true;
        window.requestAnimationFrame(updateBar);
      }
    };
    window.addEventListener("scroll", requestBar, { passive: true });
    window.addEventListener("resize", requestBar);
    updateBar();

    bar.addEventListener("click", function (e) {
      var b = e.target instanceof Element ? e.target.closest("button") : null;
      if (!b || b.disabled) return;
      if (needsChoice()) {
        promptChoice();
        return;
      }
      if (b.hasAttribute("data-pdp-add") && mainAdd) mainAdd.click();
      if (b.hasAttribute("data-pdp-buy") && mainBuy) mainBuy.click();
    });
  }

  /* ───────────────────────── Tabs ───────────────────────── */
  var tablist = document.getElementById("pdp-tabs");
  if (tablist) {
    var tabs = Array.prototype.slice.call(tablist.querySelectorAll('[role="tab"]'));
    var activate = function (tab, focus) {
      tabs.forEach(function (t) {
        var on = t === tab;
        t.classList.toggle("is-on", on);
        t.setAttribute("aria-selected", on ? "true" : "false");
        t.tabIndex = on ? 0 : -1;
        var panel = document.getElementById(t.getAttribute("aria-controls"));
        if (panel) panel.hidden = !on;
      });
      if (focus) tab.focus();
    };
    tablist.addEventListener("click", function (e) {
      var t = e.target instanceof Element ? e.target.closest('[role="tab"]') : null;
      if (t) activate(t, false);
    });
    tablist.addEventListener("keydown", function (e) {
      var i = tabs.indexOf(document.activeElement);
      if (i < 0) return;
      var next = null;
      if (e.key === "ArrowRight") next = tabs[(i + 1) % tabs.length];
      else if (e.key === "ArrowLeft") next = tabs[(i - 1 + tabs.length) % tabs.length];
      else if (e.key === "Home") next = tabs[0];
      else if (e.key === "End") next = tabs[tabs.length - 1];
      if (next) {
        e.preventDefault();
        activate(next, true);
      }
    });
    activate(tabs.filter(function (t) { return t.getAttribute("aria-selected") === "true"; })[0] || tabs[0], false);
  }

  /* ───────────────────────── Reviews ───────────────────────── */
  var panel = document.querySelector("[data-review-panel]");
  var toggles = document.querySelectorAll("[data-review-toggle]");
  function setPanel(open, focus) {
    if (!panel) return;
    panel.classList.toggle("is-open", open);
    toggles.forEach(function (t) {
      t.setAttribute("aria-expanded", open ? "true" : "false");
    });
    if (open && focus) {
      var f = panel.querySelector("p.stars a, #rating, #comment, input, textarea");
      if (f) f.focus({ preventScroll: true });
      panel.scrollIntoView({ behavior: "smooth", block: "start" });
    }
  }
  toggles.forEach(function (t) {
    t.addEventListener("click", function (e) {
      e.preventDefault();
      setPanel(!panel.classList.contains("is-open"), true);
    });
  });
  if (panel && /^#(review_form_wrapper|review_form|respond)$/.test(location.hash)) setPanel(true, false);

  var list = document.getElementById("rv-list");
  var more = list ? list.querySelector("[data-reviews-more]") : null;
  if (list && more) {
    var per = +list.getAttribute("data-per-page") || 5;
    var hiddenItems = function () {
      return list.querySelectorAll("[data-more]:not(.is-revealed)");
    };
    hiddenItems().forEach(function (r) {
      r.hidden = true;
    });
    more.hidden = false;
    more.addEventListener("click", function () {
      var items = hiddenItems();
      for (var k = 0; k < Math.min(per, items.length); k++) {
        items[k].hidden = false;
        items[k].classList.add("is-revealed");
      }
      if (!hiddenItems().length) more.remove();
    });
  }
})();
