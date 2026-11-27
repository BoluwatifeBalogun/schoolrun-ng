<?php
$bodyClass = 'page-app page-admin'; require __DIR__ . '/../partials/head.php';
$u = user(); $national = is_national(); $scope = scope_school();
$scopeSchool = $scope !== null ? DB::one('SELECT * FROM School WHERE SchoolID = ?', [$scope]) : null;
[$nw, $np] = notif_where($u);
$unread = (int) DB::val("SELECT COUNT(*) FROM Notification WHERE $nw AND IsRead = 0", $np);
$nav = [
    'overview' => ['admin', 'Live map', 'map'],
    'buses' => ['admin/buses', 'Buses', 'bus'], 'drivers' => ['admin/drivers', 'Drivers', 'wheel'], 'routes' => ['admin/routes', 'Routes', 'route'],
    'students' => ['admin/students', 'Pupils', 'child'], 'parents' => ['admin/parents', 'Parents', 'users'],
    'alerts' => ['admin/alerts', 'Alerts', 'bell'], 'reports' => ['admin/reports', 'Reports', 'chart'],
];
if ($national) $nav['schools'] = ['admin/schools', 'Schools', 'school'];
?>
<div class="shell">
  <aside class="side">
    <a class="brand brand-light" href="<?= url('admin') ?>"><span class="brand-mark" aria-hidden="true"></span>SchoolRun<b>NG</b></a>
    <nav class="side-nav" data-limelight aria-label="School management">
      <span class="limelight" aria-hidden="true"></span>
      <?php foreach ($nav as $k => [$href, $label, $ic]): ?>
        <a href="<?= url($href) ?>" <?= $active === $k ? 'aria-current="page"' : '' ?>><?= icon($ic) ?><span><?= $label ?></span><?php if ($k === 'alerts'): ?><b class="badge" id="nav-unread" <?= $unread ? '' : 'hidden' ?>><?= $unread ?></b><?php endif; ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="side-foot">
      <p><strong><?= e($u['name']) ?></strong><span><?= e($scopeSchool['Name'] ?? 'All schools, Nigeria') ?></span></p>
      <a class="btn btn-sm btn-onink" href="<?= url('logout') ?>">Sign out</a>
    </div>
  </aside>
  <div class="shell-main">
    <header class="shell-bar">
      <div>
        <h1><?= e($title) ?></h1>
        <?php if (!empty($subtitle)): ?><p class="muted"><?= e($subtitle) ?></p><?php endif; ?>
      </div>
      <div class="shell-bar-tools">
        <?php if ($national): ?>
        <form method="post" action="<?= url('admin/scope') ?>" class="scope">
          <?= csrf_field() ?><input type="hidden" name="back" value="<?= e(route_path()) ?>">
          <label for="scope-school">Viewing</label>
          <select id="scope-school" name="school" onchange="this.form.submit()">
            <option value="">All schools</option>
            <?php foreach (DB::all('SELECT SchoolID, Name, City FROM School ORDER BY Name') as $s): ?>
              <option value="<?= $s['SchoolID'] ?>" <?= $scope === (int) $s['SchoolID'] ? 'selected' : '' ?>><?= e($s['City'] . ', ' . $s['Name']) ?></option>
            <?php endforeach; ?>
          </select>
        </form>
        <?php endif; ?>
        <span class="conn"><i></i><span class="conn-on">Live</span><span class="conn-off">Reconnecting</span></span>
        <?= $barActions ?? '' ?>
        <a class="btn btn-sm btn-ghost only-small" href="<?= url('logout') ?>">Sign out</a>
      </div>
    </header>
    <main id="main" class="shell-content">
