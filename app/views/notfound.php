<?php $title = 'Page not found'; $bodyClass = 'page-plain'; require __DIR__ . '/partials/head.php'; ?>
<main id="main" class="plain">
  <h1>This stop is not on the route</h1>
  <p class="muted">The page you asked for does not exist. Check the address, or go back to the start.</p>
  <a class="btn btn-ink" href="<?= url() ?>">Go to the home page</a>
</main>
<?php require __DIR__ . '/partials/foot.php'; ?>
