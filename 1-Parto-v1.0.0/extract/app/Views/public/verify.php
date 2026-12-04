<?php
use App\Services\Subscription;
use App\Services\Verification;

$st = $u['doc_status'] ?? 'none';
$deadline = Verification::deadline($u);
$hero = match (true) {
    $st === 'approved' => ['مدارک شما تأیید شده است', 'حساب ' . Subscription::jobLabel($u['job'] ?? null) . ' شما فعال است و پنل تخصصی با اشتراک در دسترس است.', 'circle-check', 'is-ok'],
    $st === 'pending'  => ['مدارک شما در حال بررسی است', 'تا بررسی مدیر سامانه، حساب شما فعال می‌ماند. نتیجه همین‌جا نمایش داده می‌شود.', 'hourglass', 'is-trial'],
    $locked            => ['حساب شما غیرفعال شده است', 'مهلت ۲۴ ساعتهٔ ارسال مدارک گذشته است. با فرستادن مدرک، حساب دوباره فعال می‌شود.', 'circle-x', 'is-off'],
    $st === 'rejected' => ['مدرک شما تأیید نشد', 'تا ' . fa_number($hoursLeft) . ' ساعت دیگر مدرک درست را بفرستید؛ در غیر این صورت حساب غیرفعال می‌شود.', 'circle-alert', 'is-off'],
    default            => ['مدارک شناسایی را بفرستید', 'برای نقش ' . Subscription::jobLabel($u['job'] ?? null) . '، تا ' . fa_number($hoursLeft) . ' ساعت دیگر مدرک شناسایی را بفرستید؛ در غیر این صورت حساب غیرفعال می‌شود.', 'clock', 'is-trial'],
};
$canUpload = $st !== 'approved';
?>
<div class="<?= empty($inPanel) ? 'page narrow ' : '' ?>sub-page verify-page" data-mod="verify">
    <section class="sub-hero <?= e($hero[3]) ?>">
        <span class="sub-hero-ic"><?= hi($hero[2]) ?></span>
        <div>
            <h2><?= e($hero[0]) ?></h2>
            <p><?= e($hero[1]) ?></p>
            <?php if ($st === 'rejected' && !empty($u['doc_note'])): ?><p class="verify-note">علت: <?= e($u['doc_note']) ?></p><?php endif; ?>
        </div>
    </section>

    <?php if (in_array($st, ['none', 'rejected'], true) && !$locked && $deadline): ?>
        <div class="verify-clock" role="timer">
            <span>مهلت ارسال</span>
            <b class="num"><?= e(jdate('datetime', $deadline)) ?></b>
            <div class="verify-bar"><i style="width: <?= (int) round(100 * $hoursLeft / Verification::HOURS) ?>%"></i></div>
        </div>
    <?php endif; ?>

    <?php if ($canUpload): ?>
        <form class="card verify-form" method="post" action="<?= e(url('/panel/verify')) ?>" enctype="multipart/form-data" data-no-spa>
            <?= csrf_field() ?>
            <h3><?= $st === 'pending' ? 'جایگزینی مدرک' : 'ارسال مدرک' ?></h3>
            <fieldset class="role-pick mt-16">
                <legend>نوع مدرک</legend>
                <div class="role-grid">
                    <?php $old = (string) ($u['doc_type'] ?? 'national_card'); foreach (Verification::TYPES as $k => $label): ?>
                        <label class="role-opt">
                            <input type="radio" name="doc_type" value="<?= e($k) ?>"<?= $k === $old ? ' checked' : '' ?> required>
                            <span class="role-card"><?= hi('file-text', 'sm') ?><span><?= e($label) ?></span></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>
            <label class="verify-drop mt-16" data-file-pick>
                <input class="sr-only" type="file" name="doc" accept="image/jpeg,image/png,image/webp,application/pdf" required>
                <span class="verify-drop-ic"><?= hi('plus') ?></span>
                <span class="verify-drop-txt"><b data-file-name dir="auto">فایل مدرک را انتخاب کنید</b><small>عکس یا PDF، حداکثر ۵ مگابایت</small></span>
            </label>
            <button class="btn block lg mt-16" type="submit"><?= hi('send', 'sm') ?>ارسال برای بررسی</button>
            <p class="verify-privacy"><?= hi('info', 'sm') ?><span>مدرک فقط برای مدیر سامانه نمایش داده می‌شود و در هیچ بخش عمومی منتشر نمی‌شود.</span></p>
        </form>
    <?php endif; ?>

    <div class="verify-links">
        <?php if (!$locked): ?>
            <a class="btn ghost" href="<?= e(url('/panel')) ?>"><?= hi('gauge', 'sm') ?>پنل تخصصی</a>
            <a class="btn ghost" href="<?= e(url('/panel/subscribe')) ?>"><?= hi('star', 'sm') ?>اشتراک من</a>
        <?php endif; ?>
        <form method="post" action="<?= e(url('/logout')) ?>"><?= csrf_field() ?><button class="btn ghost" type="submit"><?= hi('log-out', 'sm') ?>خروج</button></form>
    </div>
</div>
