(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); }, $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  function api(url, opt) {
    opt = opt || {}; opt.headers = Object.assign({ 'X-CSRF': window.EMI_CSRF, Accept: 'application/json' }, opt.headers || {}); opt.credentials = 'same-origin';
    return fetch(url, opt).then(function (r) { return r.json().catch(function () { return { error: 'Unexpected response' }; }).then(function (j) { if (!r.ok && !j.error) j.error = 'Request failed'; return j; }); });
  }
  function post(url, data) { var f = new URLSearchParams(data); return api(url, { method: 'POST', body: f, headers: { 'Content-Type': 'application/x-www-form-urlencoded' } }); }

  /* inline lead status */
  $$('select[data-lead]').forEach(function (s) {
    s.addEventListener('change', function () {
      var old = s.className; s.disabled = true;
      post('/admin/api/lead-status', { id: s.dataset.lead, status: s.value }).then(function (j) {
        s.disabled = false; if (j.error) { alert(j.error); location.reload(); return; }
        s.className = 'qs ' + j.status; var tr = s.closest('tr'); if (tr) tr.classList.toggle('unread', j.status === 'new');
      });
    });
  });
  /* gallery toggle */
  $$('input[data-gal]').forEach(function (c) { c.addEventListener('change', function () { post('/admin/api/media-gallery', { id: c.dataset.gal, on: c.checked ? 1 : 0 }).then(function (j) { if (j.error) { alert(j.error); c.checked = !c.checked; } }); }); });
  /* filter list (council members) */
  $$('[data-filter]').forEach(function (i) { i.addEventListener('input', function () { var q = i.value.toLowerCase(); $$(i.dataset.filter + ' .mi2').forEach(function (l) { l.style.display = l.textContent.toLowerCase().indexOf(q) < 0 ? 'none' : ''; }); }); });

  /* media picker modal */
  var modal = $('#mp-modal'), grid = $('#mp-grid'), cur = null, page = 1, loading = false, kind = 'image', qTimer;
  function tile(it) {
    var b = document.createElement('button'); b.type = 'button'; b.className = 'mt'; b.title = it.title;
    b.innerHTML = (it.thumb ? '<img loading="lazy" alt="" src="' + it.thumb + '">' : '<span class="doc">' + (it.kind === 'video' ? '▶ ' : '📄 ') + '</span>') + '<span></span>'; b.lastChild.textContent = it.title;
    b.addEventListener('click', function () { choose(it); }); return b;
  }
  function load(reset) {
    if (loading) return; loading = true; if (reset) { page = 1; grid.innerHTML = ''; }
    var q = encodeURIComponent($('#mp-q').value.trim());
    api('/admin/api/media?kind=' + kind + '&q=' + q + '&page=' + page).then(function (j) {
      loading = false; if (j.error) { grid.textContent = j.error; return; }
      j.items.forEach(function (it) { grid.appendChild(tile(it)); });
      if (!j.items.length && page === 1) grid.innerHTML = '<p class="mut">Nothing found — upload a file with the Upload button.</p>';
      $('#mp-more').hidden = !j.more; page++;
    });
  }
  function choose(it) {
    if (!cur) return; var box = cur, inp = $('input[type=hidden]', box);
    inp.value = it.id; $('.mpname', box).textContent = it.title || 'Selected';
    $('.mpprev', box).innerHTML = it.thumb ? '<img alt="" src="' + it.thumb + '">' : '<span class="doc">📄</span>'; $('[data-clear]', box).hidden = false;
    modal.hidden = true; cur = null;
    var f = box.closest('form#addslide'); if (f) f.submit();
  }
  if (modal) {
    $$('.mp').forEach(function (box) {
      $('[data-pick]', box).addEventListener('click', function () { cur = box; kind = box.dataset.kind || 'image'; $('#mp-q').value = ''; modal.hidden = false; load(true); });
      $('[data-clear]', box).addEventListener('click', function () { $('input[type=hidden]', box).value = ''; $('.mpname', box).textContent = 'Nothing selected'; $('.mpprev', box).innerHTML = ''; $('[data-clear]', box).hidden = true; });
    });
    $('#mp-x').addEventListener('click', function () { modal.hidden = true; });
    modal.addEventListener('click', function (e) { if (e.target === modal) modal.hidden = true; });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') modal.hidden = true; });
    $('#mp-more').addEventListener('click', function () { load(false); });
    $('#mp-q').addEventListener('input', function () { clearTimeout(qTimer); qTimer = setTimeout(function () { load(true); }, 250); });
    $('#mp-up').addEventListener('change', function (e) {
      var f = e.target.files[0]; if (!f) return; var fd = new FormData(); fd.append('file', f);
      api('/admin/api/upload', { method: 'POST', body: fd }).then(function (j) { e.target.value = ''; if (j.error) { alert(j.error); return; } choose(j.item); });
    });
  }

  /* media library upload drop-zone */
  var drop = $('#drop'), files = $('#upfiles');
  if (drop && files) {
    function show() { $('#uplist').textContent = files.files.length ? Array.prototype.map.call(files.files, function (f) { return f.name + ' (' + Math.round(f.size / 1024) + ' KB)'; }).join(' · ') : ''; }
    files.addEventListener('change', show);
    ['dragenter', 'dragover'].forEach(function (ev) { drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.add('over'); }); });
    ['dragleave', 'drop'].forEach(function (ev) { drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.remove('over'); }); });
    drop.addEventListener('drop', function (e) { if (e.dataTransfer.files.length) { files.files = e.dataTransfer.files; show(); } });
    $('#upform').addEventListener('submit', function (e) { if (!files.files.length) { e.preventDefault(); alert('Choose at least one file first.'); return; } var b = $('#upbtn'); b.disabled = true; b.textContent = 'Uploading…'; });
  }

  /* rich-text editor for articles (progressive: plain textarea if the CDN is blocked) */
  var ta = $('#content_html');
  if (ta && window.Quill) {
    var q = new Quill('#ql', { theme: 'snow', placeholder: 'Write the article…', modules: { toolbar: [[{ header: [2, 3, 4, false] }], ['bold', 'italic', 'underline'], [{ list: 'ordered' }, { list: 'bullet' }], ['blockquote', 'link'], ['clean']] } });
    q.clipboard.dangerouslyPasteHTML(ta.value); document.body.classList.add('ql-on');
    $('#postform').addEventListener('submit', function () { ta.value = q.getSemanticHTML ? q.getSemanticHTML().replace(/&nbsp;/g, ' ') : q.root.innerHTML; });
  }
})();
