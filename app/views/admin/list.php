<?php $title = $res['title']; $subtitle = $res['intro']; ob_start(); ?>
<a class="btn btn-yellow" href="<?= url("admin/$key/new") ?>">Add <?= e($res['one']) ?></a>
<?php $barActions = ob_get_clean(); require __DIR__ . '/_top.php'; ?>
<div class="panel table-panel">
  <div class="table-tools">
    <label class="search"><span class="sr">Search <?= e(strtolower($res['title'])) ?></span><input type="search" placeholder="Search <?= e(strtolower($res['title'])) ?>" data-filter="#records"></label>
    <span class="muted"><?= count($rows) ?> <?= count($rows) === 1 ? e($res['one']) : e(strtolower($res['title'])) ?></span>
  </div>
  <?php if (!$rows): ?>
    <div class="empty"><h2>No <?= e(strtolower($res['title'])) ?> yet</h2><p class="muted">Add the first <?= e($res['one']) ?> to get started.</p>
      <a class="btn btn-ink" href="<?= url("admin/$key/new") ?>">Add <?= e($res['one']) ?></a></div>
  <?php else: ?>
  <div class="table-scroll">
  <table class="table" id="records">
    <thead><tr><?php foreach ($res['cols'] as $label): ?><th><?= e($label) ?></th><?php endforeach; ?><th><span class="sr">Actions</span></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <?php $first = true; foreach ($res['cols'] as $col => $label): $v = $r[$col]; ?>
          <td data-label="<?= e($label) ?>">
            <?php if ($col === 'PlateNo' || ($col === 'Bus' && $v)): ?><?= plate($v) ?>
            <?php elseif ($col === 'Status'): ?><span class="tag tag-<?= $v === 'Active' ? 'good' : ($v === 'Maintenance' ? 'warn' : 'plain') ?>"><?= e($v) ?></span>
            <?php elseif ($first && !empty($res['open'])): ?><a class="rowlink" href="<?= url(sprintf($res['open'], $r['id'])) ?>"><?= e($v) ?></a>
            <?php else: ?><?= $v === null || $v === '' ? '<span class="muted">None</span>' : e($v) ?><?php endif; ?>
          </td>
        <?php $first = false; endforeach; ?>
        <td class="row-actions">
          <?php if (!empty($res['open'])): ?><a class="btn btn-sm btn-ghost" href="<?= url(sprintf($res['open'], $r['id'])) ?>">Stops</a><?php endif; ?>
          <a class="btn btn-sm btn-ghost" href="<?= url("admin/$key/{$r['id']}/edit") ?>">Edit</a>
          <form method="post" action="<?= url("admin/$key/{$r['id']}/delete") ?>" data-confirm="Delete this <?= e($res['one']) ?>?" data-confirm-text="This cannot be undone.">
            <?= csrf_field() ?><button class="btn btn-sm btn-ghost btn-del">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <p class="muted" id="filter-none" hidden>Nothing matches that search.</p>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/_bottom.php'; ?>
