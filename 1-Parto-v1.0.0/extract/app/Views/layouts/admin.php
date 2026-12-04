<?php

$user = \App\Core\Auth::user() ?? ['name' => '', 'email' => ''];
$active = $active ?? '';
$rail = [
    ['dashboard', 'نمای کلی', '/admin', 'house'],
    ['map', 'نقشه', '/admin/map', 'ti-map-2'],
    ['simulator', 'شبیه‌ساز بحران', '/admin/simulator', 'ti-adjustments-horizontal'],
    ['alerts', 'هشدارها', '/admin/alerts', 'circle-alert'],
    ['users', 'آمار کاربران', '/admin/users', 'chart-line'],
    ['subscriptions', 'اشتراک‌ها', '/admin/subscriptions', 'star'],
    ['verifications', 'مدارک شناسایی', '/admin/verifications', 'file-text'],
    ['reports', 'گزارش‌ها', '/admin/reports', 'clipboard-list'],
    ['data', 'داده‌ها', '/admin/data', 'ti-database'],
];
$viewer = !\App\Core\Auth::isAdmin();
if ($viewer) {
    // پنل نقش‌های تخصصی در ‎/panel‎: فقط بخش‌های مشاهده‌ای، به‌همراه اشتراک و مدارک خودشان
    $rail = [
        ['dashboard', 'نمای کلی', '/panel', 'house'],
        ['map', 'نقشه', '/panel/map', 'ti-map-2'],
        ['simulator', 'شبیه‌ساز بحران', '/panel/simulator', 'ti-adjustments-horizontal'],
        ['alerts', 'هشدارها', '/panel/alerts', 'circle-alert'],
        ['reports', 'گزارش‌ها', '/panel/reports', 'clipboard-list'],
        ['data', 'داده‌ها', '/panel/data', 'ti-database'],
        ['my-sub', 'اشتراک من', '/panel/subscribe', 'star'],
        ['my-docs', 'مدارک شناسایی', '/panel/verify', 'file-text'],
    ];
} else {
    foreach ($moduleMenu ?? [] as $m) {
        $rail[] = ['module:' . $m['module'], $m['title'], $m['url'], $m['icon']];
    }
}
$pendingDocs = $viewer ? 0 : \App\Services\Verification::pendingCount();
$jobLabel = \App\Services\Subscription::jobLabel($user['job'] ?? null);
$requestPath = '/' . trim(substr(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', strlen(\App\Core\Request::basePath())), '/');
$alertCount = isset($activeAlerts) ? count($activeAlerts) : 0;
$isOn = fn (string $key, string $href): bool => $active === $key || (str_starts_with($key, 'module:') && $requestPath === '/' . trim($href, '/'));
$base = $viewer ? '/panel' : '/admin';
$more = array_merge([['assistant', 'دستیار', $base . '/assistant', 'message-square-text']], $rail, $viewer ? [] : [['settings', 'تنظیمات', '/admin/settings', 'settings']]);
$spa = fn (string $href): string => str_starts_with($href, $base) ? '' : ' data-no-spa';
$shellName = $viewer ? 'پنل تخصصی' : 'اتاق فرمان';
?>
<!doctype html>
<html lang="fa" dir="rtl" data-rail-key="parto-rail-admin" data-theme-key="parto-theme-admin">
<head><?= partial('head', ['title' => $title ?? $shellName, 'section' => 'admin']) ?></head>
<body class="admin" data-user="<?= e((string) (\App\Core\Auth::user()['id'] ?? 0)) ?>">
<a class="sr-only" href="#main">رفتن به محتوا</a>
<?= partial('toasts') ?>
<div class="app-frame">
    <div class="layout" data-mod="<?= e($active) ?>" data-layout>
        <nav class="rail" aria-label="ناوبری <?= e($shellName) ?>">
            <a class="rail-brand" href="<?= e(url($base)) ?>" aria-label="پرتو" title="پرتو"><img src="<?= e(asset('icons/logo.svg')) ?>" alt="" width="36" height="36"><span class="rail-label rail-word"><?= partial('wordmark') ?></span></a>
            <button class="rail-btn rail-toggle" type="button" data-rail-toggle aria-expanded="false" title="باز کردن منو" aria-label="باز کردن منو"><?= hi('chevron-left') ?><span class="rail-label" data-rail-toggle-label>باز کردن منو</span></button>
            <a class="rail-btn<?= $active === 'assistant' ? ' is-active' : '' ?>" href="<?= e(url($base . '/assistant')) ?>" title="دستیار" aria-label="دستیار" data-nav-key="assistant"<?= $active === 'assistant' ? ' aria-current="page"' : '' ?>><?= hi('message-square-text') ?><span class="rail-label">دستیار</span></a>
            <div class="rail-spacer"></div>
            <?php foreach ($rail as [$key, $label, $href, $ic]): $on = $isOn($key, $href); ?>
                <a class="rail-btn<?= $on ? ' is-active' : '' ?>" href="<?= e(url($href)) ?>"<?= $spa($href) ?> title="<?= e($label) ?>" aria-label="<?= e($label) ?>" data-nav-key="<?= e($key) ?>"<?= $on ? ' aria-current="page"' : '' ?>><?= hi($ic) ?><span class="rail-label"><?= e($label) ?></span><?php if ($key === 'alerts' && $alertCount > 0): ?><span class="rail-dot" title="هشدار فعال"></span><?php endif; ?><?php if ($key === 'verifications' && $pendingDocs > 0): ?><span class="rail-dot" title="مدرک در انتظار بررسی"></span><?php endif; ?></a>
            <?php endforeach; ?>
            <a class="rail-btn" href="<?= e(url('/live')) ?>" target="_blank" rel="noopener" title="آمار زنده" aria-label="آمار زنده"><?= hi('globe') ?><span class="rail-label">آمار زنده</span></a>
            <div class="rail-spacer"></div>
<?php if (!$viewer): ?>
            <a class="rail-btn<?= $active === 'settings' ? ' is-active' : '' ?>" href="<?= e(url('/admin/settings')) ?>" title="تنظیمات" aria-label="تنظیمات" data-nav-key="settings"<?= $active === 'settings' ? ' aria-current="page"' : '' ?>><?= hi('settings') ?><span class="rail-label">تنظیمات</span></a>
            <?php endif; ?>
            <button class="rail-me" type="button" data-open-modal="account-sheet" title="<?= e($user['name'] ?: 'اپراتور') ?>" aria-label="حساب"><span class="rail-avatar"><?= e(initial($user['name'])) ?></span><span class="rail-label rail-who"><b><?= e($user['name'] ?: 'اپراتور') ?></b><small<?= $viewer ? '' : ' dir="ltr"' ?>><?= e($viewer ? $jobLabel : (string) ($user['email'] ?? '')) ?></small></span></button>
        </nav>
        <div class="main">
            <header class="header">
                <div class="header-start">
                    <button class="btn icon show-m" type="button" data-open-modal="more-sheet" aria-label="منو"><?= hi('menu') ?></button>
                    <h1 data-head-title><?= e($title ?? $shellName) ?></h1>
                </div>
                <button class="search-trigger" type="button" data-open-modal="search-sheet" aria-label="جست‌وجوی بخش‌ها"><?= hi('search', 'sm') ?><span class="txt">جست‌وجو</span></button>
                <div class="header-end">
                    <button class="btn icon theme-btn" type="button" data-theme-toggle aria-label="حالت روشن و تیره" title="حالت روشن و تیره"><span class="when-light"><?= hi('moon') ?></span><span class="when-dark"><?= hi('sun') ?></span></button>
                    <a class="btn icon" href="<?= e(url($base . '/alerts')) ?>" aria-label="هشدارها"><?= hi('bell') ?><span class="n-badge<?= $alertCount > 0 ? '' : ' hidden' ?>"><?= e(fa_digits((string) $alertCount)) ?></span></a>
                </div>
            </header>
            <main class="content page-root" id="main" data-shell="admin" tabindex="-1">
                <?= \App\Core\View::adminFrame($content, ['active' => $active, 'fullBleed' => $fullBleed ?? false, 'readOnly' => $readOnly ?? false]) ?>
            </main>
        </div>
    </div>
</div>

<nav class="bottom-nav" aria-label="ناوبری">
    <a class="bn-item<?= $active === 'dashboard' ? ' is-active' : '' ?>" href="<?= e(url($base)) ?>" data-nav-key="dashboard" aria-label="نمای کلی"><?= hi('house') ?><span>نمای کلی</span></a>
    <a class="bn-item<?= $active === 'map' ? ' is-active' : '' ?>" href="<?= e(url($base . '/map')) ?>" data-nav-key="map" aria-label="نقشه"><?= hi('ti-map-2') ?><span>نقشه</span></a>
    <a class="bn-item<?= $active === 'simulator' ? ' is-active' : '' ?>" href="<?= e(url($base . '/simulator')) ?>" data-nav-key="simulator" aria-label="شبیه‌ساز"><?= hi('ti-adjustments-horizontal') ?><span>شبیه‌ساز</span></a>
    <a class="bn-item<?= $active === 'alerts' ? ' is-active' : '' ?>" href="<?= e(url($base . '/alerts')) ?>" data-nav-key="alerts" aria-label="هشدارها"><?= hi('circle-alert') ?><span>هشدارها</span></a>
    <button class="bn-item" type="button" data-open-modal="more-sheet" aria-label="بیشتر"><?= hi('menu') ?><span>بیشتر</span></button>
</nav>

<dialog class="modal drawer-modal" id="more-sheet" aria-label="منو">
    <div class="modal-head"><img class="drawer-logo" src="<?= e(asset('icons/logo.svg')) ?>" alt="" width="32" height="32"><h3 class="drawer-word"><?= partial('wordmark') ?></h3><button class="btn icon" type="button" data-close-modal aria-label="بستن"><?= hi('x') ?></button></div>
    <div class="modal-body">
        <nav class="list">
            <?php foreach ($more as [$key, $label, $href, $ic]): ?>
                <a class="nav-item<?= $isOn($key, $href) ? ' active' : '' ?>" href="<?= e(url($href)) ?>"<?= $spa($href) ?> data-close-modal style="height: 48px"><?= hi($ic) ?><span><?= e($label) ?></span></a>
            <?php endforeach; ?>
            <a class="nav-item" href="<?= e(url('/live')) ?>" target="_blank" rel="noopener" style="height: 48px"><?= hi('globe') ?><span>آمار زنده</span></a>
            <button class="nav-item" type="button" data-theme-toggle style="height: 48px"><?= hi('moon') ?><span>حالت روشن و تیره</span></button>
        </nav>
    </div>
</dialog>

<dialog class="modal search-modal" id="search-sheet" aria-label="جست‌وجوی بخش‌ها" data-search>
    <div class="sheet-grip"></div>
    <div class="search-input"><?= hi('search') ?><input type="search" placeholder="اسم بخش را بنویس…" aria-label="اسم بخش" data-search-input autocomplete="off"><button class="btn icon" type="button" data-close-modal aria-label="بستن"><?= hi('x') ?></button></div>
    <div class="search-results">
        <div class="sr-group">بخش‌های <?= e($shellName) ?></div>
        <?php foreach ($more as [$key, $label, $href]): ?>
            <a class="sr-item" href="<?= e(url($href)) ?>"<?= $spa($href) ?> data-search-item="<?= e($label) ?>" data-close-modal><span><?= e($label) ?></span></a>
        <?php endforeach; ?>
        <div class="empty hidden" data-search-empty>بخشی با این نام پیدا نشد</div>
    </div>
</dialog>

<dialog class="modal sheet-modal" id="account-sheet" aria-label="حساب">
    <div class="sheet-grip"></div>
    <div class="modal-head"><h3><?= e($user['name'] ?: 'اپراتور') ?></h3><button class="btn icon" type="button" data-close-modal aria-label="بستن"><?= hi('x') ?></button></div>
    <div class="modal-body">
        <p class="small text-2 ltr"><?= e($user['email']) ?></p>
        <?php if ($viewer): $ss = \App\Services\Subscription::status($user); ?>
            <p class="small"><b><?= e($jobLabel) ?></b> · <?= e(match ($ss['kind']) { 'sub' => 'اشتراک فعال تا ' . jdate('long', $ss['ends']), 'trial' => fa_number($ss['daysLeft']) . ' روز از دورهٔ رایگان باقی مانده است', default => 'اشتراک فعالی ندارید' }) ?></p>
        <?php endif; ?>
        <p class="small muted">نسخهٔ <span class="num"><?= e(fa_digits(\App\Core\App::version())) ?></span>. دما و کیفیت هوا زنده از Open-Meteo، بار برق هر استان برآوردی بر پایهٔ پیک شبکهٔ سراسری (igmc.ir)، جمعیت از Wikidata؛ شمارنده‌ها و نظرسنجی دادهٔ واقعی پایگاه داده‌اند.</p>
    </div>
    <div class="modal-foot">
        <?php if ($viewer): ?>
            <a class="btn ghost" href="<?= e(url('/panel/subscribe')) ?>" data-close-modal><?= hi('star', 'sm') ?>اشتراک من</a>
        <?php else: ?>
            <a class="btn ghost" href="<?= e(url('/')) ?>" data-no-spa><?= hi('house', 'sm') ?>پنل کاربر</a>
        <?php endif; ?>
        <form method="post" action="<?= e(url('/logout')) ?>"><?= csrf_field() ?><button class="btn" type="submit"><?= hi('log-out', 'sm') ?>خروج</button></form>
    </div>
</dialog>
</body>
</html>
