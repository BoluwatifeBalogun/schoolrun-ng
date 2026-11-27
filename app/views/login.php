<?php $title = 'Sign in'; $bodyClass = 'page-login'; require __DIR__ . '/partials/head.php'; ?>
<main id="main" class="login">
  <section class="login-side" aria-hidden="true">
    <a class="brand brand-light" href="<?= url() ?>"><span class="brand-mark"></span>SchoolRun<b>NG</b></a>
    <div class="login-road">
      <svg viewBox="0 0 400 620" preserveAspectRatio="xMidYMid slice">
        <path class="road-edge" d="M120 660 C 60 500, 300 420, 240 280 S 120 120, 220 -40"/>
        <path class="road-dash" d="M120 660 C 60 500, 300 420, 240 280 S 120 120, 220 -40"/>
      </svg>
      <ul class="login-stops">
        <li style="--y:78%;--x:22%">Bus leaves the first stop</li>
        <li style="--y:52%;--x:58%">Five minutes from your stop</li>
        <li style="--y:24%;--x:36%">Safely in school</li>
      </ul>
    </div>
    <p class="login-side-note">One address for parents, drivers and the school.</p>
  </section>

  <section class="login-main">
    <a class="brand login-brand-mobile" href="<?= url() ?>"><span class="brand-mark"></span>SchoolRun<b>NG</b></a>
    <h1>Sign in</h1>
    <p class="muted">Use the email and password your school gave you.</p>
    <?php if ($error): ?><p class="form-error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <form method="post" action="<?= url('login') ?>" class="form" id="login-form">
      <?= csrf_field() ?>
      <label class="field"><span>Email</span><input type="email" name="email" id="email" value="<?= e($email) ?>" autocomplete="username" required></label>
      <label class="field"><span>Password</span><input type="password" name="password" id="password" autocomplete="current-password" required></label>
      <button class="btn btn-ink btn-lg btn-block">Sign in</button>
    </form>

    <div class="demo-accounts">
      <h2>Demo accounts</h2>
      <p class="muted">Pick one to fill the form. Open two in different browsers to watch them update together.</p>
      <div class="demo-grid">
        <button type="button" data-email="parent@schoolrun.ng"><?= icon('child') ?><strong>Parent</strong><span>Mr Adeyemi, Lagos</span></button>
        <button type="button" data-email="driver@schoolrun.ng"><?= icon('wheel') ?><strong>Driver</strong><span>Bus LSR-204XA</span></button>
        <button type="button" data-email="admin.lagos@schoolrun.ng"><?= icon('school') ?><strong>School</strong><span>Harmony Crest, Yaba</span></button>
        <button type="button" data-email="control@schoolrun.ng"><?= icon('map') ?><strong>National</strong><span>All six schools</span></button>
      </div>
    </div>
  </section>
</main>
<?php ob_start(); ?>
<script>
document.querySelectorAll('.demo-grid button').forEach(function (b) {
  b.addEventListener('click', function () {
    document.getElementById('email').value = b.dataset.email;
    document.getElementById('password').value = 'schoolrun123';
    document.querySelectorAll('.demo-grid button').forEach(function (x) { x.classList.toggle('is-on', x === b); });
    document.getElementById('login-form').querySelector('button').focus();
  });
});
</script>
<?php $scripts = ob_get_clean(); require __DIR__ . '/partials/foot.php'; ?>
