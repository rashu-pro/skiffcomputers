/**
 * Skiff homepage: hero slider (arrows, dots, 6s autoplay, pause on hover, swipe), Featured
 * Products tabs
 * and the Flash Deals countdown (counts down to the timestamp in data-sk-countdown).
 */
(function () {
  "use strict";

  function initHero() {
    var hero = document.querySelector("[data-sk-hero]");
    if (!hero) return;
    var track = hero.querySelector(".sk-hero__track");
    var slides = track ? track.querySelectorAll(".sk-hero__slide") : [];
    if (slides.length < 2) return;

    var dots = document.querySelectorAll("#hero-dots .sk-dot");
    var reduced = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    var i = 0;
    var timer;

    function go(n) {
      i = (n + slides.length) % slides.length;
      track.style.transform = "translateX(-" + i * 100 + "%)";
      dots.forEach(function (d, k) {
        d.classList.toggle("is-on", k === i);
      });
      slides.forEach(function (s, k) {
        if (s.tagName === "A") s.tabIndex = k === i ? 0 : -1;
      });
    }
    function stop() {
      clearInterval(timer);
    }
    function auto() {
      stop();
      if (reduced) return;
      timer = setInterval(function () {
        go(i + 1);
      }, 6000);
    }

    dots.forEach(function (d) {
      d.addEventListener("click", function () {
        go(+d.getAttribute("data-slide"));
        auto();
      });
    });
    hero.querySelectorAll("[data-hero]").forEach(function (b) {
      b.addEventListener("click", function () {
        go(i + +b.getAttribute("data-hero"));
        auto();
      });
    });
    hero.addEventListener("mouseenter", stop);
    hero.addEventListener("mouseleave", auto);

    var sx = null;
    hero.addEventListener(
      "touchstart",
      function (e) {
        sx = e.touches[0].clientX;
        stop();
      },
      { passive: true },
    );
    hero.addEventListener("touchend", function (e) {
      if (sx === null) return;
      var dx = e.changedTouches[0].clientX - sx;
      if (Math.abs(dx) > 40) go(i + (dx < 0 ? 1 : -1));
      sx = null;
      auto();
    });

    auto();
  }

  function initCountdown() {
    var box = document.querySelector("[data-sk-countdown]");
    if (!box) return;
    var end = +box.getAttribute("data-sk-countdown");
    var h = box.querySelector('[data-cd="h"]');
    var m = box.querySelector('[data-cd="m"]');
    var s = box.querySelector('[data-cd="s"]');
    var timer;

    function pad(n) {
      return String(n).padStart(2, "0");
    }
    function tick() {
      var left = Math.max(0, Math.floor((end - Date.now()) / 1000));
      h.textContent = pad(Math.floor(left / 3600));
      m.textContent = pad(Math.floor(left / 60) % 60);
      s.textContent = pad(left % 60);
      if (!left) clearInterval(timer);
    }
    tick();
    timer = setInterval(tick, 1000);
  }

  /* Featured Products tabs (template-parts/home/featured-tabs.php): click + arrow keys. */
  function initTabs() {
    document.querySelectorAll("[data-sk-tabs]").forEach(function (box) {
      var tabs = Array.prototype.slice.call(box.querySelectorAll('[role="tab"]'));
      if (!tabs.length) return;
      function select(tab, focus) {
        tabs.forEach(function (t) {
          var on = t === tab;
          t.classList.toggle("is-on", on);
          t.setAttribute("aria-selected", on ? "true" : "false");
          t.tabIndex = on ? 0 : -1;
          var panel = document.getElementById(t.getAttribute("aria-controls"));
          if (panel) panel.hidden = !on;
        });
        if (focus) tab.focus();
      }
      tabs.forEach(function (t, i) {
        t.addEventListener("click", function () {
          select(t);
        });
        t.addEventListener("keydown", function (e) {
          var d = e.key === "ArrowRight" ? 1 : e.key === "ArrowLeft" ? -1 : 0;
          if (!d) return;
          e.preventDefault();
          select(tabs[(i + d + tabs.length) % tabs.length], true);
        });
      });
    });
  }

  function boot() {
    initHero();
    initCountdown();
    initTabs();
  }
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", boot);
  } else {
    boot();
  }
})();
