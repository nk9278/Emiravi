/* Lead forms → POST /api/leads (JSON). Progressive enhancement: works with the markup rendered by lead_form(). */
(function () {
  var forms = document.querySelectorAll('form[data-lead-form]');
  forms.forEach(function (f) {
    var titles = {}; try { titles = JSON.parse(f.getAttribute('data-titles') || '{}'); } catch (e) {}
    var type = f.getAttribute('data-form'), sel = f.querySelector('[data-ftype]'), h = f.querySelector('[data-ftitle]');
    var q = new URLSearchParams(location.search).get('form');
    if (sel && q && titles[q]) { sel.value = q; type = q; if (h) h.textContent = titles[q]; }
    if (sel) sel.addEventListener('change', function () { type = sel.value; if (h) h.textContent = titles[type] || h.textContent; });
    f.addEventListener('submit', function (ev) {
      ev.preventDefault();
      var err = f.querySelector('[data-ferr]'), btn = f.querySelector('button[type=submit]'); err.textContent = '';
      if (!f.checkValidity()) { f.reportValidity(); return; }
      var body = {}; new FormData(f).forEach(function (v, k) { body[k] = v; });
      body.form = type; body.source_page = location.pathname + location.search;
      btn.disabled = true; var old = btn.textContent; btn.textContent = 'Sending…';
      fetch('/api/leads', { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' }, body: JSON.stringify(body) })
        .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { return { ok: r.ok, j: j }; }); })
        .then(function (x) {
          if (!x.ok) throw new Error(x.j.error || 'Something went wrong. Please try again or email us.');
          var done = f.nextElementSibling; f.hidden = true; if (done && done.hasAttribute('data-fdone')) done.hidden = false;
        })
        .catch(function (e) { err.textContent = e.message; btn.disabled = false; btn.textContent = old; });
    });
  });
})();
