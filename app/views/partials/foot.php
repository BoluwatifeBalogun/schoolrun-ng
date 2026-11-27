<div id="toasts" class="toasts" aria-live="polite"></div>
<dialog id="confirm" class="dialog">
  <form method="dialog">
    <h3 id="confirm-title">Delete this record?</h3>
    <p id="confirm-text">This cannot be undone.</p>
    <div class="dialog-actions">
      <button class="btn btn-ghost" value="cancel">Keep it</button>
      <button class="btn btn-danger" value="ok" id="confirm-ok">Delete</button>
    </div>
  </form>
</dialog>
<?php if (!empty($map)): ?><script src="<?= asset('vendor/leaflet/leaflet.js') ?>"></script>
<?php if (cfg('google_maps_key')): /* Google Maps JavaScript API, drawn inside the map by the GoogleMutant layer */ ?>
<script>window.gm_authFailure = function () { window.SR.googleFailed = true; if (window.SR.onGoogleFail) window.SR.onGoogleFail(); };</script>
<script src="https://maps.googleapis.com/maps/api/js?key=<?= e(urlencode(cfg('google_maps_key'))) ?>&amp;v=weekly"></script>
<script src="<?= asset('vendor/googlemutant/Leaflet.GoogleMutant.js') ?>"></script>
<?php endif; ?>
<?php endif; ?>
<script src="<?= asset('js/app.js') ?>"></script>
<?php if (!empty($map)): ?><script src="<?= asset('js/live.js') ?>"></script><?php endif; ?>
<?php if ($f = flash()): ?><script>SR.toast(<?= json_encode($f['msg']) ?>, <?= json_encode($f['kind'] === 'bad' ? 'critical' : 'good') ?>);</script><?php endif; ?>
<?= $scripts ?? '' ?>
</body>
</html>
