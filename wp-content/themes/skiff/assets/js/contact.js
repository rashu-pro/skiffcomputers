/**
 * Contact page: when Contact Form 7 reports the mail was sent, swap the form for the
 * "Message received" panel; "Send another message" brings the (already reset) form back.
 * Markup: template-pages/template-contact.php.
 */
(function () {
  'use strict';

  var card = document.querySelector('.sk-contact__card');
  if (!card) {
    return;
  }

  var form = card.querySelector('.sk-contact__form');
  var sent = card.querySelector('.sk-contact__sent');
  if (!form || !sent) {
    return;
  }

  function scrollToCard() {
    var top = card.getBoundingClientRect().top;
    var header = parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--hdr-vis')) || 0;
    if (top < header || top > window.innerHeight * 0.5) {
      window.scrollTo({ top: window.pageYOffset + top - header - 16, behavior: 'smooth' });
    }
  }

  card.addEventListener('wpcf7mailsent', function () {
    form.hidden = true;
    sent.hidden = false;
    card.classList.add('is-sent');
    scrollToCard();
    sent.focus({ preventScroll: true });
  });

  var again = sent.querySelector('.sk-contact__again');
  if (again) {
    again.addEventListener('click', function () {
      sent.hidden = true;
      form.hidden = false;
      card.classList.remove('is-sent');
      var output = form.querySelector('.wpcf7-response-output');
      if (output) {
        output.textContent = '';
      }
      var first = form.querySelector('input:not([type="hidden"]), textarea, select');
      if (first) {
        first.focus();
      }
    });
  }
})();
