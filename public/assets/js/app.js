/* FrameForge Studio — progressive enhancement, vanilla ES6. No build step. */
(function () {
  'use strict';

  // Sidebar toggle (mobile).
  document.querySelectorAll('[data-toggle]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var el = document.getElementById(btn.getAttribute('data-toggle'));
      if (el) { el.classList.toggle('open'); }
    });
  });

  // Confirmation for irreversible actions (delete / remove / cancel).
  document.querySelectorAll('form[data-confirm], a[data-confirm]').forEach(function (el) {
    el.addEventListener('submit', function (e) {
      if (!window.confirm(el.getAttribute('data-confirm'))) { e.preventDefault(); }
    });
    if (el.tagName === 'A') {
      el.addEventListener('click', function (e) {
        if (!window.confirm(el.getAttribute('data-confirm'))) { e.preventDefault(); }
      });
    }
  });

  // Fetch-submit forms: <form data-remote> posts JSON/FormData and shows flash area.
  var csrfMeta = document.querySelector('meta[name="csrf-token"]');
  document.querySelectorAll('form[data-remote]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var btn = form.querySelector('[type=submit]');
      if (btn) { btn.disabled = true; }
      var data = new FormData(form);
      fetch(form.action, {
        method: form.method || 'POST',
        headers: { 'X-CSRF-Token': csrfMeta ? csrfMeta.content : '', 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
        body: data
      }).then(function (r) { return r.json().catch(function () { return { ok: false }; }).then(function (j) { return { status: r.status, body: j }; }); })
        .then(function (res) {
          if (res.body && res.body.ok) {
            window.location.reload();
          } else {
            var msg = (res.body && res.body.error && res.body.error.message) || 'Request failed.';
            var box = document.createElement('div');
            box.className = 'alert alert-error';
            box.textContent = msg;
            form.prepend(box);
            if (btn) { btn.disabled = false; }
          }
        })
        .catch(function () {
          var box = document.createElement('div');
          box.className = 'alert alert-error';
          box.textContent = 'Network error. Please retry.';
          form.prepend(box);
          if (btn) { btn.disabled = false; }
        });
    });
  });

  // Auto-submit filter selects.
  document.querySelectorAll('select[data-autosubmit]').forEach(function (sel) {
    sel.addEventListener('change', function () { sel.form.submit(); });
  });

  // Cue table: add row button.
  var cueAdd = document.querySelector('[data-add-cue]');
  if (cueAdd) {
    cueAdd.addEventListener('click', function () {
      var tbody = document.querySelector(cueAdd.getAttribute('data-add-cue'));
      if (!tbody) { return; }
      var row = tbody.querySelector('tr');
      var clone = row ? row.cloneNode(true) : null;
      if (clone) {
        clone.querySelectorAll('input').forEach(function (i) { i.value = ''; });
        tbody.appendChild(clone);
      }
    });
  }
})();
