<?php $title = ($row ? 'Edit ' : 'Add ') . $res['one']; $subtitle = $res['intro']; require __DIR__ . '/_top.php'; ?>
<form method="post" action="<?= url("admin/$key/save") ?>" class="panel form form-narrow">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) ($row[$res['pk']] ?? 0) ?>">
  <?php if ($schools): ?>
    <label class="field"><span>School</span>
      <select name="SchoolID" required><option value="">Choose a school</option><?php foreach ($schools as $s): ?><option value="<?= $s['id'] ?>"><?= e($s['label']) ?></option><?php endforeach; ?></select>
      <small>Pick a school under "Viewing" first to see its drivers, routes and parents in the lists below.</small></label>
  <?php endif; ?>
  <?php foreach ($res['fields'] as $f => $def): $val = $row[$f] ?? ''; $req = !empty($def['required']) ? 'required' : ''; ?>
    <label class="field"><span><?= e($def[0]) ?><?= $req ? '' : ' <i>optional</i>' ?></span>
    <?php if ($def[1] === 'ref' || $def[1] === 'stop'): ?>
      <select name="<?= $f ?>" <?= $req ?>>
        <option value=""><?= e($def['empty'] ?? 'Choose') ?></option>
        <?php $grp = null; foreach ($opts[$f] as $o):
          if (isset($o['grp']) && $o['grp'] !== $grp) { if ($grp !== null) echo '</optgroup>'; $grp = $o['grp']; echo '<optgroup label="' . e($grp) . '">'; } ?>
          <option value="<?= $o['id'] ?>" <?= (string) $val === (string) $o['id'] ? 'selected' : '' ?>><?= e($o['label']) ?></option>
        <?php endforeach; if ($grp !== null) echo '</optgroup>'; ?>
      </select>
    <?php elseif ($def[1] === 'choice'): ?>
      <select name="<?= $f ?>"><?php foreach ($def['choices'] as $c): ?><option <?= $val === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select>
    <?php elseif ($def[1] === 'password'): ?>
      <input type="password" name="<?= $f ?>" autocomplete="new-password" <?= $row ? '' : 'required' ?> minlength="6">
      <small><?= $row ? 'Leave empty to keep the current password.' : 'At least 6 characters. Share it with the person privately.' ?></small>
    <?php else: ?>
      <input type="<?= ['decimal' => 'number', 'number' => 'number', 'tel' => 'tel', 'email' => 'email', 'time' => 'time'][$def[1]] ?? 'text' ?>" name="<?= $f ?>" value="<?= e($val === '' && $f === 'Capacity' ? 18 : $val) ?>" <?= $req ?> <?= $def[1] === 'decimal' ? 'step="any"' : '' ?>>
    <?php endif; ?>
    <?php if (!empty($def['hint'])): ?><small><?= e($def['hint']) ?></small><?php endif; ?>
    </label>
  <?php endforeach; ?>
  <?php if ($key === 'buses' && $row): ?>
    <div class="note"><strong>Hardware tracker address</strong>
      <p>A GPS tracker fitted to this bus can report its position by calling this address. The key identifies the bus.</p>
      <code><?= e(url('api/device')) ?>?key=<?= e($row['DeviceKey']) ?>&amp;lat=6.5187&amp;lng=3.3676&amp;speed=32</code></div>
  <?php endif; ?>
  <div class="form-actions">
    <a class="btn btn-ghost" href="<?= url("admin/$key") ?>">Cancel</a>
    <button class="btn btn-ink">Save <?= e($res['one']) ?></button>
  </div>
</form>
<?php require __DIR__ . '/_bottom.php'; ?>
