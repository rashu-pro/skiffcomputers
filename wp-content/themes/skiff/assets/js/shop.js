/**
 * Skiff product listing: price slider ↔ inputs, filter form submit (clean URLs),
 * mobile filter sheet (overlay, Esc, focus trap), sort menus, and "Load more"
 * (fetches the next paginated URL, appends its cards, updates progress + URL).
 *
 * Everything here enhances server-rendered, URL-driven markup; the page works without it.
 * Needs: header.js (window.skiffOverlay.toast) and window.skiffShop { i18n }.
 */
(function () {
  "use strict";

  var cfg = window.skiffShop || {};
  var i18n = cfg.i18n || {};
  var root = document.documentElement;
  var GAP = 50; // minimum distance between the two price handles (design)
  var FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select, textarea, summary';

  root.classList.add("sk-shop-js");

  function isMobile() {
    return window.matchMedia("(max-width: 819.98px)").matches;
  }
  function fmt(str, args) {
    var i = 0;
    return String(str).replace(/%(\d+)\$s|%s/g, function (m, n) {
      return args[n ? n - 1 : i++];
    });
  }
  function num(n) {
    return Number(n).toLocaleString();
  }

  /* ───────── Mobile filter sheet ───────── */
  var sheet = document.querySelector("[data-filters-sheet]");
  var form = sheet && sheet.querySelector("[data-filters-form]");
  var sheetOpener = null;

  function sheetOpen() {
    return !!sheet && sheet.classList.contains("is-open");
  }
  function setExpanded(v) {
    document.querySelectorAll("[data-filters-open]").forEach(function (b) {
      b.setAttribute("aria-expanded", v ? "true" : "false");
    });
  }
  function openSheet(opener) {
    if (!sheet) return;
    sheetOpener = opener || document.activeElement;
    sheet.classList.add("is-open");
    sheet.setAttribute("role", "dialog");
    sheet.setAttribute("aria-modal", "true");
    sheet.setAttribute("aria-label", form.getAttribute("aria-label") || "");
    root.classList.add("sk-lock");
    setExpanded(true);
    var close = sheet.querySelector("[data-filters-close]");
    if (close) setTimeout(function () { close.focus(); }, 30);
  }
  function closeSheet() {
    if (!sheetOpen()) return;
    sheet.classList.remove("is-open");
    sheet.removeAttribute("role");
    sheet.removeAttribute("aria-modal");
    sheet.removeAttribute("aria-label");
    root.classList.remove("sk-lock");
    setExpanded(false);
    if (location.hash === "#filters-wrap") history.replaceState(null, "", location.pathname + location.search);
    if (sheetOpener && sheetOpener.focus) sheetOpener.focus();
  }
  function trapFocus(e) {
    if (!sheetOpen() || e.key !== "Tab") return;
    var items = Array.prototype.filter.call(form.querySelectorAll(FOCUSABLE), function (el) {
      return el.offsetParent !== null;
    });
    if (!items.length) return;
    var first = items[0];
    var last = items[items.length - 1];
    if (e.shiftKey && (document.activeElement === first || !form.contains(document.activeElement))) {
      e.preventDefault();
      last.focus();
    } else if (!e.shiftKey && (document.activeElement === last || !form.contains(document.activeElement))) {
      e.preventDefault();
      first.focus();
    }
  }
  // Opened through :target without JS (e.g. restored from history): switch to the JS sheet.
  if (sheet && location.hash === "#filters-wrap" && isMobile()) openSheet(null);

  /* ───────── Price slider + form ───────── */
  var pending = false;

  function markPending() {
    pending = true;
    var show = form && form.querySelector("[data-filters-show]");
    if (show && show.getAttribute("data-pending-label")) show.textContent = show.getAttribute("data-pending-label");
  }

  // Navigate to the form's URL, leaving out params at their defaults.
  function submitFilters() {
    var max = +form.getAttribute("data-max");
    var params = new URLSearchParams();
    new FormData(form).forEach(function (value, key) {
      value = String(value).trim();
      if (value === "") return;
      if (key === "min_price" && +value <= 0) return;
      if (key === "max_price" && +value >= max) return;
      params.append(key, value);
    });
    var qs = params.toString();
    window.location.href = form.getAttribute("action") + (qs ? "?" + qs : "");
  }

  if (form) {
    var dual = form.querySelector("[data-dual]");
    var rMin = form.querySelector("#r-min");
    var rMax = form.querySelector("#r-max");
    var iMin = form.querySelector("#f-min");
    var iMax = form.querySelector("#f-max");
    var fill = form.querySelector("#range-fill");
    var maxP = +form.getAttribute("data-max");
    // The price inputs are absent in catalogue mode (prices hidden).
    var hasPrice = !!(iMin && iMax && rMin && rMax && fill);
    var S = { min: hasPrice ? +iMin.value || 0 : 0, max: hasPrice ? +iMax.value || maxP : maxP };

    var sync = function () {
      if (!hasPrice) return;
      rMin.value = S.min;
      rMax.value = S.max;
      iMin.value = S.min;
      iMax.value = S.max;
      fill.style.left = (S.min / maxP) * 100 + "%";
      fill.style.right = 100 - (S.max / maxP) * 100 + "%";
    };
    var commit = function () {
      // Desktop applies straight away; in the mobile sheet the "Show results" button applies.
      if (sheetOpen() || isMobile()) markPending();
      else submitFilters();
    };

    if (dual && hasPrice) {
      rMin.addEventListener("input", function () {
        S.min = Math.min(+rMin.value, S.max - GAP);
        sync();
      });
      rMax.addEventListener("input", function () {
        S.max = Math.max(+rMax.value, S.min + GAP);
        sync();
      });
      rMin.addEventListener("change", commit);
      rMax.addEventListener("change", commit);
    }
    if (hasPrice) iMin.addEventListener("change", function () {
      S.min = Math.max(0, Math.min(+iMin.value || 0, S.max));
      sync();
      commit();
    });
    if (hasPrice) iMax.addEventListener("change", function () {
      S.max = Math.min(maxP, Math.max(+iMax.value || maxP, S.min));
      sync();
      commit();
    });

    form.addEventListener("submit", function (e) {
      e.preventDefault();
      var btn = e.submitter;
      // "Show N results" with nothing changed just closes the sheet.
      if (btn && btn.hasAttribute("data-filters-show") && !pending) {
        closeSheet();
        return;
      }
      submitFilters();
    });
    sync();
  }

  /* ───────── Sort menus ───────── */
  var sortD = document.getElementById("sort");
  var sortM = document.getElementById("sort-menu-m");

  function closeSortM() {
    if (!sortM || !sortM.classList.contains("is-open")) return;
    sortM.classList.remove("is-open");
    document.querySelectorAll("[data-sort-toggle]").forEach(function (b) {
      b.setAttribute("aria-expanded", "false");
    });
  }

  /* ───────── Load more ───────── */
  var more = document.getElementById("more");
  var grid = document.getElementById("shop-grid");

  function updateProgress(first, last, total) {
    more.setAttribute("data-last", last);
    var txt = document.getElementById("more-txt");
    var bar = document.getElementById("more-fill");
    var count = document.getElementById("result-count");
    if (txt && i18n.seen) txt.textContent = fmt(i18n.seen, [num(last), num(total)]);
    if (bar) bar.style.width = (total ? (last / total) * 100 : 0) + "%";
    if (count) {
      count.textContent = first <= 1 ? fmt(i18n.showing, [num(last), num(total)]) : fmt(i18n.showingRange, [num(first), num(last), num(total)]);
    }
  }

  function loadMore(link) {
    var url = link.href;
    var label = link.textContent;
    link.classList.add("is-loading");
    link.setAttribute("aria-busy", "true");
    if (link.getAttribute("data-loading-label")) link.textContent = link.getAttribute("data-loading-label");

    fetch(url, { credentials: "same-origin", headers: { "X-Requested-With": "XMLHttpRequest" } })
      .then(function (r) {
        if (!r.ok) throw new Error("HTTP " + r.status);
        return r.text();
      })
      .then(function (html) {
        var doc = new DOMParser().parseFromString(html, "text/html");
        var newGrid = doc.getElementById("shop-grid");
        var newMore = doc.getElementById("more");
        if (!newGrid || !newMore) throw new Error("unexpected page");

        Array.prototype.forEach.call(newGrid.children, function (card) {
          grid.appendChild(document.importNode(card, true));
        });

        updateProgress(+more.getAttribute("data-first"), +newMore.getAttribute("data-last"), +newMore.getAttribute("data-total"));

        var nextLink = newMore.querySelector("[data-load-more]");
        if (nextLink) {
          link.href = nextLink.getAttribute("href");
          link.textContent = label;
        } else {
          link.remove();
        }
        var pages = document.getElementById("pages");
        var newPages = doc.getElementById("pages");
        if (pages && newPages) pages.innerHTML = newPages.innerHTML;

        history.replaceState(history.state, "", url);

        // Keep keyboard users where the new cards start.
        var focusTarget = added[0] && added[0].querySelector(".sk-card__title");
        if (focusTarget) focusTarget.focus({ preventScroll: true });
      })
      .catch(function () {
        link.textContent = label;
        if (window.skiffOverlay && i18n.loadError) window.skiffOverlay.toast(i18n.loadError, "error");
      })
      .finally(function () {
        link.classList.remove("is-loading");
        link.removeAttribute("aria-busy");
      });
  }

  /* ───────── Delegated clicks & keys ───────── */
  document.addEventListener("click", function (e) {
    var t = e.target instanceof Element ? e.target : e.target.parentElement;
    if (!t) return;
    var el;

    if ((el = t.closest("[data-filters-open]"))) {
      e.preventDefault();
      openSheet(el);
      return;
    }
    if ((el = t.closest("[data-filters-close]"))) {
      e.preventDefault();
      closeSheet();
      return;
    }
    if (sheetOpen() && t === sheet) {
      closeSheet();
      return;
    }
    if ((el = t.closest("[data-sort-toggle]"))) {
      e.preventDefault();
      var open = !sortM.classList.contains("is-open");
      sortM.classList.toggle("is-open", open);
      el.setAttribute("aria-expanded", open ? "true" : "false");
      return;
    }
    if ((el = t.closest("[data-load-more]"))) {
      e.preventDefault();
      if (!el.classList.contains("is-loading")) loadMore(el);
      return;
    }
    // Outside clicks close the sort menus.
    if (sortD && sortD.open && !t.closest("#sort")) sortD.open = false;
    if (sortM && !t.closest("#sort-menu-m")) closeSortM();
  });

  document.addEventListener("keydown", function (e) {
    if (e.key === "Escape") {
      if (sheetOpen()) {
        closeSheet();
        return;
      }
      if (sortD && sortD.open) {
        sortD.open = false;
        sortD.querySelector("summary").focus();
      }
      closeSortM();
      return;
    }
    trapFocus(e);
  });

  // Leaving the mobile layout with the sheet open (rotate / resize): release the page.
  window.addEventListener("resize", function () {
    if (sheetOpen() && !isMobile()) closeSheet();
  });
})();
