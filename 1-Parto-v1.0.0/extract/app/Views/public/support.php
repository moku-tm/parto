<div class="page sp" data-mod="support">
<?php if (!$c || !$b): ?>
    <section class="sp-stage">
        <div class="sp-orb is-off"><span class="sp-btn is-calm"><?= hi('ti-heart-handshake') ?></span></div>
        <h2 class="sp-state">هنوز استانی ثبت نشده است</h2>
        <p class="sp-for">پس از وارد کردن کلید سرویس نشان، دکمهٔ همراهی اینجا فعال می‌شود.</p>
    </section>
<?php else: ?>
    <section class="sp-stage" data-support data-slug="<?= e($b['slug']) ?>" data-today="<?= e((string) $b['today']) ?>" data-mine="<?= $b['mine'] ? '1' : '0' ?>" data-alert="<?= e((string) ($b['alert']['id'] ?? '')) ?>">
        <div class="sp-where" data-level="<?= e((string) $b['level']) ?>"><i></i><span><?= e($c['name']) ?> · برق <?= e($b['skyWord']) ?></span></div>
        <div class="sp-orb">
            <span class="sp-wave"></span><span class="sp-wave"></span><span class="sp-wave"></span>
            <svg class="support-ring" viewBox="0 0 120 120" aria-hidden="true" focusable="false"><circle class="ring-track" cx="60" cy="60" r="56"></circle><circle class="ring-bar" cx="60" cy="60" r="56" pathLength="100" stroke-dasharray="100" stroke-dashoffset="<?= $b['mine'] ? '0' : '100' ?>"></circle></svg>
            <button class="support-btn sp-btn<?= $b['mine'] ? ' is-done' : '' ?><?= $b['alert'] ? '' : ' is-calm' ?>" type="button" data-support-btn aria-pressed="<?= $b['mine'] ? 'true' : 'false' ?>" aria-label="من همراهم"<?= $b['alert'] ? '' : ' disabled' ?>>
                <?= hi('ti-heart-handshake') ?>
                <span class="sp-lbl sp-l-ready">همراهم</span><span class="sp-lbl sp-l-done">همراهی</span><span class="sp-lbl sp-l-calm">عادی</span>
            </button>
        </div>
        <h2 class="sp-state" data-f="supportState"><?= !$b['alert'] ? 'هشدار فعالی نیست؛ شبکه در وضعیت عادی است' : ($b['mine'] ? 'همراهی شما ثبت شد. ممنونیم' : ($b['today'] > 0 ? 'اعلام کنید امروز مصرفتان را کم می‌کنید' : 'اولین همراه امروز باشید')) ?></h2>
        <p class="sp-for<?= $b['alert'] ? '' : ' hide' ?>" data-f="supportFor"><?= $b['alert'] ? 'برای هشدار «' . e($b['alert']['title']) . '»' : '' ?></p>
        <div class="sp-count"><span class="roll num" data-roll><?= e(fa_digits($b['today'])) ?></span><span data-f="supportUnit"><?= $b['today'] > 0 ? 'نفر امروز همراه شده‌اند' : 'امروز هنوز کسی همراه نشده است' ?></span></div>
        <button class="btn sm ghost impact-open" type="button" data-impact-open<?= $b['mine'] ? '' : ' hidden' ?>><?= hi('star', 'sm') ?>کارت اثر من</button>
    </section>

    <dl class="sp-stats">
        <div><dt>کل کشور، امروز</dt><dd class="num" data-province-today data-n="<?= e((string) $provinceToday) ?>"><?= e(fa_number($provinceToday)) ?></dd><span>نفر همراه شده‌اند</span></div>
        <div><dt>بهترین زمان <?= e($c['name']) ?></dt><dd class="num"><?= $b['green'] ? e(fa_hour($b['green']['from'])) . ' تا ' . e(fa_hour($b['green']['to'])) : '—' ?></dd><span>وسایل پرمصرف را برای این ساعت‌ها بگذارید</span></div>
    </dl>

    <details class="sp-how">
        <summary><?= hi('info', 'sm') ?><span>نحوهٔ شمارش</span><?= hi('chevron-down', 'sm sp-chev') ?></summary>
        <p>دکمه فقط زمانی فعال است که برای استان شما یا کل کشور هشدار فعالی وجود داشته باشد. هر نفر برای هر هشدار یک بار شمرده می‌شود. نام، شماره یا ایمیل شما ذخیره نمی‌شود؛ فقط یک شناسهٔ تصادفی رمزشده روی همین دستگاه نگه داشته می‌شود.</p>
        <p><?= e($b['act']) ?></p>
    </details>
<?php endif; ?>
</div>
