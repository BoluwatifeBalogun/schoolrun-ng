<?php $title = 'My child\'s bus'; $bodyClass = 'page-app page-parent'; $map = true; require __DIR__ . '/partials/head.php';
$barNote = $school['Name']; require __DIR__ . '/partials/appbar.php'; ?>
<main id="main" class="parent">
  <section class="parent-main">
    <div class="status-card" id="status" aria-live="polite">
      <p class="status-label" id="st-label">Checking for a bus on the road</p>
      <p class="status-big" id="st-big">&nbsp;</p>
      <div class="status-meta" id="st-meta"></div>
    </div>

    <div class="mapwrap parent-map"><div id="map" class="map" aria-label="Live map of the school bus"></div>
      <button class="btn btn-sm btn-card map-btn" id="recenter" type="button">Show whole route</button>
    </div>
  </section>

  <aside class="parent-side">
    <section class="panel" id="children-panel">
      <h2>Hello, <?= e(first_name($u['name'])) ?></h2>
      <div id="children" class="children"></div>
    </section>

    <section class="panel" id="stops-panel" hidden>
      <h2>Stops on this run</h2>
      <ol class="stoplist" id="stops"></ol>
    </section>

    <section class="panel">
      <div class="panel-head"><h2>Messages</h2><span class="count" id="unread" hidden></span></div>
      <ul class="feed" id="feed"><li class="feed-empty">Messages about the bus will appear here: when it sets off, when it is near your stop, and when your child is in school.</li></ul>
    </section>
  </aside>
</main>
<?php ob_start(); ?>
<script>
(function () {
  var map = SR.makeMap(document.getElementById('map'), { center: [<?= (float) $school['Lat'] ?>, <?= (float) $school['Lng'] ?>], zoom: 13 });
  var layer = new SR.LiveLayer(map, { myStops: [] });
  var $ = function (id) { return document.getElementById(id); };
  var feedItems = [], lastTripId = null;

  function renderStatus(d) {
    var t = d.trips[0], kids = d.children || [], card = $('status');
    if (!t) {
      card.className = 'status-card is-idle';
      $('st-label').textContent = 'No bus on the road right now';
      var k = kids[0];
      $('st-big').textContent = k ? 'Next run ' + (new Date().getHours() < 12 ? k.morning : k.afternoon) : 'No bus assigned';
      $('st-meta').innerHTML = '<span>This page updates by itself when the driver starts the run.</span>';
      return;
    }
    var st = SR.statusOf(t), mine = t.stops.filter(function (s) { return layer.opts.myStops.indexOf(s.id) > -1; })[0];
    var target = (mine && mine.status !== 'done') ? mine : t.stops.filter(function (s) { return s.status !== 'done'; }).pop();
    card.className = 'status-card is-' + st[0];
    if (t.status !== 'active') {
      $('st-label').textContent = t.direction === 'morning' ? 'The bus has arrived at school' : 'The run has finished';
      $('st-big').textContent = t.ended || '';
    } else if (mine && mine.status === 'done' && t.direction === 'morning') {
      $('st-label').textContent = 'Picked up at ' + mine.name + ' at ' + mine.at + '. Arrives at school in';
      $('st-big').textContent = target ? SR.eta(target.eta) : '';
    } else if (mine && mine.status === 'done') {
      $('st-label').textContent = 'The bus reached ' + mine.name + ' at';
      $('st-big').textContent = mine.at;
    } else if (target) {
      $('st-label').textContent = 'Bus arrives at ' + target.name + ' in';
      $('st-big').textContent = SR.eta(target.eta);
    }
    $('st-meta').innerHTML = SR.plate(t.plate) + '<span class="tag tag-' + st[0] + '">' + SR.esc(st[1]) + '</span>' +
      (t.status === 'active' ? '<span>' + t.speed + ' km/h</span>' : '') +
      (t.source === 'sim' ? '<span class="tag tag-plain">Demo run, ' + t.speedup + 'x speed</span>' : '');
  }

  function renderChildren(d) {
    var kids = d.children || [];
    if (!kids.length) { $('children').innerHTML = '<p class="muted">No child is linked to this account yet. Ask the school to add your child.</p>'; return; }
    var word = { boarded: 'On the bus since ', dropped: 'Dropped off at ', absent: 'Marked absent at ' };
    $('children').innerHTML = kids.map(function (k) {
      return '<article class="child"><div class="child-top"><span class="avatar" aria-hidden="true">' + SR.esc(k.name.charAt(0)) + '</span><div><h3>' + SR.esc(k.name) + '</h3><p>' + SR.esc(k.class || '') + '</p></div>' +
        (k.boarding ? '<span class="tag tag-' + (k.boarding === 'absent' ? 'warn' : 'good') + '">' + word[k.boarding] + k.boardingAt + '</span>' : '') + '</div>' +
        '<dl class="child-facts"><div><dt>Stop</dt><dd>' + SR.esc(k.stop || 'Not set') + '</dd></div><div><dt>Bus</dt><dd>' + (k.plate ? SR.plate(k.plate) : 'Not set') + '</dd></div>' +
        '<div><dt>Driver</dt><dd>' + SR.esc(k.driver || 'Not set') + '</dd></div></dl>' +
        (k.driverPhone ? '<a class="btn btn-ghost btn-sm btn-block" href="tel:' + SR.esc(k.driverPhone.replace(/\s/g, '')) + '">Call the driver, ' + SR.esc(k.driverPhone) + '</a>' : '') + '</article>';
    }).join('');
  }

  function renderStops(d) {
    var t = d.trips[0]; $('stops-panel').hidden = !t;
    if (!t) return;
    $('stops').innerHTML = t.stops.map(function (s) {
      var mine = layer.opts.myStops.indexOf(s.id) > -1;
      return '<li class="is-' + s.status + (mine ? ' is-mine' : '') + '"><span class="stoplist-name">' + SR.esc(s.school ? 'School' : s.name) + (mine ? ' <em>your stop</em>' : '') + '</span>' +
        '<span class="stoplist-time">' + (s.at ? s.at : s.eta != null ? SR.eta(s.eta) : '') + '</span></li>';
    }).join('');
  }

  function renderFeed(fresh, first) {
    if (!fresh.length) return;
    feedItems = fresh.concat(feedItems).slice(0, 40);
    $('feed').innerHTML = feedItems.map(function (n) {
      return '<li class="feed-item is-' + SR.esc(n.severity) + '"><p>' + SR.esc(n.message) + '</p><time>' + SR.esc(n.time) + '</time></li>';
    }).join('');
    if (!first) fresh.slice().reverse().forEach(function (n) { SR.toast(n.message, n.severity); });
  }

  var poller = SR.live(function (d, fresh, first) {
    layer.opts.myStops = (d.children || []).map(function (k) { return k.stopId; });
    var t = d.trips[0];
    if (t && t.id !== lastTripId) { lastTripId = t.id; layer.fitted = false; }
    layer.update(d.trips);
    renderStatus(d); renderChildren(d); renderStops(d); renderFeed(fresh, first);
    var u = $('unread'); u.hidden = !d.unread; u.textContent = d.unread + ' new';
    if (d.unread && document.hasFocus()) SR.post('api/notifications/read').catch(function () {});
  }, function () { return layer.known(); });

  $('recenter').addEventListener('click', function () { layer.fit(); });
})();
</script>
<?php $scripts = ob_get_clean(); require __DIR__ . '/partials/foot.php'; ?>
