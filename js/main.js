/* Small enhancements only. Every page works without this file. */
(function () {
  'use strict';

  /* ---------- Bottom bar ---------- */
  var bar = document.getElementById('bar');
  if (bar) {
    var root = document.documentElement;
    var setBarHeight = function () {
      root.style.setProperty('--bar-h', bar.offsetHeight + 'px');
    };
    setBarHeight();
    window.addEventListener('resize', setBarHeight);

    // Hide the bar while the hero's or the contact section's Reserve button is
    // on screen, so two Reserve buttons never show at once.
    var targets = document.querySelectorAll('[data-hide-bar]');
    if ('IntersectionObserver' in window && targets.length) {
      var visible = new Set();
      var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (e) {
          if (e.isIntersecting) visible.add(e.target); else visible.delete(e.target);
        });
        var hide = visible.size > 0;
        bar.classList.toggle('is-hidden', hide);
        // Keep the hidden bar out of the tab order and away from screen readers.
        if (hide) bar.setAttribute('inert', ''); else bar.removeAttribute('inert');
        bar.setAttribute('aria-hidden', hide ? 'true' : 'false');
      }, { threshold: 0 });
      targets.forEach(function (t) { io.observe(t); });
    }
  }

  /* ---------- Registration form ---------- */
  var form = document.getElementById('reg');
  if (!form) return;
  // Native validation still runs when JS is off; with JS we show friendlier inline messages.
  form.noValidate = true;

  // Time-to-submit check (send.php rejects submissions faster than ~3 s).
  var started = document.getElementById('started');
  if (started) started.value = String(Math.floor(Date.now() / 1000));

  // Show the server's error message after a failed send (register.html?error=1).
  if (/[?&]error=1\b/.test(location.search)) {
    var box = document.getElementById('form-error');
    if (box) {
      box.classList.add('is-shown');
      box.focus();
    }
  }

  var messages = {
    first_name: { valueMissing: 'Please enter your first name.' },
    last_name: { valueMissing: 'Please enter your last name.' },
    email: {
      valueMissing: 'Please enter your email address.',
      typeMismatch: 'Please enter a valid email address, like name@example.com.'
    },
    phone: {
      valueMissing: 'Please enter a phone or WhatsApp number.',
      patternMismatch: 'Please use digits, spaces and + ( ) - only, including your country code.'
    },
    country: { valueMissing: 'Please choose your country of residence.' },
    policy: { valueMissing: 'Please confirm that you have read and agree to the policy.' },
    consent: { valueMissing: 'Please agree to be contacted so we can follow up on your registration.' }
  };

  function messageFor(field) {
    var v = field.validity;
    var m = messages[field.name] || {};
    if (v.valid) return '';
    if (v.valueMissing) return m.valueMissing || 'This field is required.';
    if (v.typeMismatch) return m.typeMismatch || 'Please check this field.';
    if (v.patternMismatch) return m.patternMismatch || 'Please check this field.';
    if (v.tooLong) return 'This is a little too long.';
    return 'Please check this field.';
  }

  function check(field) {
    var err = document.getElementById(field.name + '-err');
    if (!err) return true;
    // Trim so a field of only spaces counts as empty.
    if (field.type !== 'checkbox' && field.value && !field.value.trim()) field.value = '';
    var msg = messageFor(field);
    err.textContent = msg;
    if (msg) field.setAttribute('aria-invalid', 'true');
    else field.removeAttribute('aria-invalid');
    return !msg;
  }

  var fields = Array.prototype.filter.call(form.elements, function (el) {
    return el.name && document.getElementById(el.name + '-err');
  });

  fields.forEach(function (f) {
    var evt = (f.type === 'checkbox' || f.tagName === 'SELECT') ? 'change' : 'blur';
    f.addEventListener(evt, function () { check(f); });
    f.addEventListener('input', function () {
      if (f.getAttribute('aria-invalid') === 'true') check(f);
    });
  });

  var button = document.getElementById('submit');
  form.addEventListener('submit', function (e) {
    var firstBad = null;
    fields.forEach(function (f) {
      if (!check(f) && !firstBad) firstBad = f;
    });
    if (firstBad) {
      e.preventDefault();
      var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      firstBad.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'center' });
      firstBad.focus({ preventScroll: true });
      return;
    }
    if (button) {
      button.disabled = true;
      button.textContent = 'Sending…';
    }
  });

  // If the visitor comes back with the browser's Back button, re-enable the button.
  window.addEventListener('pageshow', function () {
    if (button) {
      button.disabled = false;
      button.textContent = 'Submit registration';
    }
  });
})();
