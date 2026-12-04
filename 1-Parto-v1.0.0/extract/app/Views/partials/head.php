<?php

$section = $section ?? 'public';
?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e(($title ?? '') !== '' ? $title . ' · پرتو' : 'پرتو') ?></title>
<?php
$metaDesc = 'وضعیت لحظه‌ای برق، گاز، دما و هوای ۳۱ استان ایران، با پیشنهاد بهترین ساعت برای روشن کردن وسایل پرمصرف.';
$metaPath = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');
$metaTitle = ($title ?? '') !== '' ? $title . ' · پرتو' : 'پرتو؛ برق، گاز و هوای ایران';
?>
<meta name="description" content="<?= e($metaDesc) ?>">
<?php if ($section === 'admin'): ?>
<meta name="robots" content="noindex, nofollow">
<?php else: ?>
<link rel="canonical" href="<?= e(site_origin() . $metaPath) ?>">
<meta property="og:type" content="website">
<meta property="og:site_name" content="پرتو">
<meta property="og:locale" content="fa_IR">
<meta property="og:title" content="<?= e($metaTitle) ?>">
<meta property="og:description" content="<?= e($metaDesc) ?>">
<meta property="og:url" content="<?= e(site_origin() . $metaPath) ?>">
<meta property="og:image" content="<?= e(absolute_url('assets/img/og.png')) ?>">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="لوگوی پرتو">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= e($metaTitle) ?>">
<meta name="twitter:description" content="<?= e($metaDesc) ?>">
<meta name="twitter:image" content="<?= e(absolute_url('assets/img/og.png')) ?>">
<?php endif; ?>
<meta name="theme-color" content="#F2F3F6" media="(prefers-color-scheme: light)">
<meta name="theme-color" content="#0B1422" media="(prefers-color-scheme: dark)">
<meta name="parto-base" content="<?= e(\App\Core\Request::basePath()) ?>">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<script>
  (function () {
    var d = document.documentElement;
    try {
      var saved = localStorage.getItem(d.getAttribute('data-theme-key') || 'parto-theme');
      var def = d.getAttribute('data-default-theme');
      var sys = window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
      d.setAttribute('data-theme', saved || def || sys);
      var railKey = d.getAttribute('data-rail-key');
      if (railKey && localStorage.getItem(railKey) === 'open') d.setAttribute('data-rail', 'open');
    } catch (e) {}
  })();
</script>
<link rel="manifest" href="<?= e(url('manifest.webmanifest')) ?>">
<link rel="icon" href="<?= e(asset('icons/favicon.svg')) ?>" type="image/svg+xml">
<link rel="apple-touch-icon" href="<?= e(asset('icons/apple-touch-icon.png')) ?>">
<link rel="preload" href="<?= e(url('assets/fonts/dastkhat/DastkhatRound-Variable.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(asset('css/fonts.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/tokens.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/base.css')) ?>">
<?php if ($section === 'live'): ?>
<link rel="stylesheet" href="<?= e(asset('css/components.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/sky.css')) ?>">
<?= component_styles() ?>
<?php elseif ($section === 'admin'): ?>
<link rel="stylesheet" href="<?= e(asset('css/components.css')) ?>">
<?= component_styles() ?>
<link rel="stylesheet" href="<?= e(asset('css/ui.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/public.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
<?php else: ?>
<link rel="stylesheet" href="<?= e(asset('css/ui.css')) ?>">
<?= component_styles() ?>
<link rel="stylesheet" href="<?= e(asset('css/public.css')) ?>">
<?php endif; ?>
<script src="<?= e(asset('js/charts.js')) ?>" defer></script>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
<?php if ($section === 'public'): ?><script src="<?= e(asset('js/bill.js')) ?>" defer></script><?php endif; ?>
<script src="<?= e(asset('js/home.js')) ?>" defer></script>
<?= component_scripts() ?>
<?php if ($section === 'admin'): ?><script src="<?= e(asset('js/admin.js')) ?>" defer></script><?php endif; ?>
