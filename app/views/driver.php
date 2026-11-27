<?php $title = 'Driver console'; $bodyClass = 'page-app page-driver'; $map = true; require __DIR__ . '/partials/head.php';
$barNote = $bus['SchoolName'] ?? ''; require __DIR__ . '/partials/appbar.php'; ?>
<main id="main" class="driver">
<?php if (!$bus): ?>
  <section class="panel empty">
    <h1>No bus assigned yet</h1>
    <p class="muted">Ask the transport officer to assign you to a bus. This page will then show your route and pupils.</p>
  </section>
<?php else: ?>
  <section class="driver-head">
    <div><?= plate($bus['PlateNo'], 'plate-lg') ?></div>
    <div><h1><?= e($bus['RouteName'] ?? 'No route assigned') ?></h1><p class="muted"><?= e(first_name($u['name'])) ?>, morning run <?= e($bus['MorningStart'] ?? '') ?>, afternoon run <?= e($bus['AfternoonStart'] ?? '') ?></p></div>
  </section>

  <!-- before a run -->
  <section class="panel" id="idle" hidden>
    <h2>Start a run</h2>
    <fieldset class="seg" id="source">
      <legend>Where the location comes from</legend>
      <label><input type="radio" name="source" value="phone" checked><span><strong>This phone's GPS</strong><small>For a real run. Keep this page open.</small></span></label>
      <label><input type="radio" name="source" value="sim"><span><strong>Simulated GPS</strong><small>For a demonstration without driving.</small></span></label>
    </fieldset>
    <div class="driver-start">
      <button class="btn btn-yellow btn-xl" data-start="morning" type="button">Start morning run</button>
      <button class="btn btn-ink btn-xl" data-start="afternoon" type="button">Start afternoon run</button>
    </div>
  </section>

  <!-- during a run -->
  <div id="active" hidden>
    <section class="status-card is-good" id="status">
      <p class="status-label" id="st-label">Next stop</p>
      <p class="status-big" id="st-big"></p>
      <div class="status-meta" id="st-meta"></div>
      <div class="strip" id="strip" aria-hidden="true"><span class="strip-fill"></span><span class="strip-bus"></span></div>
    </section>

    <p class="gps-line" id="gps" role="status"></p>

    <div class="mapwrap driver-map"><div id="map" class="map" aria-label="Map of your route"></div></div>

    <section class="panel">
      <h2>Pupils on this run</h2>
      <div id="manifest" class="manifest"></div>
    </section>

    <section class="panel demo-tools" id="demo-tools" hidden>
      <h2>Demonstration tools</h2>
      <p class="muted">Stage a problem on this simulated run to show how the alerts work.</p>
      <div class="chips">
        <button type="button" class="chip" data-scn="jam">Traffic jam</button>
        <button type="button" class="chip" data-scn="deviate">Leave the route</button>
        <button type="button" class="chip" data-scn="breakdown">Breakdown</button>
        <button type="button" class="chip" data-scn="signal">Lose GPS signal</button>
        <button type="button" class="chip" data-scn="speeding">Speeding</button>
        <button type="button" class="chip chip-clear" data-scn="clear">Back to normal</button>
      </div>
    </section>

    <section class="driver-danger">
      <button class="sos" id="sos" type="button" aria-describedby="sos-help"><span class="sos-fill"></span><span class="sos-text">Hold for SOS</span></button>
      <p class="muted" id="sos-help">Hold for two seconds in an emergency. The school and every parent on this bus are alerted with your location.</p>
      <button class="btn btn-ghost btn-block" id="end" type="button">End this run</button>
    </section>
  </div>
<?php endif; ?>
</main>
<?php ob_start(); if ($bus): ?>
<script>
(function () {
  var $ = function (id) { return document.getElementById(id); };
  var map = null, layer = null, watch = null, lastSent = 0, trip = null;

  function ensureMap() {
    if (map) return;
    map = SR.makeMap($('map'), { zoom: 13 }); layer = new SR.LiveLayer(map, {});
  }

  /* send this phone's position to the server every 4 seconds while a real run is on */
  function startGps() {
    if (watch !== null) return;
    if (!navigator.geolocation) { $('gps').textContent = 'This phone cannot share its location. Use simulated GPS instead.'; $('gps').className = 'gps-line is-bad'; return; }
    $('gps').textContent = 'Waiting for the phone to find its position';
    watch = navigator.geolocation.watchPosition(function (p) {
      var now = Date.now(); if (now - lastSent < 4000) return; lastSent = now;
      SR.post('api/location', { lat: p.coords.latitude, lng: p.coords.longitude, speed: p.coords.speed, heading: p.coords.heading, accuracy: p.coords.accuracy })
        .then(function () { $('gps').textContent = 'Sending location, accurate to ' + Math.round(p.coords.accuracy) + ' m'; $('gps').className = 'gps-line is-good'; })
        .catch(function (e) { $('gps').textContent = 'Location not sent: ' + e.message; $('gps').className = 'gps-line is-bad'; });
    }, function (err) {
      $('gps').className = 'gps-line is-bad';
      $('gps').textContent = err.code === 1 ? 'Location permission is off. Allow location for this site in the browser settings, then reload.'
        : 'The phone cannot get a GPS position right now. Move to open sky and keep this page open.';
    }, { enableHighAccuracy: true, maximumAge: 2000, timeout: 20000 });
  }
  function stopGps() { if (watch !== null) { navigator.geolocation.clearWatch(watch); watch = null; } }

  function render(d) {
    trip = d.trips[0] || null;
    $('idle').hidden = !!trip; $('active').hidden = !trip;
    if (!trip) { stopGps(); return; }
    ensureMap(); layer.update(d.trips); map.invalidateSize();
    if (trip.source === 'phone') startGps(); else { $('gps').textContent = 'Simulated GPS, running at ' + trip.speedup + 'x speed'; $('gps').className = 'gps-line'; }
    $('demo-tools').hidden = trip.source !== 'sim';
    document.querySelectorAll('[data-scn]').forEach(function (b) { b.classList.toggle('is-on', b.dataset.scn === trip.scenario); });

    var st = SR.statusOf(trip), next = trip.stops.filter(function (s) { return s.status === 'next'; })[0];
    $('status').className = 'status-card is-' + st[0];
    $('st-label').textContent = next ? 'Next stop, ' + SR.eta(next.eta) : 'Run complete';
    $('st-big').textContent = next ? (next.school ? 'School' : next.name) : '';
    $('st-meta').innerHTML = '<span class="tag tag-' + st[0] + '">' + SR.esc(st[1]) + '</span><span>' + trip.speed + ' km/h</span><span>' + trip.onBoard + ' on board</span>';
    $('strip').style.setProperty('--p', (trip.progress * 100) + '%');
    $('sos').classList.toggle('is-raised', trip.sos);
    $('sos').querySelector('.sos-text').textContent = trip.sos ? 'SOS sent. The school is responding.' : 'Hold for SOS';

    var morning = trip.direction === 'morning', by = {};
    (d.manifest || []).forEach(function (p) { (by[p.stopId] = by[p.stopId] || []).push(p); });
    $('manifest').innerHTML = trip.stops.filter(function (s) { return !s.school; }).map(function (s) {
      var list = by[s.id] || [];
      return '<div class="manifest-stop is-' + s.status + '"><h3>' + SR.esc(s.name) + '<span>' + (s.at ? 'reached ' + s.at : SR.eta(s.eta)) + '</span></h3>' +
        (list.length ? list.map(function (p) {
          var done = p.status === 'boarded' || p.status === 'dropped';
          return '<div class="pupil' + (p.status ? ' is-' + p.status : '') + '"><div><strong>' + SR.esc(p.name) + '</strong><small>' + SR.esc(p.class || '') + '</small></div>' +
            '<div class="pupil-actions"><button type="button" class="btn btn-sm ' + (done ? 'btn-green' : 'btn-ghost') + '" data-board="' + p.id + '" data-status="' + (morning ? 'boarded' : 'dropped') + '">' +
            (done ? (morning ? 'Boarded' : 'Dropped') : (morning ? 'Board' : 'Drop off')) + '</button>' +
            '<button type="button" class="btn btn-sm ' + (p.status === 'absent' ? 'btn-warn' : 'btn-ghost') + '" data-board="' + p.id + '" data-status="absent">Absent</button></div></div>';
        }).join('') : '<p class="muted">No pupils at this stop.</p>') + '</div>';
    }).join('');
  }

  var poller = SR.live(function (d) { render(d); }, function () { return layer ? layer.known() : ''; });
  function act(path, data, okMsg) {
    return SR.post(path, data).then(function () { if (okMsg) SR.toast(okMsg, 'good'); poller.now(); }).catch(function (e) { SR.toast(e.message, 'critical'); });
  }

  document.querySelectorAll('[data-start]').forEach(function (b) {
    b.addEventListener('click', function () {
      var src = document.querySelector('input[name=source]:checked').value;
      act('api/trip/start', { direction: b.dataset.start, source: src }, 'Run started. Parents have been told.');
    });
  });
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-board]');
    if (b) act('api/board', { studentId: +b.dataset.board, status: b.dataset.status });
    var s = e.target.closest('[data-scn]');
    if (s) act('api/trip/scenario', { type: s.dataset.scn });
  });
  $('end').addEventListener('click', function () {
    SR.confirm('End this run now?', 'Parents and the school are told the run has ended.', 'End run').then(function (ok) {
      if (ok) { stopGps(); act('api/trip/end', {}, 'Run ended.'); }
    });
  });

  /* SOS needs a two second hold so it cannot be pressed by accident */
  var sos = $('sos'), hold = null;
  function begin(e) {
    if (trip && trip.sos) return;
    e.preventDefault(); sos.classList.add('is-holding');
    hold = setTimeout(function () { sos.classList.remove('is-holding'); act('api/trip/sos', {}, 'SOS sent to the school.'); }, 2000);
  }
  function cancel() { clearTimeout(hold); sos.classList.remove('is-holding'); }
  sos.addEventListener('pointerdown', begin); sos.addEventListener('pointerup', cancel); sos.addEventListener('pointerleave', cancel);
  sos.addEventListener('keydown', function (e) { if ((e.key === ' ' || e.key === 'Enter') && !e.repeat) begin(e); });
  sos.addEventListener('keyup', cancel);
})();
</script>
<?php endif; $scripts = ob_get_clean(); require __DIR__ . '/partials/foot.php'; ?>
