<!doctype html>
<html lang="fa" dir="rtl" data-theme-key="parto-theme">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <title>راه‌اندازی پرتو</title>
    <script>
      (function () {
        var d = document.documentElement;
        try {
          var saved = localStorage.getItem('parto-theme');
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
            <span class="auth-brand"><img src="<?= e(asset('icons/logo.svg')) ?>" alt="" width="40" height="40"><span>پرتو</span></span>
            <?php if ($stage === 'config'): ?>
                <h1 class="auth-title">پرتو هنوز پیکربندی نشده است</h1>
                <p class="auth-sub">فایل تنظیمات سرور پیدا نشد. این کارها را انجام دهید و صفحه را تازه کنید:</p>
                <ol class="setup-steps">
                    <li>در cPanel یک پایگاه دادهٔ MySQL و یک کاربر بسازید و کاربر را با همهٔ دسترسی‌ها به آن وصل کنید.</li>
                    <li>فایل <code>config/config.local.example.php</code> را کپی کنید و نامش را <code>config.local.php</code> بگذارید.</li>
                    <li>نام پایگاه داده، کاربر، رمز و یک کلید تصادفی (<code>app.key</code>) را در آن بنویسید.</li>
                </ol>
                <div class="err-actions"><button class="btn lg block" type="button" onclick="location.reload()">تازه کردن صفحه</button></div>
            <?php else: ?>
                <h1 class="auth-title">پرتو آمادهٔ نصب است</h1>
                <p class="auth-sub">تنظیمات پیدا شد، اما جدول‌ها و حساب مدیر هنوز ساخته نشده‌اند.</p>
                <?php if ($installerExists): ?>
                    <div class="err-actions"><a class="btn lg block" href="<?= e(url('/install')) ?>">رفتن به نصب‌کننده</a></div>
                <?php else: ?>
                    <p class="auth-sub mt-16">فایل <code>_tools/install.php</code> روی سرور نیست. آن را از بستهٔ کامل پرتو دوباره آپلود کنید.</p>
                <?php endif; ?>
            <?php endif; ?>
        </main>
        <p class="auth-foot">پرتو؛ وضعیت لحظه‌ای برق، گاز و هوای ایران</p>
    </div>
</div>
</body>
</html>
