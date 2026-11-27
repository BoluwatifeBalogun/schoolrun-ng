<?php /** @var string $title */ $u = user(); ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($title ?? 'SchoolRun NG') ?> | SchoolRun NG</title>
<meta name="description" content="SchoolRun NG shows parents and schools across Nigeria where the school bus is, live, with alerts for arrivals, delays and emergencies.">
<meta name="theme-color" content="#1B2230">
<link rel="icon" href="<?= asset('img/favicon.svg') ?>" type="image/svg+xml">
<link rel="preload" href="<?= url('assets/fonts/overpass-latin-800-normal.woff2') ?>" as="font" type="font/woff2" crossorigin>
<?php if (!empty($map)): ?><link rel="stylesheet" href="<?= asset('vendor/leaflet/leaflet.css') ?>"><?php endif; ?>
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
<script>window.SR = { base: <?= json_encode(base()) ?>, csrf: <?= json_encode(csrf()) ?>, role: <?= json_encode($u['role'] ?? null) ?>, gkey: <?= json_encode((bool) cfg('google_maps_key')) ?> };</script>
</head>
<body class="<?= e($bodyClass ?? '') ?>">
<a class="skip" href="#main">Skip to content</a>
