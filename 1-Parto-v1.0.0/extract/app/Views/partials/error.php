<?php
$status = (int) $status;
$titles = [
    403 => 'دسترسی به این بخش ممکن نیست',
    404 => 'این صفحه پیدا نشد',
    405 => 'این درخواست پذیرفته نشد',
    419 => 'نشست شما منقضی شده است',
    429 => 'کمی صبر کنید',
    503 => 'پرتو موقتاً در دسترس نیست',
];
$heading = $titles[$status] ?? ($status >= 500 ? 'مشکلی در سرور پیش آمد' : 'درخواست انجام نشد');
$home = '/';
try {
    $who = \App\Core\Auth::user();
    if (($who['role'] ?? '') === 'admin') {
        $home = '/admin';
    } elseif (\App\Services\Subscription::isStaff($who)) {
        $home = '/panel';
    }
} catch (\Throwable) {
    $home = '/';
}
$homeLabel = ['/admin' => 'بازگشت به اتاق فرمان', '/panel' => 'بازگشت به پنل'][$home] ?? 'بازگشت به خانه';
?><!doctype html>
<html lang="fa" dir="rtl" data-theme-key="parto-theme">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <title><?= e($heading) ?> · پرتو</title>
    <script>
      (function () {
        var d = document.documentElement;
        try {
          var saved = localStorage.getItem('parto-theme') || localStorage.getItem('parto-theme-admin');
          var sys = window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
          d.setAttribute('data-theme', saved || sys);
        } catch (e) {}
      })();
    </script>
    <link rel="icon" href="<?= e(asset('icons/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="preload" href="<?= e(url('assets/fonts/dastkhat/DastkhatRound-Variable.woff2')) ?>" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= e(asset('css/fonts.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/tokens.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/base.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/ui.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/public.css')) ?>">
</head>
<body class="public auth">
<div class="auth-wrap">
    <div class="auth-col">
        <main class="auth-card err-card">
            <a class="auth-brand" href="<?= e(url($home)) ?>" aria-label="پرتو"><img src="<?= e(asset('icons/logo.svg')) ?>" alt="" width="40" height="40"><span>پرتو</span></a>
            <p class="err-code num" aria-hidden="true"><?= e(fa_digits((string) $status)) ?></p>
            <h1 class="auth-title"><?= e($heading) ?></h1>
            <p class="auth-sub"><?= e($message) ?></p>
            <div class="err-actions">
                <?php if ($status === 419): ?>
                    <button class="btn lg block" type="button" onclick="location.reload()">تازه کردن صفحه</button>
                    <a class="btn ghost lg block" href="<?= e(url($home)) ?>"><?= e($homeLabel) ?></a>
                <?php else: ?>
                    <a class="btn lg block" href="<?= e(url($home)) ?>"><?= e($homeLabel) ?></a>
                    <button class="btn ghost lg block" type="button" onclick="if (history.length > 1) { history.back(); } else { location.href = this.dataset.home; }" data-home="<?= e(url($home)) ?>">صفحهٔ قبل</button>
                <?php endif; ?>
            </div>
            <?php if (!empty($debug)): ?><pre class="err-debug" dir="ltr"><?= e($debug) ?></pre><?php endif; ?>
        </main>
        <p class="auth-foot">پرتو؛ وضعیت لحظه‌ای برق، گاز و هوای ایران</p>
    </div>
</div>
</body>
</html>
