/**
 * Legal pages: the sticky mobile "On this page" card closes after a section is picked
 * or when tapping outside it. Markup: template-pages/template-legal.php.
 */
(function () {
  'use strict';

  var toc = document.querySelector('details.sk-legal__toc');
  if (!toc) {
    return;
  }

  toc.addEventListener('click', function (e) {
    if (e.target.closest('a[href^="#"]')) {
      toc.open = false;
    }
  });

  document.addEventListener('click', function (e) {
    if (toc.open && !toc.contains(e.target)) {
      toc.open = false;
    }
  });

  document.addEventListener('keydown', function (e) {
    if ('Escape' === e.key && toc.open) {
      toc.open = false;
      toc.querySelector('summary').focus();
    }
  });
})();
