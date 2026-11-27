<?php $title = 'Alerts and messages'; $subtitle = 'Everything the system has reported about the buses, newest first.'; require __DIR__ . '/_top.php'; ?>
<div class="two-col">
  <div class="panel">
    <div class="panel-head"><h2>Alert log</h2><span class="muted"><?= count($rows) ?> shown</span></div>
    <?php if (!$rows): ?><div class="empty"><h2>No alerts yet</h2><p class="muted">Departures, arrivals, delays and emergencies are listed here as they happen.</p></div><?php else: ?>
    <ul class="feed feed-long">
      <?php foreach ($rows as $n): ?>
        <li class="feed-item is-<?= e($n['Severity']) ?>">
          <p><?= e($n['Message']) ?></p>
          <time datetime="<?= e($n['Date']) ?>"><?= e(ago($n['Date'])) ?></time>
          <?php if ($n['TripID']): ?><a href="<?= url('admin/trips/' . $n['TripID']) ?>">Trip record</a><?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </div>
  <form method="post" action="<?= url('admin/broadcast') ?>" class="panel form">
    <?= csrf_field() ?>
    <h2>Message parents</h2>
    <p class="muted">Use this for route changes, early closing or anything parents on a bus should know.</p>
    <label class="field"><span>Send to</span>
      <select name="bus"><option value="0">Parents on every bus</option><?php foreach ($buses as $b): ?><option value="<?= $b['id'] ?>">Parents on bus <?= e($b['label']) ?></option><?php endforeach; ?></select></label>
    <label class="field"><span>Message</span><textarea name="message" rows="4" maxlength="300" required placeholder="School closes at 12 noon on Friday. Afternoon buses leave at 12:15."></textarea></label>
    <button class="btn btn-ink btn-block">Send message</button>
  </form>
</div>
<?php require __DIR__ . '/_bottom.php'; ?>
