<?php $title = 'Reports'; $subtitle = 'Completed runs. Open one to replay its GPS trail and events.';
$limit = cfg('delay_minutes'); $n = count($rows); $late = count(array_filter($rows, fn($r) => $r['DelayMin'] >= $limit));
$km = array_sum(array_column($rows, 'PathKm')); $avg = $n ? round(array_sum(array_column($rows, 'DelayMin')) / $n, 1) : 0;
// on-time share per day for the chart, oldest first
$days = [];
foreach ($rows as $r) { $d = date('Y-m-d', strtotime($r['StartedAt'])); $days[$d] ??= [0, 0]; $days[$d][0]++; if ($r['DelayMin'] < $limit) $days[$d][1]++; }
ksort($days); $days = array_slice($days, -10, null, true);
ob_start(); ?><a class="btn btn-ghost" href="<?= url('admin/reports/export') ?>">Download CSV</a><?php $barActions = ob_get_clean();
require __DIR__ . '/_top.php'; ?>
<section class="kpis">
  <div class="kpi"><span>Completed runs</span><strong><b><?= $n ?></b></strong></div>
  <div class="kpi"><span>On time</span><strong><b><?= $n ? round(100 * ($n - $late) / $n) . '%' : 'No runs' ?></b></strong></div>
  <div class="kpi"><span>Average delay</span><strong><b><?= $avg ?></b><small> min</small></strong></div>
  <div class="kpi"><span>Distance covered</span><strong><b><?= number_format($km) ?></b><small> km</small></strong></div>
</section>
<?php if ($days): ?>
<div class="panel">
  <div class="panel-head"><h2>Runs on time, by day</h2><span class="muted">A run is on time when it finishes less than <?= $limit ?> minutes behind plan</span></div>
  <div class="bars" role="img" aria-label="Share of runs on time for each day">
    <?php foreach ($days as $d => [$total, $ok]): $pct = round(100 * $ok / $total); ?>
      <div class="bar"><span class="bar-val"><?= $pct ?>%</span><span class="bar-col"><i style="height:<?= max(4, $pct) ?>%"></i></span><span class="bar-label"><?= date('D j', strtotime($d)) ?></span></div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>
<div class="panel table-panel">
  <div class="table-tools">
    <label class="search"><span class="sr">Search runs</span><input type="search" placeholder="Search by bus, route or driver" data-filter="#records"></label>
  </div>
  <?php if (!$rows): ?><div class="empty"><h2>No completed runs yet</h2><p class="muted">Runs appear here once a bus reaches the end of its route.</p></div><?php else: ?>
  <div class="table-scroll">
  <table class="table" id="records">
    <thead><tr><th>Date</th><th>Run</th><th>Bus</th><th>Route</th><th>Driver</th><th>Started</th><th>Took</th><th>Result</th><th><span class="sr">Open</span></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): $mins = round((strtotime($r['EndedAt']) - strtotime($r['StartedAt'])) / 60); ?>
      <tr>
        <td data-label="Date"><?= date('D j M', strtotime($r['StartedAt'])) ?></td>
        <td data-label="Run"><?= ucfirst(e($r['Direction'])) ?></td>
        <td data-label="Bus"><?= plate($r['PlateNo']) ?></td>
        <td data-label="Route"><?= e($r['RouteName']) ?></td>
        <td data-label="Driver"><?= e($r['DriverName'] ?? 'None') ?></td>
        <td data-label="Started"><?= date('H:i', strtotime($r['StartedAt'])) ?></td>
        <td data-label="Took"><?= $r['Source'] === 'sim' ? 'Demo run' : $mins . ' min' ?></td>
        <td data-label="Result"><span class="tag tag-<?= $r['DelayMin'] >= $limit ? 'warn' : 'good' ?>"><?= $r['DelayMin'] >= $limit ? $r['DelayMin'] . ' min late' : 'On time' ?></span></td>
        <td class="row-actions"><?php if ($r['Source'] !== 'sample'): ?><a class="btn btn-sm btn-ghost" href="<?= url('admin/trips/' . $r['TripID']) ?>">Replay</a><?php else: ?><span class="muted">Sample data</span><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <p class="muted" id="filter-none" hidden>Nothing matches that search.</p>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/_bottom.php'; ?>
