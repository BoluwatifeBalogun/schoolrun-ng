<?php $title = 'Trip record'; $subtitle = ucfirst($trip['Direction']) . ' run, ' . date('l j F Y', strtotime($trip['StartedAt'])); $map = true;
$labels = ['DEPARTED' => 'Run started', 'APPROACHING' => 'Approaching', 'ARRIVED' => 'Arrived at', 'OFF_ROUTE' => 'Left the approved route', 'BACK_ON_ROUTE' => 'Back on route',
    'OVERSPEED' => 'Speeding', 'DELAY' => 'Delay notice sent', 'SOS' => 'Driver SOS', 'SOS_CLEARED' => 'Emergency resolved', 'SIGNAL_LOST' => 'GPS signal lost', 'COMPLETED' => 'Run closed'];
$bad = ['OFF_ROUTE', 'SOS']; $warn = ['OVERSPEED', 'DELAY', 'SIGNAL_LOST'];
ob_start(); ?><a class="btn btn-ghost" href="<?= url('admin/reports') ?>">Back to reports</a><?php $barActions = ob_get_clean(); require __DIR__ . '/_top.php'; ?>
<section class="kpis">
  <div class="kpi"><span>Bus</span><strong><?= plate($state['plate'], 'plate-lg') ?></strong></div>
  <div class="kpi"><span>Route</span><strong><b class="kpi-text"><?= e($state['route']) ?></b></strong></div>
  <div class="kpi"><span>Started and ended</span><strong><b><?= $state['started'] ?></b><small> to <?= $state['ended'] ?? 'still running' ?></small></strong></div>
  <div class="kpi"><span>Result</span><strong><b class="kpi-text"><?= $trip['DelayMin'] >= cfg('delay_minutes') ? $trip['DelayMin'] . ' min late' : 'On time' ?></b></strong></div>
</section>
<div class="two-col two-col-wide">
  <div class="panel">
    <div class="panel-head"><h2>GPS trail</h2><span class="muted" id="trail-note">Loading</span></div>
    <div class="mapwrap replay-map"><div id="map" class="map" aria-label="Map of the recorded trip"></div></div>
    <div class="replay">
      <button class="btn btn-ink btn-sm" type="button" id="play">Play</button>
      <input type="range" id="scrub" min="0" max="100" value="100" aria-label="Position in the trip">
      <span class="muted" id="scrub-time"></span>
    </div>
  </div>
  <div>
    <div class="panel">
      <h2>What happened</h2>
      <?php if (!$events): ?><p class="muted">No events were recorded for this run.</p><?php else: ?>
      <ol class="timeline">
        <?php foreach ($events as $ev): ?>
          <li class="<?= in_array($ev['Type'], $bad) ? 'is-bad' : (in_array($ev['Type'], $warn) ? 'is-warn' : '') ?>">
            <time><?= date('H:i:s', strtotime($ev['CreatedAt'])) ?></time>
            <p><strong><?= e($labels[$ev['Type']] ?? $ev['Type']) ?></strong> <?= in_array($ev['Type'], ['APPROACHING', 'ARRIVED', 'OFF_ROUTE', 'OVERSPEED', 'DELAY'], true) ? e($ev['Detail']) : '' ?></p>
          </li>
        <?php endforeach; ?>
      </ol>
      <?php endif; ?>
    </div>
    <div class="panel">
      <h2>Pupils</h2>
      <?php if (!$board): ?><p class="muted">The driver did not mark any pupils on this run.</p><?php else: ?>
      <ul class="plainlist"><?php foreach ($board as $b): ?><li><span><?= e($b['Name']) ?></span><span class="tag tag-<?= $b['Status'] === 'absent' ? 'warn' : 'good' ?>"><?= ucfirst(e($b['Status'])) ?> <?= date('H:i', strtotime($b['BoardedAt'])) ?></span></li><?php endforeach; ?></ul>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php ob_start(); ?>
<script>
(function () {
  var map = SR.makeMap(document.getElementById('map'), { zoom: 13 });
  SR.get('api/trip/trail?id=<?= (int) $trip['TripID'] ?>').then(function (d) {
    var t = d.state, trail = d.trail.map(function (p) { return [+p.lat, +p.lng]; });
    L.polyline(t.path, { color: '#1B2230', weight: 8, opacity: 0.25 }).addTo(map);
    t.stops.forEach(function (s) { L.marker([s.lat, s.lng], { icon: L.divIcon({ className: '', iconSize: [22, 22], iconAnchor: [11, 11], html: '<span class="stopmk is-done' + (s.school ? ' is-school' : '') + '"></span>' }) }).addTo(map).bindTooltip(SR.esc(s.name) + (s.at ? ', ' + s.at : '')); });
    map.fitBounds(L.polyline(t.path).getBounds(), { padding: [30, 30] });
    document.getElementById('trail-note').textContent = trail.length ? trail.length + ' GPS readings stored' : 'No GPS readings stored for this run';
    if (!trail.length) return;
    var line = L.polyline(trail, { color: '#0B6B4A', weight: 4 }).addTo(map);
    var bus = L.marker(trail[trail.length - 1], { icon: SR.busIcon({ status: 'active', heading: 0 }) }).addTo(map);
    var scrub = document.getElementById('scrub'), play = document.getElementById('play'), timer = null;
    scrub.max = trail.length - 1; scrub.value = trail.length - 1;
    function show(i) {
      i = +i; bus.setLatLng(trail[i]); line.setLatLngs(trail.slice(0, i + 1));
      document.getElementById('scrub-time').textContent = d.trail[i].at.slice(11) + ', ' + Math.round(d.trail[i].speed) + ' km/h';
    }
    show(scrub.value);
    scrub.addEventListener('input', function () { show(scrub.value); });
    play.addEventListener('click', function () {
      if (timer) { clearInterval(timer); timer = null; play.textContent = 'Play'; return; }
      if (+scrub.value >= trail.length - 1) scrub.value = 0;
      play.textContent = 'Pause';
      timer = setInterval(function () {
        scrub.value = +scrub.value + 1; show(scrub.value);
        if (+scrub.value >= trail.length - 1) { clearInterval(timer); timer = null; play.textContent = 'Play'; }
      }, 220);
    });
  }).catch(function (e) { document.getElementById('trail-note').textContent = e.message; });
})();
</script>
<?php $scripts = ob_get_clean(); require __DIR__ . '/_bottom.php'; ?>
