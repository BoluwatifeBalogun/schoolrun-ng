<?php $title = $school ? $school['Name'] : 'National control room'; $subtitle = $school ? $school['Address'] . ', ' . $school['City'] : 'Every school bus on the network, live';
$map = true; ob_start(); ?>
<div class="btn-group">
  <button class="btn btn-yellow" type="button" data-run="morning">Start demo runs</button>
  <button class="btn btn-ghost" type="button" id="end-all">End all runs</button>
</div>
<?php $barActions = ob_get_clean(); require __DIR__ . '/_top.php'; ?>

<section class="kpis">
  <div class="kpi"><span>Buses on the road</span><strong><b id="k-road">0</b><small> of <?= $stats['buses'] ?></small></strong></div>
  <div class="kpi"><span>Pupils on board now</span><strong><b id="k-board">0</b><small> of <?= $stats['pupils'] ?></small></strong></div>
  <div class="kpi"><span>On time, last 7 days</span><strong><b><?= $stats['onTime'] === null ? 'No runs' : $stats['onTime'] . '%' ?></b></strong></div>
  <div class="kpi kpi-alert" id="k-alert-box"><span>Buses needing attention</span><strong><b id="k-alert">0</b></strong></div>
</section>

<section class="control">
  <div class="mapwrap control-map"><div id="map" class="map" aria-label="Live fleet map"></div>
    <button class="btn btn-sm btn-card map-btn" id="fit-all" type="button">Show all buses</button>
  </div>
  <div class="control-side">
    <div class="panel fleet-panel">
      <div class="panel-head"><h2>Fleet</h2><span class="muted" id="fleet-note"></span></div>
      <div id="fleet" class="fleet"></div>
    </div>
    <div class="panel">
      <div class="panel-head"><h2>Latest alerts</h2><a href="<?= url('admin/alerts') ?>">See all</a></div>
      <ul class="feed" id="feed"><li class="feed-empty">No alerts yet. Start a run to see departures, arrivals and safety alerts here.</li></ul>
    </div>
  </div>
</section>

<?php ob_start(); ?>
<script>
(function () {
  var $ = function (id) { return document.getElementById(id); };
  var map = SR.makeMap($('map'), <?= $school ? '{ center: [' . (float) $school['Lat'] . ',' . (float) $school['Lng'] . '], zoom: 12 }' : '{ center: [9.1, 8.2], zoom: 6 }' ?>);
  var selected = null, feedItems = [], schoolsDrawn = {};
  var layer = new SR.LiveLayer(map, { fit: false, onSelect: function (t) { select(t.id); } });
  function select(id) { selected = id; layer.fit(id); poller.now(); }

  function render(d, fresh, first) {
    layer.update(d.trips);
    (d.idle || []).forEach(function (b) {                    // mark each school once
      if (schoolsDrawn[b.school]) return; schoolsDrawn[b.school] = 1;
      L.marker([b.lat, b.lng], { icon: L.divIcon({ className: '', iconSize: [22, 22], iconAnchor: [11, 11], html: '<span class="stopmk is-school is-done"></span>' }) })
        .addTo(map).bindTooltip(SR.esc(b.school) + ', ' + SR.esc(b.city), { direction: 'top', offset: [0, -8] });
    });
    var board = 0, alerts = 0;
    d.trips.forEach(function (t) { board += t.onBoard; if (t.sos || t.offRoute || t.signalLost || t.delay >= 10) alerts++; });
    $('k-road').textContent = d.trips.length; $('k-board').textContent = board; $('k-alert').textContent = alerts;
    $('k-alert-box').classList.toggle('is-on', alerts > 0);
    $('fleet-note').textContent = d.trips.length ? d.trips.length + ' running' : 'No runs in progress';

    var html = d.trips.map(function (t) {
      var st = SR.statusOf(t), next = t.stops.filter(function (s) { return s.status === 'next'; })[0], open = selected === t.id;
      return '<article class="fleet-card is-' + st[0] + (open ? ' is-open' : '') + '" data-trip="' + t.id + '">' +
        '<button type="button" class="fleet-top" data-select="' + t.id + '" aria-expanded="' + open + '">' + SR.plate(t.plate) +
        '<span class="fleet-route">' + SR.esc(t.route) + '<small>' + SR.esc(t.driver || 'No driver') + ', ' + t.direction + ' run</small></span>' +
        '<span class="tag tag-' + st[0] + '">' + SR.esc(st[1]) + '</span></button>' +
        '<div class="strip" style="--p:' + (t.progress * 100) + '%"><span class="strip-fill"></span>' +
        t.stops.map(function (s) { return '<i class="is-' + s.status + '" style="left:' + (s.frac * 100) + '%"></i>'; }).join('') + '<span class="strip-bus"></span></div>' +
        '<p class="fleet-next">' + (next ? 'Next: ' + SR.esc(next.school ? 'School' : next.name) + ', ' + SR.eta(next.eta) : '') + '<span>' + t.speed + ' km/h, ' + t.onBoard + ' on board</span></p>' +
        (open ? '<div class="fleet-actions">' +
          (t.sos ? '<button type="button" class="btn btn-sm btn-danger" data-act="sos" data-id="' + t.id + '">Mark emergency resolved</button>' : '') +
          (t.driverPhone ? '<a class="btn btn-sm btn-ghost" href="tel:' + SR.esc(t.driverPhone.replace(/\s/g, '')) + '">Call driver</a>' : '') +
          '<a class="btn btn-sm btn-ghost" href="' + SR.url('admin/trips/' + t.id) + '">Trip record</a>' +
          '<button type="button" class="btn btn-sm btn-ghost" data-act="end" data-id="' + t.id + '">End run</button>' +
          (t.source === 'sim' ? '<div class="chips"><span class="chips-label">Stage a problem</span>' +
            [['jam', 'Traffic jam'], ['deviate', 'Leave the route'], ['breakdown', 'Breakdown'], ['signal', 'Lose signal'], ['speeding', 'Speeding'], ['clear', 'Back to normal']].map(function (c) {
              return '<button type="button" class="chip' + (t.scenario === c[0] ? ' is-on' : '') + '" data-act="scn" data-type="' + c[0] + '" data-id="' + t.id + '">' + c[1] + '</button>';
            }).join('') + '</div>' : '') + '</div>' : '') + '</article>';
    }).join('');
    html += (d.idle || []).map(function (b) {
      return '<article class="fleet-card is-idle"><div class="fleet-top">' + SR.plate(b.plate) + '<span class="fleet-route">' + SR.esc(b.route || 'No route') + '<small>' + SR.esc(b.city) + '</small></span>' +
        (b.status === 'Active' ? '<button type="button" class="btn btn-sm btn-ghost" data-act="start" data-id="' + b.id + '">Start demo run</button>' : '<span class="tag tag-plain">' + SR.esc(b.status) + '</span>') + '</div></article>';
    }).join('');
    $('fleet').innerHTML = html || '<p class="muted">No buses yet. Add one under Buses.</p>';

    if (fresh.length) {
      feedItems = fresh.concat(feedItems).slice(0, 12);
      $('feed').innerHTML = feedItems.map(function (n) { return '<li class="feed-item is-' + SR.esc(n.severity) + '"><p>' + SR.esc(n.message) + '</p><time>' + SR.esc(n.time) + '</time></li>'; }).join('');
      if (!first) fresh.slice().reverse().forEach(function (n) { if (n.severity === 'critical' || n.severity === 'warn') SR.toast(n.message, n.severity); });
    }
    var nb = $('nav-unread'); if (nb) { nb.hidden = !d.unread; nb.textContent = d.unread; }
    if (first && d.trips.length) layer.fit();
  }
  var poller = SR.live(render, function () { return layer.known(); });

  function act(path, data, msg) { return SR.post(path, data).then(function (r) { if (msg) SR.toast(typeof msg === 'function' ? msg(r) : msg, 'good'); poller.now(); return r; }).catch(function (e) { SR.toast(e.message, 'critical'); }); }
  document.addEventListener('click', function (e) {
    var s = e.target.closest('[data-select]'); if (s) { var id = +s.dataset.select; if (selected === id) { selected = null; poller.now(); } else select(id); return; }
    var a = e.target.closest('[data-act]'); if (!a) return;
    var id = +a.dataset.id;
    if (a.dataset.act === 'scn') act('api/trip/scenario', { tripId: id, type: a.dataset.type });
    if (a.dataset.act === 'sos') act('api/trip/sos', { tripId: id }, 'Emergency marked as resolved. Parents have been told.');
    if (a.dataset.act === 'start') act('api/trip/start', { busId: id, direction: new Date().getHours() < 12 ? 'morning' : 'afternoon' }, 'Demo run started.').then(function () { setTimeout(function () { layer.fit(); }, 600); });
    if (a.dataset.act === 'end') SR.confirm('End this run now?', 'The bus is taken off the live map and parents are told.', 'End run').then(function (ok) { if (ok) { selected = null; act('api/trip/end', { tripId: id }, 'Run ended.'); } });
  });
  document.querySelector('[data-run]').addEventListener('click', function () {
    act('api/trip/start', { direction: new Date().getHours() < 12 ? 'morning' : 'afternoon' }, function (r) { return r.started ? r.started + (r.started === 1 ? ' demo run started.' : ' demo runs started.') : 'Every bus is already on a run.'; })
      .then(function () { setTimeout(function () { layer.fit(); }, 700); });
  });
  $('end-all').addEventListener('click', function () {
    SR.confirm('End every run in progress?', 'All buses are taken off the live map.', 'End all runs').then(function (ok) { if (ok) { selected = null; act('api/trip/end', {}, 'All runs ended.'); } });
  });
  $('fit-all').addEventListener('click', function () { selected = null; layer.fit(); });
})();
</script>
<?php $scripts = ob_get_clean(); require __DIR__ . '/_bottom.php'; ?>
