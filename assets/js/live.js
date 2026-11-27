/* SchoolRun NG: live map. Draws routes, stops and buses, and glides each bus between GPS fixes. */
(function () {
  var SR = window.SR;

  var maps = [];   // every map on the page, so they can all fall back if Google rejects the key

  function osmLayer(el) {
    var tiles = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    });
    // with no internet the street tiles cannot load: fall back to a plain base so routes and buses still show
    var failed = 0;
    tiles.on('tileerror', function () { if (++failed === 4) el.classList.add('map-offline'); });
    tiles.on('tileload', function () { el.classList.remove('map-offline'); failed = 0; });
    return tiles;
  }
  function googleReady() {
    return SR.gkey && !SR.googleFailed && window.google && google.maps && L.gridLayer.googleMutant;
  }

  SR.makeMap = function (el, opts) {
    opts = opts || {};
    var map = L.map(el, { zoomControl: false, attributionControl: true, scrollWheelZoom: opts.wheel !== false, maxZoom: 20 });
    L.control.zoom({ position: 'bottomright' }).addTo(map);
    var entry = { map: map, el: el, layers: [], control: null };
    if (googleReady()) {
      // Google Maps: street map by default, with satellite as a second choice
      var road = L.gridLayer.googleMutant({ type: 'roadmap', maxZoom: 20 }).addTo(map);
      var sat = L.gridLayer.googleMutant({ type: 'hybrid', maxZoom: 20 });
      entry.layers = [road, sat];
      entry.control = L.control.layers({ 'Map': road, 'Satellite': sat }, null, { position: 'topright', collapsed: false }).addTo(map);
    } else {
      if (SR.gkey && !SR.googleFailed) el.classList.add('map-offline');   // key set but Google's script did not load (no internet)
      entry.layers = [osmLayer(el).addTo(map)];
    }
    maps.push(entry);
    map.setView(opts.center || [9.08, 8.68], opts.zoom || 6);
    return map;
  };

  // Google refused the key (wrong key, API not enabled, billing off, or this address not allowed):
  // say so once and carry on with the OpenStreetMap background.
  SR.onGoogleFail = function () {
    maps.forEach(function (m) {
      m.layers.forEach(function (l) { m.map.removeLayer(l); });
      if (m.control) { m.map.removeControl(m.control); m.control = null; }
      m.layers = [osmLayer(m.el).addTo(m.map)];
    });
    if (maps.length) SR.toast('Google Maps rejected the API key, so the free map is shown instead. Check the key, billing and allowed addresses in the Google Cloud console.', 'critical');
  };

  SR.busIcon = function (t) {
    var cls = 'busmk' + (t.sos ? ' is-sos' : t.offRoute ? ' is-bad' : t.signalLost ? ' is-lost' : t.delay >= 10 ? ' is-late' : '') + (t.status !== 'active' ? ' is-done' : '');
    return L.divIcon({
      className: '', iconSize: [44, 44], iconAnchor: [22, 22],
      html: '<div class="' + cls + '"><span class="busmk-ring"></span><span class="busmk-body" style="transform:rotate(' + (t.heading || 0) + 'deg)">' +
            '<svg viewBox="0 0 20 34" aria-hidden="true"><rect x="1" y="1" width="18" height="32" rx="5"/><rect class="g" x="3.5" y="4" width="13" height="6" rx="2"/><rect class="g" x="3.5" y="25" width="13" height="4" rx="1.5"/></svg>' +
            '</span></div>'
    });
  };
  function stopIcon(s, mine) {
    var c = 'stopmk is-' + s.status + (s.school ? ' is-school' : '') + (mine ? ' is-mine' : '');
    return L.divIcon({ className: '', iconSize: [22, 22], iconAnchor: [11, 11], html: '<span class="' + c + '"></span>' });
  }

  /* One layer that keeps the map in step with the list of trips from /api/live */
  SR.LiveLayer = function (map, opts) {
    this.map = map; this.opts = opts || {}; this.items = {}; this.fitted = false;
  };
  SR.LiveLayer.prototype.update = function (trips) {
    var self = this, seen = {};
    trips.forEach(function (t) {
      seen[t.id] = 1;
      var it = self.items[t.id];
      if (!it) {
        it = self.items[t.id] = { stops: {}, pos: [t.lat, t.lng] };
        if (t.path) {
          it.casing = L.polyline(t.path, { color: '#1B2230', weight: 9, opacity: 0.9, lineJoin: 'round' }).addTo(self.map);
          it.line = L.polyline(t.path, { color: '#FFC21A', weight: 3, dashArray: '2 10', lineCap: 'round' }).addTo(self.map);
        }
        if (t.origin) L.marker([t.origin.lat, t.origin.lng], { icon: stopIcon({ status: 'done', school: true }), interactive: false }).addTo(self.map);
        it.bus = L.marker([t.lat, t.lng], { icon: SR.busIcon(t), zIndexOffset: 1000 }).addTo(self.map);
        it.bus.bindTooltip('', { direction: 'top', offset: [0, -18], className: 'bustip' });
        if (self.opts.onSelect) it.bus.on('click', function () { self.opts.onSelect(it.trip); });
      }
      it.trip = t;
      t.stops.forEach(function (s) {
        var key = s.id + ':' + s.status, mine = (self.opts.myStops || []).indexOf(s.id) > -1;
        if (it.stops[s.id] && it.stops[s.id].key === key) return;
        if (it.stops[s.id]) self.map.removeLayer(it.stops[s.id].m);
        var m = L.marker([s.lat, s.lng], { icon: stopIcon(s, mine) }).addTo(self.map);
        m.bindTooltip(SR.esc(s.name) + (s.at ? ', reached ' + s.at : s.eta != null ? ', ' + SR.eta(s.eta) : ''), { direction: 'top', offset: [0, -8] });
        it.stops[s.id] = { key: key, m: m };
      });
      it.bus.setIcon(SR.busIcon(t));
      it.bus.setTooltipContent('<b>' + SR.esc(t.plate) + '</b> ' + t.speed + ' km/h');
      glide(it, [t.lat, t.lng]);
    });
    Object.keys(this.items).forEach(function (id) {
      if (seen[id]) return;
      var it = self.items[id];
      [it.casing, it.line, it.bus].forEach(function (l) { if (l) self.map.removeLayer(l); });
      Object.keys(it.stops).forEach(function (k) { self.map.removeLayer(it.stops[k].m); });
      delete self.items[id]; self.fitted = false;
    });
    if (!this.fitted && trips.length && this.opts.fit !== false) { this.fit(); this.fitted = true; }
  };
  SR.LiveLayer.prototype.fit = function (id) {
    var b = L.latLngBounds([]), items = this.items;
    Object.keys(items).forEach(function (k) {
      if (id && String(id) !== k) return;
      if (items[k].casing) b.extend(items[k].casing.getBounds()); else b.extend(items[k].bus.getLatLng());
    });
    if (b.isValid()) this.map.fitBounds(b, { padding: [40, 40], maxZoom: 16 });
  };
  SR.LiveLayer.prototype.known = function () { return Object.keys(this.items).join(','); };

  function glide(it, to) {
    var from = it.bus.getLatLng(), t0 = performance.now(), dur = 2900;
    if (it.raf) cancelAnimationFrame(it.raf);
    if (matchMedia('(prefers-reduced-motion: reduce)').matches || (Math.abs(from.lat - to[0]) + Math.abs(from.lng - to[1])) > 0.05) { it.bus.setLatLng(to); return; }
    (function step(now) {
      var k = Math.min(1, (now - t0) / dur);
      it.bus.setLatLng([from.lat + (to[0] - from.lat) * k, from.lng + (to[1] - from.lng) * k]);
      if (k < 1) it.raf = requestAnimationFrame(step);
    })(t0);
  }

  /* Poll /api/live every 3 seconds. cb(data) gets trips, notifications and role extras. */
  SR.live = function (cb, getKnown) {
    var since = 0, first = true, timer = null, failed = false;
    function tick() {
      SR.get('api/live?known=' + (getKnown ? getKnown() : '') + '&since=' + since).then(function (d) {
        if (failed) { failed = false; document.body.classList.remove('is-offline'); }
        var fresh = d.notifications || [];
        if (fresh.length) since = Math.max.apply(null, fresh.map(function (n) { return +n.id; }));
        cb(d, fresh, first);
        first = false;
      }).catch(function () {
        if (!failed) { failed = true; document.body.classList.add('is-offline'); }
      }).then(function () { timer = setTimeout(tick, 3000); });
    }
    tick();
    return { now: function () { clearTimeout(timer); tick(); } };
  };

  SR.statusOf = function (t) {
    if (t.status !== 'active') return ['done', t.direction === 'morning' ? 'Arrived at school ' + (t.ended || '') : 'Run finished ' + (t.ended || '')];
    if (t.sos) return ['bad', 'Emergency reported'];
    if (t.offRoute) return ['bad', 'Off route'];
    if (t.signalLost) return ['warn', 'Signal lost'];
    if (t.delay >= 10) return ['warn', t.delay + ' min late'];
    return ['good', 'On time'];
  };
})();
