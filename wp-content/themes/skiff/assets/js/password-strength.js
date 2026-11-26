/**
 * Password strength meter + rule checklist (inc/password-strength.php has the same rules and
 * enforces them on the server).
 *
 * Attaches to #reg_password (Register page), #password_1 (reset password, My profile) and
 * #account_password (create an account at checkout). Register / reset / My profile forms are
 * stopped from submitting a failing password; checkout relies on the server error.
 * Needs: window.skiffPassword.
 */
(function () {
  "use strict";

  var cfg = window.skiffPassword;
  if (!cfg) return;

  var IDS = ["reg_password", "password_1", "account_password"];
  var ruleKeys = Object.keys(cfg.rules);

  function check(pw, email) {
    var ok = {
      length: pw.length >= cfg.min,
      case: /\p{Lu}/u.test(pw) && /\p{Ll}/u.test(pw),
      number: /[^\p{L}]/u.test(pw),
    };
    var passed = ruleKeys.every(function (k) {
      return ok[k];
    });
    var lower = pw.toLowerCase();
    var problem = "";
    if (passed && cfg.common.indexOf(lower) !== -1) problem = cfg.i18n.common;
    if (passed && !problem) {
      var names = cfg.names.slice();
      if (email && email.indexOf("@") > 0) names.push(email.split("@")[0]);
      names.forEach(function (n) {
        n = (n || "").toLowerCase().trim();
        if (!problem && n.length >= 4 && lower.indexOf(n) !== -1) problem = cfg.i18n.name;
      });
    }

    // Level 0–4: rules met, +1 for 12+ characters once every rule passes.
    var met = ruleKeys.filter(function (k) {
      return ok[k];
    }).length;
    var level = pw === "" ? 0 : Math.max(1, met);
    if (passed && pw.length >= 12) level = 4;
    if (problem) level = 1;

    return { ok: ok, valid: passed && !problem, level: level, problem: problem };
  }

  function build(input) {
    var row = input.closest(".form-row") || input.parentNode;
    var box = document.createElement("div");
    box.className = "sk-pw";
    box.innerHTML =
      '<div class="sk-pw__meter" role="meter" aria-valuemin="0" aria-valuemax="4" aria-valuenow="0" aria-label="' +
      cfg.i18n.label +
      '">' +
      "<span></span><span></span><span></span><span></span>" +
      '</div><span class="sk-pw__level" aria-live="polite"></span>' +
      '<ul class="sk-pw__rules">' +
      ruleKeys
        .map(function (k) {
          return '<li data-rule="' + k + '"><span class="sk-ms" aria-hidden="true">radio_button_unchecked</span>' + cfg.rules[k] + "</li>";
        })
        .join("") +
      '</ul><p class="sk-pw__msg" role="alert" hidden></p>';
    row.appendChild(box);
    return box;
  }

  function attach(input) {
    var form = input.form;
    var box = build(input);
    var meter = box.querySelector(".sk-pw__meter");
    var levelEl = box.querySelector(".sk-pw__level");
    var msg = box.querySelector(".sk-pw__msg");
    var emailInput = form ? form.querySelector('input[type="email"]') : null;
    var optional = input.id === "password_1" && !!document.getElementById("password_current"); // My profile: blank = unchanged.

    function update() {
      var r = check(input.value, emailInput ? emailInput.value : "");
      box.setAttribute("data-level", input.value ? r.level : "");
      meter.setAttribute("aria-valuenow", String(input.value ? r.level : 0));
      levelEl.textContent = input.value ? cfg.i18n.levels[r.level] : "";
      ruleKeys.forEach(function (k) {
        var li = box.querySelector('[data-rule="' + k + '"]');
        li.classList.toggle("is-ok", r.ok[k]);
        li.querySelector(".sk-ms").textContent = r.ok[k] ? "check_circle" : "radio_button_unchecked";
      });
      if (r.valid || !input.value) hideMsg();
      else if (r.problem && !msg.hidden) showMsg(r.problem);
      return r;
    }
    function showMsg(text) {
      msg.textContent = text;
      msg.hidden = false;
      box.classList.add("is-error");
    }
    function hideMsg() {
      msg.hidden = true;
      box.classList.remove("is-error");
    }

    input.addEventListener("input", update);
    if (emailInput) emailInput.addEventListener("input", update);
    update();

    // Checkout submits over AJAX; the server error covers it there.
    if (!form || input.id === "account_password") return;
    form.addEventListener("submit", function (e) {
      if (optional && input.value === "") return;
      var r = update();
      if (r.valid) return;
      e.preventDefault();
      showMsg(r.problem || cfg.i18n.weak);
      input.focus();
    });
  }

  IDS.forEach(function (id) {
    var el = document.getElementById(id);
    if (el && el.type === "password") attach(el);
  });
})();
