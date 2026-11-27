/* SchoolRun NG: shared behaviour for every page */
(function () {
  var SR = window.SR = window.SR || {};
  SR.url = function (p) { return SR.base + '/' + String(p).replace(/^\//, ''); };

  SR.get = function (path) {
    return fetch(SR.url(path), { credentials: 'same-origin', headers: { 'Accept': 'application/json' } }).then(handle);
  };
  SR.post = function (path, data) {
    return fetch(SR.url(path), {
      method: 'POST', credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-CSRF': SR.csrf, 'Accept': 'application/json' },
      body: JSON.stringify(data || {})
    }).then(handle);
  };
  function handle(r) {
    return r.json().catch(function () { return { error: 'The server sent an unexpected reply.' }; }).then(function (j) {
      if (r.status === 401) { location.href = SR.url('login'); }
      if (!r.ok || j.error) { var e = new Error(j.error || 'Request failed.'); e.status = r.status; throw e; }
      return j;
    });
  }

  SR.esc = function (s) { var d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML; };
  SR.plate = function (no) { return '<span class="plate"><i aria-hidden="true"></i>' + SR.esc(no) + '</span>'; };
  SR.eta = function (sec) {
    if (sec == null) return '';
    if (sec < 50) return 'under 1 min';
    var m = Math.round(sec / 60);
    return m < 60 ? m + ' min' : Math.floor(m / 60) + ' hr ' + (m % 60) + ' min';
  };

  /* toast messages (slide in, leave on their own) */
  SR.toast = function (msg, kind) {
    var box = document.getElementById('toasts'); if (!box) return;
    var t = document.createElement('div');
    t.className = 'toast is-' + (kind || 'info'); t.setAttribute('role', kind === 'critical' ? 'alert' : 'status');
    t.textContent = msg; box.appendChild(t);
    setTimeout(function () { t.classList.add('is-leaving'); setTimeout(function () { t.remove(); }, 320); }, kind === 'critical' ? 9000 : 5200);
  };

  /* confirm dialog for destructive actions: <form data-confirm="..." data-confirm-ok="Delete"> */
  var dlg = document.getElementById('confirm');
  SR.confirm = function (title, text, okLabel) {
    return new Promise(function (resolve) {
      if (!dlg || !dlg.showModal) return resolve(window.confirm(title));
      document.getElementById('confirm-title').textContent = title;
      document.getElementById('confirm-text').textContent = text || '';
      document.getElementById('confirm-ok').textContent = okLabel || 'Delete';
      dlg.returnValue = 'cancel';
      dlg.showModal();
      dlg.addEventListener('close', function once() { dlg.removeEventListener('close', once); resolve(dlg.returnValue === 'ok'); });
    });
  };
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (!f.dataset || !f.dataset.confirm || f.dataset.confirmed) return;
    e.preventDefault();
    SR.confirm(f.dataset.confirm, f.dataset.confirmText, f.dataset.confirmOk).then(function (ok) {
      if (ok) { f.dataset.confirmed = '1'; f.submit(); }
    });
  });

  /* spotlight cards: a soft light follows the pointer */
  document.querySelectorAll('.spot').forEach(function (el) {
    el.addEventListener('pointermove', function (e) {
      var r = el.getBoundingClientRect();
      el.style.setProperty('--mx', (e.clientX - r.left) + 'px');
      el.style.setProperty('--my', (e.clientY - r.top) + 'px');
    });
  });

  /* landing nav gets a solid background once the page scrolls */
  var nav = document.getElementById('topnav');
  if (nav) {
    var onScroll = function () { nav.classList.toggle('is-stuck', window.scrollY > 12); };
    onScroll(); window.addEventListener('scroll', onScroll, { passive: true });
  }

  /* sidebar "limelight": the highlight slides to the item under the pointer, then back to the current page */
  var side = document.querySelector('[data-limelight]');
  if (side) {
    var light = side.querySelector('.limelight'), current = side.querySelector('[aria-current="page"]');
    var move = function (a, instant) {
      if (!a || !light) return;
      if (instant) light.style.transition = 'none';
      light.style.setProperty('--y', a.offsetTop + 'px'); light.style.setProperty('--x', a.offsetLeft + 'px');
      light.style.setProperty('--w', a.offsetWidth + 'px'); light.style.setProperty('--h', a.offsetHeight + 'px');
      light.style.opacity = 1;
      if (instant) { light.offsetWidth; light.style.transition = ''; }
    };
    move(current, true);
    side.querySelectorAll('a').forEach(function (a) {
      a.addEventListener('pointerenter', function () { move(a); });
      a.addEventListener('focus', function () { move(a); });
    });
    side.addEventListener('pointerleave', function () { move(current); });
    window.addEventListener('resize', function () { move(current, true); });
  }

  /* quick filter for tables */
  var q = document.querySelector('[data-filter]');
  if (q) {
    var rows = document.querySelectorAll(q.dataset.filter + ' tbody tr'), none = document.getElementById('filter-none');
    q.addEventListener('input', function () {
      var v = q.value.trim().toLowerCase(), n = 0;
      rows.forEach(function (r) { var hit = r.textContent.toLowerCase().indexOf(v) > -1; r.hidden = !hit; if (hit) n++; });
      if (none) none.hidden = n > 0;
    });
  }
})();
