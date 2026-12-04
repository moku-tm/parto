<div class="my-course-card empty-card support-card<?= !empty($class) ? ' ' . e($class) : '' ?>" data-support data-slug="<?= e($b['slug']) ?>" data-today="<?= e((string) $b['today']) ?>" data-mine="<?= $b['mine'] ? '1' : '0' ?>" data-alert="<?= e((string) ($b['alert']['id'] ?? '')) ?>">
    <div class="course-meta">
        <button class="course-icon support-btn<?= $b['mine'] ? ' is-done' : '' ?><?= $b['alert'] ? '' : ' is-calm' ?>" type="button" data-support-btn aria-pressed="<?= $b['mine'] ? 'true' : 'false' ?>" aria-label="من همراهم"<?= $b['alert'] ? '' : ' disabled' ?>><?= hi('ti-heart-handshake') ?></button>
        <span class="support-count"><span class="roll num" data-roll><?= e(fa_digits($b['today'])) ?></span> <span data-f="supportUnit"><?= $b['today'] > 0 ? 'نفر امروز همراه شده‌اند' : 'امروز هنوز کسی همراه نشده است' ?></span></span>
    </div>
    <h3 data-f="supportState"><?= !$b['alert'] ? 'هشدار فعالی نیست؛ شبکه در وضعیت عادی است' : ($b['mine'] ? 'همراهی شما ثبت شد. ممنونیم' : ($b['today'] > 0 ? 'اعلام کنید امروز مصرفتان را کم می‌کنید' : 'اولین همراه امروز باشید')) ?></h3>
    <p class="support-for small<?= $b['alert'] ? '' : ' hide' ?>" data-f="supportFor"><?= $b['alert'] ? 'برای هشدار «' . e($b['alert']['title']) . '»' : '' ?></p>
    <button class="btn sm ghost impact-open" type="button" data-impact-open<?= $b['mine'] ? '' : ' hidden' ?>><?= hi('star', 'sm') ?>کارت اثر من</button>
</div>
