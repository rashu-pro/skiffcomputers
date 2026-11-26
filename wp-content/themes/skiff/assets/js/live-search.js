/**
 * Skiff live search: product dropdown under the header search forms (mobile + desktop).
 *
 * - Fetches wc-ajax=skiff_search (inc/live-search.php) after minChars, debounced; stale requests
 *   are aborted and terms already fetched are reused from memory.
 * - Dropdown: matching categories (chips), products (thumbnail, name with the match marked,
 *   category, price / old price), "See all results"; empty state with suggestion chips.
 * - Combobox a11y: role=combobox on the input, listbox of options, aria-activedescendant,
 *   ↑/↓ to move, Enter to open the active result (otherwise the form submits as normal), Esc to close.
 * Built with DOM APIs only (no HTML from the server). Needs window.skiffSearch.
 */
(function () {
  "use strict";

  var cfg = window.skiffSearch;
  if (!cfg || !window.fetch) return;

  var i18n = cfg.i18n || {};
  var cache = {};
  var uid = 0;

  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text != null) n.textContent = text;
    return n;
  }
  function fmt(str) {
    var args = Array.prototype.slice.call(arguments, 1);
    var i = 0;
    return String(str).replace(/%(\d+\$)?s/g, function (m, pos) {
      return pos ? args[parseInt(pos, 10) - 1] : args[i++];
    });
  }
  function norm(q) {
    return q.replace(/\s+/g, " ").trim();
  }

  /* Name with the matched part in <mark>. */
  function highlight(name, q) {
    var frag = document.createDocumentFragment();
    var idx = name.toLowerCase().indexOf(q.toLowerCase());
    if (idx < 0 || !q) {
      frag.appendChild(document.createTextNode(name));
      return frag;
    }
    frag.appendChild(document.createTextNode(name.slice(0, idx)));
    frag.appendChild(el("mark", "", name.slice(idx, idx + q.length)));
    frag.appendChild(document.createTextNode(name.slice(idx + q.length)));
    return frag;
  }

  function init(form) {
    var input = form.querySelector('input[type="search"]');
    if (!input) return;
    var id = "sk-ls-" + ++uid;

    var panel = el("div", "sk-ls");
    panel.id = id;
    panel.hidden = true;
    var status = el("p", "sk-ls__sr screen-reader-text");
    status.setAttribute("role", "status");
    status.setAttribute("aria-live", "polite");
    form.appendChild(panel);
    form.appendChild(status);
    form.classList.add("has-ls");

    input.setAttribute("role", "combobox");
    input.setAttribute("aria-autocomplete", "list");
    input.setAttribute("aria-expanded", "false");
    input.setAttribute("aria-controls", id);
    input.setAttribute("autocomplete", "off");

    var timer = 0;
    var ctrl = null;
    var shownFor = "";
    var active = -1;
    var optCount = 0;

    function options() {
      return panel.querySelectorAll('[role="option"]');
    }
    function setActive(i) {
      var opts = options();
      opts.forEach(function (o) {
        o.classList.remove("is-active");
        o.setAttribute("aria-selected", "false");
      });
      active = opts.length ? (i + opts.length) % opts.length : -1;
      if (active < 0 || i < 0) {
        active = -1;
        input.removeAttribute("aria-activedescendant");
        return;
      }
      var o = opts[active];
      o.classList.add("is-active");
      o.setAttribute("aria-selected", "true");
      input.setAttribute("aria-activedescendant", o.id);
      o.scrollIntoView({ block: "nearest" });
    }
    function open() {
      panel.hidden = false;
      form.classList.add("is-ls-open");
      input.setAttribute("aria-expanded", "true");
    }
    function close() {
      panel.hidden = true;
      form.classList.remove("is-ls-open");
      input.setAttribute("aria-expanded", "false");
      setActive(-1);
    }

    function option(href, cls) {
      var a = el("a", cls);
      a.href = href;
      a.id = id + "-o" + optCount++;
      a.setAttribute("role", "option");
      a.setAttribute("aria-selected", "false");
      a.tabIndex = -1;
      return a;
    }

    function chips(list, label) {
      var wrap = el("div", "sk-ls__sec");
      wrap.appendChild(el("span", "sk-ls__label", label));
      var row = el("div", "sk-ls__chips");
      list.forEach(function (c) {
        var a = option(c.url || c.href, "sk-chip sk-chip--sm");
        a.textContent = c.name || c.label;
        row.appendChild(a);
      });
      wrap.appendChild(row);
      return wrap;
    }

    function render(q, data) {
      panel.textContent = "";
      optCount = 0;
      setActive(-1);
      var list = el("div", "sk-ls__list");
      list.setAttribute("role", "listbox");
      list.setAttribute("aria-label", i18n.products || "");
      panel.appendChild(list);

      if (!data.products.length && !data.categories.length) {
        var empty = el("div", "sk-ls__empty");
        empty.appendChild(el("p", "sk-ls__empty-title", fmt(i18n.noResults, q)));
        list.appendChild(empty);
        if (cfg.suggestions && cfg.suggestions.length) {
          list.appendChild(chips(cfg.suggestions, i18n.tryInstead));
        }
        status.textContent = fmt(i18n.noResults, q);
      } else {
        if (data.categories.length) list.appendChild(chips(data.categories, i18n.categories));
        if (data.products.length) {
          var sec = el("div", "sk-ls__sec");
          sec.appendChild(el("span", "sk-ls__label", i18n.products));
          data.products.forEach(function (p) {
            var a = option(p.url, "sk-ls__item");
            var img = el("img", "sk-ls__img");
            img.src = p.img;
            img.alt = "";
            img.width = 48;
            img.height = 48;
            img.loading = "lazy";
            var body = el("span", "sk-ls__body");
            var name = el("span", "sk-ls__name");
            name.appendChild(highlight(p.name, q));
            body.appendChild(name);
            var meta = p.inStock ? p.category : i18n.outOfStock;
            if (meta) body.appendChild(el("span", "sk-ls__meta", meta));
            var price = el("span", "sk-ls__price");
            if (p.price) price.appendChild(el("b", "", p.price));
            if (p.old) price.appendChild(el("s", "", p.old));
            a.appendChild(img);
            a.appendChild(body);
            a.appendChild(price);
            sec.appendChild(a);
          });
          list.appendChild(sec);
        }
        status.textContent = fmt(i18n.announce, data.products.length + data.categories.length);
      }

      var all = option(data.url, "sk-ls__all");
      all.textContent = data.total > 0 ? fmt(i18n.seeAll, data.total, q) : fmt(i18n.seeAllOne, q);
      var arrow = el("span", "sk-ms", "arrow_forward");
      arrow.setAttribute("aria-hidden", "true");
      all.appendChild(arrow);
      list.appendChild(all);

      shownFor = q;
      open();
    }

    function loading() {
      panel.textContent = "";
      var row = el("div", "sk-ls__loading");
      row.appendChild(el("span", "sk-ls__spinner"));
      row.appendChild(document.createTextNode(i18n.searching));
      panel.appendChild(row);
      shownFor = "";
      open();
      status.textContent = i18n.searching;
    }

    function search(q) {
      if (cache[q]) {
        render(q, cache[q]);
        return;
      }
      if (ctrl) ctrl.abort();
      ctrl = window.AbortController ? new AbortController() : null;
      loading();
      var url =
        cfg.url +
        (cfg.url.indexOf("?") < 0 ? "?" : "&") +
        "q=" +
        encodeURIComponent(q) +
        "&nonce=" +
        encodeURIComponent(cfg.nonce);
      fetch(url, { credentials: "same-origin", signal: ctrl ? ctrl.signal : undefined })
        .then(function (r) {
          if (!r.ok) throw new Error(r.status);
          return r.json();
        })
        .then(function (res) {
          if (!res || !res.success) throw new Error("search");
          cache[q] = res.data;
          if (norm(input.value) === q) render(q, res.data);
        })
        .catch(function (err) {
          if (err && err.name === "AbortError") return;
          panel.textContent = "";
          panel.appendChild(el("p", "sk-ls__empty-title sk-ls__error", i18n.error));
          open();
        });
    }

    input.addEventListener("input", function () {
      clearTimeout(timer);
      var q = norm(input.value);
      if (q.length < cfg.minChars) {
        if (ctrl) ctrl.abort();
        close();
        shownFor = "";
        return;
      }
      timer = setTimeout(function () {
        search(q);
      }, 220);
    });

    input.addEventListener("focus", function () {
      var q = norm(input.value);
      if (q.length >= cfg.minChars && q === shownFor && panel.childNodes.length) open();
    });

    input.addEventListener("keydown", function (e) {
      var opts = options();
      if (e.key === "ArrowDown" || e.key === "ArrowUp") {
        if (panel.hidden) {
          if (shownFor && shownFor === norm(input.value)) open();
          else return;
        }
        e.preventDefault();
        setActive(active < 0 ? (e.key === "ArrowDown" ? 0 : opts.length - 1) : active + (e.key === "ArrowDown" ? 1 : -1));
      } else if (e.key === "Enter") {
        if (!panel.hidden && active > -1 && opts[active]) {
          e.preventDefault();
          window.location.href = opts[active].href;
        }
      } else if (e.key === "Escape") {
        if (!panel.hidden) {
          e.preventDefault();
          close();
        }
      }
    });

    // Keep focus in the input while clicking inside the panel.
    panel.addEventListener("mousedown", function (e) {
      if (e.target.closest("a")) return;
      e.preventDefault();
    });

    document.addEventListener("click", function (e) {
      if (!form.contains(e.target)) close();
    });
    form.addEventListener("focusout", function (e) {
      if (e.relatedTarget && !form.contains(e.relatedTarget)) close();
    });
  }

  document.querySelectorAll("form.sk-search").forEach(init);
})();
