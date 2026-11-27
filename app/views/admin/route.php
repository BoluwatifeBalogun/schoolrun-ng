<?php $title = $route['Name']; $subtitle = 'Stops in pick-up order, ending at ' . $school['Name']; $map = true;
$path = json_decode($route['Path'] ?: '[]', true) ?: Tracker::straightPath($stops, $school);
ob_start(); ?>
<div class="btn-group">
  <button class="btn btn-ghost" type="button" id="snap">Follow the roads</button>
  <a class="btn btn-ghost" href="<?= url('admin/routes/' . $route['RouteID'] . '/edit') ?>">Edit name and times</a>
</div>
<?php $barActions = ob_get_clean(); require __DIR__ . '/_top.php'; ?>
<div class="two-col two-col-wide">
  <div class="panel">
    <div class="panel-head"><h2>Route map</h2><span class="muted" id="map-hint">Click the map to place a new stop or move the one you are editing</span></div>
    <div class="mapwrap route-map"><div id="map" class="map" aria-label="Route map"></div></div>
  </div>
  <div>
    <form method="post" action="<?= url('admin/routes/' . $route['RouteID'] . '/stops') ?>" class="panel form" id="stop-form">
      <?= csrf_field() ?><input type="hidden" name="StopID" id="f-id" value="0">
      <h2 id="form-title">Add a stop</h2>
      <label class="field"><span>Stop name</span><input type="text" name="Name" id="f-name" required placeholder="For example Ojuelegba Under Bridge"></label>
      <div class="field-row">
        <label class="field"><span>Order on the route</span><input type="number" name="Seq" id="f-seq" min="1" value="<?= count($stops) + 1 ?>" required></label>
        <label class="field"><span>Geofence radius, metres</span><input type="number" name="RadiusM" id="f-rad" min="50" max="500" step="10" value="150" required></label>
      </div>
      <div class="field-row">
        <label class="field"><span>Latitude</span><input type="number" step="any" name="Lat" id="f-lat" required></label>
        <label class="field"><span>Longitude</span><input type="number" step="any" name="Lng" id="f-lng" required></label>
      </div>
      <div class="form-actions"><button type="button" class="btn btn-ghost" id="f-reset" hidden>Cancel edit</button><button class="btn btn-ink">Save stop</button></div>
    </form>
    <div class="panel">
      <h2>Stops</h2>
      <?php if (!$stops): ?><p class="muted">No stops yet. Click the map where the first pick-up point is, name it, and save.</p><?php else: ?>
      <ol class="stoplist stoplist-edit">
        <?php foreach ($stops as $s): ?>
          <li><span class="stoplist-name"><?= e($s['Name']) ?><em><?= (int) $s['Pupils'] ?> <?= $s['Pupils'] == 1 ? 'pupil' : 'pupils' ?>, <?= (int) $s['RadiusM'] ?> m geofence</em></span>
            <span class="row-actions">
              <button type="button" class="btn btn-sm btn-ghost" data-edit='<?= e(json_encode(['id' => (int) $s['StopID'], 'name' => $s['Name'], 'seq' => (int) $s['Seq'], 'rad' => (int) $s['RadiusM'], 'lat' => (float) $s['Lat'], 'lng' => (float) $s['Lng']])) ?>'>Edit</button>
              <form method="post" action="<?= url('admin/routes/' . $route['RouteID'] . '/delete-stop') ?>" data-confirm="Remove this stop?" data-confirm-text="Pupils assigned to it will have no stop until you give them a new one." data-confirm-ok="Remove stop">
                <?= csrf_field() ?><input type="hidden" name="StopID" value="<?= (int) $s['StopID'] ?>"><button class="btn btn-sm btn-ghost btn-del">Remove</button></form>
            </span></li>
        <?php endforeach; ?>
        <li class="is-school"><span class="stoplist-name"><?= e($school['Name']) ?><em>End of the morning run</em></span></li>
      </ol>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php ob_start(); ?>
<script>
(function () {
  var stops = <?= json_encode(array_map(fn($s) => ['id' => (int) $s['StopID'], 'name' => $s['Name'], 'lat' => (float) $s['Lat'], 'lng' => (float) $s['Lng'], 'rad' => (int) $s['RadiusM']], $stops)) ?>;
  var school = [<?= (float) $school['Lat'] ?>, <?= (float) $school['Lng'] ?>], path = <?= json_encode($path) ?>;
  var $ = function (id) { return document.getElementById(id); };
  var map = SR.makeMap($('map'), { center: school, zoom: 13 });
  var line = L.polyline(path, { color: '#1B2230', weight: 7, opacity: 0.9 }).addTo(map);
  L.polyline(path, { color: '#FFC21A', weight: 3, dashArray: '2 10', lineCap: 'round' }).addTo(map);
  var mk = function (cls) { return L.divIcon({ className: '', iconSize: [22, 22], iconAnchor: [11, 11], html: '<span class="stopmk ' + cls + '"></span>' }); };
  L.marker(school, { icon: mk('is-school is-done') }).addTo(map).bindTooltip(<?= json_encode($school['Name']) ?>);
  stops.forEach(function (s, i) {
    L.circle([s.lat, s.lng], { radius: s.rad, color: '#0B6B4A', weight: 1, fillOpacity: 0.12 }).addTo(map);
    L.marker([s.lat, s.lng], { icon: mk('is-next') }).addTo(map).bindTooltip((i + 1) + '. ' + SR.esc(s.name));
  });
  map.fitBounds(line.getBounds(), { padding: [36, 36] });

  var pin = null;
  function setPin(lat, lng) {
    $('f-lat').value = (+lat).toFixed(5); $('f-lng').value = (+lng).toFixed(5);
    if (!pin) pin = L.marker([lat, lng], { icon: mk('is-mine is-next'), zIndexOffset: 900 }).addTo(map); else pin.setLatLng([lat, lng]);
  }
  map.on('click', function (e) { setPin(e.latlng.lat, e.latlng.lng); $('f-name').focus(); });
  document.querySelectorAll('[data-edit]').forEach(function (b) {
    b.addEventListener('click', function () {
      var s = JSON.parse(b.dataset.edit);
      $('f-id').value = s.id; $('f-name').value = s.name; $('f-seq').value = s.seq; $('f-rad').value = s.rad; setPin(s.lat, s.lng);
      $('form-title').textContent = 'Edit stop'; $('f-reset').hidden = false; map.panTo([s.lat, s.lng]);
      $('stop-form').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    });
  });
  $('f-reset').addEventListener('click', function () { location.reload(); });

  /* Ask the public OpenStreetMap routing service for the road geometry through the stops, then save it */
  $('snap').addEventListener('click', function () {
    if (stops.length < 1) { SR.toast('Add at least one stop first.', 'critical'); return; }
    var pts = stops.map(function (s) { return s.lng + ',' + s.lat; }).concat([school[1] + ',' + school[0]]).join(';');
    var btn = this; btn.disabled = true; btn.textContent = 'Finding the roads';
    fetch('https://router.project-osrm.org/route/v1/driving/' + pts + '?overview=full&geometries=geojson')
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (!j.routes || !j.routes.length) throw new Error('No road route was found between these stops.');
        var p = j.routes[0].geometry.coordinates.map(function (c) { return [c[1], c[0]]; });
        return SR.post('api/route/path', { routeId: <?= (int) $route['RouteID'] ?>, path: p });
      })
      .then(function () { location.reload(); })
      .catch(function (e) {
        btn.disabled = false; btn.textContent = 'Follow the roads';
        SR.toast(e.message && e.message.indexOf('route') > -1 ? e.message : 'The routing service could not be reached. Check the internet connection and try again.', 'critical');
      });
  });
})();
</script>
<?php $scripts = ob_get_clean(); require __DIR__ . '/_bottom.php'; ?>
