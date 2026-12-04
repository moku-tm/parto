<?php

$u = \App\Core\Auth::user();
$tab = $tab ?? '';
try {
    $navAlerts = count(\App\Models\Alert::active());
} catch (\Throwable) {
    $navAlerts = 0;
}
try {
    $navCounties = \App\Models\County::allCached();
} catch (\Throwable) {
    $navCounties = [];
}
$nav = [
    ['home', '/', 'house', 'خانه'],
    ['alerts', '/alerts', 'circle-alert', 'هشدارها'],
    ['support', '/support', 'ti-heart-handshake', 'من همراهم'],
    ['survey', '/survey', 'clipboard-list', 'نظرسنجی'],
    ['bill', '/bill', 'file-text', 'بررسی قبض'],
];
$initial = $u !== null ? mb_substr(trim((string) ($u['name'] ?: $u['email'])), 0, 1) : '';
?>
<!doctype html>
<html lang="fa" dir="rtl" data-rail-key="parto-rail" data-theme-key="parto-theme">
<head><?= partial('head', ['title' => $title ?? '', 'section' => 'public']) ?></head>
<body class="public" data-user="<?= e((string) ($u['id'] ?? 0)) ?>">
<?= partial('toasts') ?>
<div class="app-frame">
    <div class="layout<?= $tab === 'home' ? ' is-home' : '' ?>" data-mod="<?= e($tab) ?>" data-layout>
        <nav class="rail" aria-label="ناوبری اصلی">
            <a class="rail-brand" href="<?= e(url('/')) ?>" aria-label="پرتو" title="پرتو"><img src="<?= e(asset('icons/logo.svg')) ?>" alt="" width="36" height="36"><span class="rail-label rail-word"><?= partial('wordmark') ?></span></a>
            <button class="rail-btn rail-toggle" type="button" data-rail-toggle aria-expanded="false" title="باز کردن منو" aria-label="باز کردن منو"><?= hi('chevron-left') ?><span class="rail-label" data-rail-toggle-label>باز کردن منو</span></button>
            <a class="rail-btn<?= $tab === 'assistant' ? ' is-active' : '' ?>" href="<?= e(url('/assistant')) ?>" title="دستیار" aria-label="دستیار" data-nav-key="assistant"<?= $tab === 'assistant' ? ' aria-current="page"' : '' ?>><?= hi('message-square-text') ?><span class="rail-label">دستیار</span></a>
            <div class="rail-spacer"></div>
            <?php foreach ($nav as [$key, $href, $ic, $label]): ?>
                <a class="rail-btn<?= $tab === $key ? ' is-active' : '' ?>" href="<?= e(url($href)) ?>" title="<?= e($label) ?>" aria-label="<?= e($label) ?>" data-nav-key="<?= e($key) ?>"<?= $tab === $key ? ' aria-current="page"' : '' ?>><?= hi($ic) ?><span class="rail-label"><?= e($label) ?></span><?php if ($key === 'alerts' && $navAlerts > 0): ?><span class="rail-dot" title="هشدار فعال"></span><?php endif; ?></a>
            <?php endforeach; ?>
            <?php if (\App\Services\Subscription::isStaff($u)): ?>
                <div class="rail-spacer"></div>
                <a class="rail-btn" href="<?= e(url('/panel')) ?>" title="پنل تخصصی" aria-label="پنل تخصصی" data-no-spa><?= hi('gauge') ?><span class="rail-label">پنل تخصصی</span></a>
                <a class="rail-btn<?= $tab === 'subscribe' ? ' is-active' : '' ?>" href="<?= e(url('/panel/subscribe')) ?>" title="اشتراک من" aria-label="اشتراک من"><?= hi('star') ?><span class="rail-label">اشتراک من</span></a>
                <a class="rail-btn<?= $tab === 'verify' ? ' is-active' : '' ?>" href="<?= e(url('/panel/verify')) ?>" title="مدارک شناسایی" aria-label="مدارک شناسایی"><?= hi('file-text') ?><span class="rail-label">مدارک شناسایی</span><?php if (\App\Services\Verification::due($u)): ?><span class="rail-dot" title="مدرک لازم است"></span><?php endif; ?></a>
            <?php endif; ?>
            <div class="rail-spacer"></div>
            <button class="rail-btn theme-btn" type="button" data-theme-toggle title="حالت روشن و تیره" aria-label="تغییر حالت روشن و تیره"><span class="when-light"><?= hi('moon') ?></span><span class="when-dark"><?= hi('sun') ?></span><span class="rail-label">حالت روشن و تیره</span></button>
            <?php if ($u === null): ?>
                <a class="rail-me" href="<?= e(url('/login')) ?>" title="ورود" aria-label="ورود"><span class="rail-avatar"><?= hi('user') ?></span><span class="rail-label rail-who"><b>ورود</b><small>یا ساختن حساب</small></span></a>
            <?php elseif (($u['role'] ?? '') === 'admin'): ?>
                <a class="rail-me" href="<?= e(url('/admin')) ?>" title="اتاق فرمان" aria-label="اتاق فرمان" data-no-spa><span class="rail-avatar"><?= e($initial) ?></span><span class="rail-label rail-who"><b><?= e((string) ($u['name'] ?: 'اتاق فرمان')) ?></b><small dir="ltr"><?= e((string) $u['email']) ?></small></span></a>
            <?php else: ?>
                <button class="rail-me" type="button" data-open-modal="account-sheet" title="حساب" aria-label="حساب"><span class="rail-avatar"><?= e($initial) ?></span><span class="rail-label rail-who"><b><?= e((string) ($u['name'] ?: 'حساب من')) ?></b><small dir="ltr"><?= e((string) $u['email']) ?></small></span></button>
            <?php endif; ?>
        </nav>
        <div class="main">
            <header class="header">
                <div class="header-start">
                    <button class="btn icon show-m" type="button" data-open-modal="more-sheet" aria-label="منو"><?= hi('menu') ?></button>
                    <h1 data-head-title><?= e($title ?? '') ?></h1>
                </div>
                <button class="search-trigger" type="button" data-open-modal="search-sheet" aria-label="جست‌وجوی استان"><?= hi('search', 'sm') ?><span class="txt">جست‌وجوی استان</span></button>
                <div class="header-end">
                    <a class="btn icon" href="<?= e(url('/alerts')) ?>" aria-label="هشدارها"><?= hi('bell') ?><span class="n-badge<?= $navAlerts > 0 ? '' : ' hidden' ?>"><?= e(fa_digits($navAlerts > 99 ? '99+' : (string) $navAlerts)) ?></span></a>
                </div>
            </header>
            <main class="content page-root" id="main" data-shell="public" tabindex="-1">
                <?= $content ?>
            </main>
        </div>
    </div>
</div>

<nav class="bottom-nav" aria-label="ناوبری">
    <a class="bn-item<?= $tab === 'home' ? ' is-active' : '' ?>" href="<?= e(url('/')) ?>" data-nav-key="home" aria-label="خانه"><?= hi('house') ?><span>خانه</span></a>
    <a class="bn-item<?= $tab === 'alerts' ? ' is-active' : '' ?>" href="<?= e(url('/alerts')) ?>" data-nav-key="alerts" aria-label="هشدارها"><?= hi('circle-alert') ?><span>هشدارها</span></a>
    <a class="bn-item<?= $tab === 'assistant' ? ' is-active' : '' ?>" href="<?= e(url('/assistant')) ?>" data-nav-key="assistant" aria-label="دستیار"><?= hi('message-square-text') ?><span>دستیار</span></a>
    <a class="bn-item<?= $tab === 'support' ? ' is-active' : '' ?>" href="<?= e(url('/support')) ?>" data-nav-key="support" aria-label="من همراهم"><?= hi('ti-heart-handshake') ?><span>من همراهم</span></a>
    <button class="bn-item" type="button" data-open-modal="more-sheet" aria-label="بیشتر"><?= hi('menu') ?><span>بیشتر</span></button>
</nav>
<button class="fab<?= $tab === 'assistant' ? ' hidden' : '' ?>" type="button" aria-label="دسترسی سریع" data-fab><?= hi('plus') ?></button>
<div class="quick-menu hidden" data-quick-menu>
    <a class="btn" href="<?= e(url('/assistant')) ?>"><?= hi('sparkles') ?>پرسش از دستیار</a>
    <a class="btn" href="<?= e(url('/support')) ?>"><?= hi('ti-heart-handshake') ?>من همراهم</a>
    <button class="btn" type="button" data-open-modal="search-sheet"><?= hi('search') ?>انتخاب استان</button>
    <a class="btn" href="<?= e(url('/survey')) ?>"><?= hi('clipboard-list') ?>شرکت در نظرسنجی</a>
</div>

<dialog class="modal drawer-modal" id="more-sheet" aria-label="منو">
    <div class="modal-head"><img class="drawer-logo" src="<?= e(asset('icons/logo.svg')) ?>" alt="" width="32" height="32"><h3 class="drawer-word"><?= partial('wordmark') ?></h3><button class="btn icon" type="button" data-close-modal aria-label="بستن"><?= hi('x') ?></button></div>
    <div class="modal-body">
        <div class="loc-row">
            <?= hi('pin') ?>
            <span class="grow"><span class="small muted">موقعیت من</span><b data-loc-label>…</b></span>
            <button class="btn sm ghost" type="button" data-locate-again><?= hi('target', 'sm') ?>پیدا کردن دوباره</button>
        </div>
        <nav class="list">
            <?php foreach (array_merge([['assistant', '/assistant', 'message-square-text', 'دستیار']], $nav) as [$key, $href, $ic, $label]): ?>
                <a class="nav-item<?= $tab === $key ? ' active' : '' ?>" href="<?= e(url($href)) ?>" data-close-modal style="height: 48px"><?= hi($ic) ?><span><?= e($label) ?></span></a>
            <?php endforeach; ?>
            <button class="nav-item" type="button" data-theme-toggle style="height: 48px"><?= hi('moon') ?><span>حالت روشن و تیره</span></button>
            <?php if ($u === null): ?>
                <a class="nav-item" href="<?= e(url('/login')) ?>" style="height: 48px"><?= hi('user') ?><span>ورود</span></a>
            <?php elseif (($u['role'] ?? '') === 'admin'): ?>
                <a class="nav-item" href="<?= e(url('/admin')) ?>" data-no-spa style="height: 48px"><?= hi('gauge') ?><span>اتاق فرمان</span></a>
            <?php elseif (\App\Services\Subscription::isStaff($u)): ?>
                <a class="nav-item" href="<?= e(url('/panel')) ?>" data-no-spa style="height: 48px"><?= hi('gauge') ?><span>پنل تخصصی</span></a>
                <a class="nav-item<?= $tab === 'subscribe' ? ' active' : '' ?>" href="<?= e(url('/panel/subscribe')) ?>" data-close-modal style="height: 48px"><?= hi('star') ?><span>اشتراک من</span></a>
                <a class="nav-item<?= $tab === 'verify' ? ' active' : '' ?>" href="<?= e(url('/panel/verify')) ?>" data-close-modal style="height: 48px"><?= hi('file-text') ?><span>مدارک شناسایی</span></a>
                <button class="nav-item" type="button" data-open-modal="account-sheet" style="height: 48px"><?= hi('user') ?><span>حساب و خروج</span></button>
            <?php else: ?>
                <button class="nav-item" type="button" data-open-modal="account-sheet" style="height: 48px"><?= hi('user') ?><span>حساب و خروج</span></button>
            <?php endif; ?>
        </nav>
    </div>
</dialog>

<dialog class="modal search-modal" id="search-sheet" aria-label="جست‌وجوی استان" data-search>
    <div class="sheet-grip"></div>
    <div class="search-input"><?= hi('search') ?><input type="search" placeholder="نام استان را بنویس…" aria-label="نام استان" data-search-input autocomplete="off"><button class="btn icon" type="button" data-close-modal aria-label="بستن"><?= hi('x') ?></button></div>
    <div class="search-results">
        <div class="sr-group">استان‌ها</div>
        <?php foreach ($navCounties as $c): ?>
            <a class="sr-item" href="<?= e(url('/?c=' . $c['slug'])) ?>" data-search-item="<?= e($c['name_fa']) ?>" data-close-modal><span><?= e($c['name_fa']) ?></span><span class="s">وضعیت برق، گاز، دما و هوا</span></a>
        <?php endforeach; ?>
        <div class="empty hidden" data-search-empty>استانی با این نام پیدا نشد</div>
    </div>
</dialog>

<dialog class="modal sheet-modal loc-ask" id="loc-ask" aria-labelledby="loc-ask-title">
    <div class="sheet-grip"></div>
    <div class="modal-head"><h3 id="loc-ask-title">موقعیتت را پیدا کنیم؟</h3><button class="btn icon" type="button" data-loc-ask="no" aria-label="بستن"><?= hi('x') ?></button></div>
    <div class="modal-body">
        <div class="loc-ask-mark"><?= hi('pin') ?></div>
        <p>برای اینکه وضعیت برق، گاز، دما و هوای همان جایی را که هستی ببینی، مرورگر اجازهٔ موقعیت مکانی را از تو می‌پرسد.</p>
        <ul class="loc-ask-list">
            <li><?= hi('circle-check', 'sm') ?><span>الزامی نیست؛ اگر نخواهی، استانت از روی IP حدس زده می‌شود و هر وقت خواستی از منو عوضش می‌کنی.</span></li>
            <li><?= hi('circle-check', 'sm') ?><span>در مرورگرت فقط نام استان و شهر می‌ماند. اگر وارد حساب شده باشی، مختصات تقریبی هم کنار حسابت ذخیره می‌شود.</span></li>
            <li><?= hi('circle-check', 'sm') ?><span>بعداً هم می‌توانی اجازه را از تنظیمات مرورگر لغو کنی.</span></li>
        </ul>
    </div>
    <div class="modal-foot">
        <button class="btn ghost" type="button" data-loc-ask="no">نه، ممنون</button>
        <button class="btn" type="button" data-loc-ask="yes"><?= hi('target', 'sm') ?>ادامه</button>
    </div>
</dialog>

<?php if ($u !== null && ($u['role'] ?? '') !== 'admin'): ?>
<dialog class="modal sheet-modal" id="account-sheet" aria-label="حساب">
    <div class="sheet-grip"></div>
    <div class="modal-head"><h3><?= e((string) ($u['name'] ?: $u['email'])) ?></h3><button class="btn icon" type="button" data-close-modal aria-label="بستن"><?= hi('x') ?></button></div>
    <?php $isStaff = \App\Services\Subscription::isStaff($u); $subState = \App\Services\Subscription::status($u); ?>
    <div class="modal-body account-sub">
        <span class="small muted"><?= e(\App\Services\Subscription::jobLabel($u['job'] ?? null)) ?></span>
        <?php if ($isStaff): ?>
        <b><?= e(match ($subState['kind']) {
            'sub'   => 'اشتراک فعال تا ' . jdate('long', $subState['ends']),
            'trial' => fa_number($subState['daysLeft']) . ' روز از دورهٔ رایگان باقی مانده است',
            default => 'اشتراک فعالی ندارید',
        }) ?></b>
        <?php $ds = $u['doc_status'] ?? 'none'; ?>
        <a class="account-doc" href="<?= e(url('/panel/verify')) ?>" data-close-modal><span class="dot <?= e(['approved' => 'ok', 'pending' => 'warn', 'rejected' => 'err', 'none' => 'err'][$ds] ?? 'err') ?>"></span>مدارک شناسایی: <?= e(\App\Services\Verification::LABELS[$ds] ?? '') ?></a>
        <?php endif; ?>
    </div>
    <div class="modal-foot">
        <?php if ($isStaff): ?>
        <a class="btn ghost" href="<?= e(url('/panel')) ?>" data-no-spa><?= hi('gauge', 'sm') ?>پنل تخصصی</a>
        <a class="btn" href="<?= e(url('/panel/subscribe')) ?>" data-close-modal><?= hi('star', 'sm') ?><?= $subState['kind'] === 'sub' ? 'تمدید اشتراک' : 'خرید اشتراک' ?></a>
        <?php endif; ?>
        <form method="post" action="<?= e(url('/logout')) ?>"><?= csrf_field() ?><button class="btn ghost" type="submit"><?= hi('log-out', 'sm') ?>خروج</button></form>
    </div>
</dialog>
<?php endif; ?>
</body>
</html>
