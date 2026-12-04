<!doctype html>
<html lang="fa" dir="rtl" data-default-theme="dark" data-theme-key="parto-theme-live">
<head><?= partial('head', ['title' => $title ?? 'آمار زنده', 'section' => 'live']) ?></head>
<body class="live-body" data-user="0">
<a class="sr-only" href="#main">رفتن به محتوا</a>
<main class="live-shell page-root" id="main" data-shell="live" tabindex="-1">
    <?= $content ?>
</main>
</body>
</html>
