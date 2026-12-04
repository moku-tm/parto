<!doctype html>
<html lang="fa" dir="rtl" data-theme-key="parto-theme">
<head><?= partial('head', ['title' => $title ?? '', 'section' => 'auth']) ?></head>
<body class="public auth" data-user="<?= e((string) (\App\Core\Auth::user()['id'] ?? 0)) ?>">
<?= partial('toasts') ?>
<div class="auth-wrap">
    <div class="auth-col">
        <section class="auth-card page-root" id="main" data-shell="auth" tabindex="-1">
            <a class="auth-brand" href="<?= e(url('/')) ?>" aria-label="پرتو"><img src="<?= e(asset('icons/logo.svg')) ?>" alt="" width="40" height="40"><span>پرتو</span></a>
            <?= $content ?>
        </section>
        <p class="auth-foot">پرتو؛ وضعیت لحظه‌ای برق، گاز و هوای ایران</p>
    </div>
</div>
</body>
</html>
