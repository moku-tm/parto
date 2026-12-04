<?php
$kind = $status['kind'];
$ends = $status['ends'] ? jdate('long', $status['ends']) : '';
$hero = match ($kind) {
    'sub'     => ['اشتراک شما فعال است', 'تا ' . $ends . '، ' . fa_number($status['daysLeft']) . ' روز دیگر. با خرید دوباره، روزها به همین تاریخ اضافه می‌شود.', 'circle-check', 'is-ok'],
    'trial'   => [fa_number($status['daysLeft']) . ' روز از دورهٔ رایگان باقی مانده است', 'دورهٔ رایگان تا ' . $ends . ' است. برای ادامهٔ بی‌وقفه، از همین حالا اشتراک بگیرید.', 'hourglass', 'is-trial'],
    'admin'   => ['حساب مدیر', 'مدیران به اشتراک نیاز ندارند. پلن‌ها را از اتاق فرمان تغییر دهید.', 'gauge', 'is-ok'],
    default   => ['دورهٔ رایگان شما تمام شده است', 'برای دیدن نقشه، داده‌ها، کیفیت هوا، شبیه‌ساز و گزارش‌های پنل تخصصی، یکی از اشتراک‌ها را فعال کنید. صفحه‌های شهروندی و دستیار همچنان رایگان است.', 'circle-alert', 'is-off'],
};
$statusWord = ['paid' => ['پرداخت‌شده', 'ok'], 'pending' => ['ناتمام', 'warn'], 'failed' => ['ناموفق', 'err']];
?>
<div class="<?= empty($inPanel) ? 'page narrow ' : '' ?>sub-page" data-mod="subscribe">
    <section class="sub-hero <?= e($hero[3]) ?>">
        <span class="sub-hero-ic"><?= hi($hero[2]) ?></span>
        <div>
            <h2><?= e($hero[0]) ?></h2>
            <p><?= e($hero[1]) ?></p>
            <?php if (in_array($kind, ['sub', 'trial'], true)): ?><a class="btn sm sub-hero-go" href="<?= e(url('/panel')) ?>"><?= hi('gauge', 'sm') ?>رفتن به پنل تخصصی</a><?php endif; ?>
        </div>
    </section>

    <?php if ($plans === []): ?>
        <div class="card sub-empty"><?= hi('clock') ?><p>فعلاً اشتراکی برای خرید تعریف نشده است. کمی بعد دوباره سر بزنید.</p></div>
    <?php else: ?>
        <div class="sub-plans<?= count($plans) === 1 ? ' is-single' : '' ?>">
            <?php foreach ($plans as $pl):
                $featured = (int) $pl['is_featured'] === 1;
                $perDay = (int) round((int) $pl['price'] / max(1, (int) $pl['days']));
            ?>
                <article class="sub-plan<?= $featured ? ' is-featured' : '' ?>">
                    <header>
                        <h3><?= e($pl['title']) ?></h3>
                        <?php if ($featured): ?><span class="sub-tag">پیشنهاد ما</span><?php endif; ?>
                    </header>
                    <?php if ($pl['tagline'] !== ''): ?><p class="sub-tagline"><?= e($pl['tagline']) ?></p><?php endif; ?>
                    <div class="sub-price">
                        <b class="num"><?= e(fa_number((int) $pl['price'])) ?></b>
                        <span>تومان<br><small><?= e(fa_number((int) $pl['days'])) ?> روز</small></span>
                    </div>
                    <p class="sub-perday num">روزی حدود <?= e(fa_number($perDay)) ?> تومان</p>
                    <?php $features = \App\Models\Plan::features($pl); if ($features !== []): ?>
                        <ul class="sub-features">
                            <?php foreach ($features as $f): ?><li><?= hi('check', 'sm') ?><span><?= e($f) ?></span></li><?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                    <?php if ($kind !== 'admin'): ?>
                    <form method="post" action="<?= e(url('/panel/subscribe/' . $pl['id'])) ?>" data-no-spa>
                        <?= csrf_field() ?>
                        <button class="btn block lg<?= $featured ? '' : ' ghost' ?>" type="submit"<?= $ready ? '' : ' disabled' ?>><?= $kind === 'sub' ? 'تمدید اشتراک' : 'پرداخت و فعال‌سازی' ?></button>
                    </form>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
        <p class="sub-trust"><?= hi('circle-check', 'sm') ?><span>پرداخت امن با درگاه زرین‌پال<?= $sandbox ? ' (حالت آزمایشی)' : '' ?>. اطلاعات کارت شما به پرتو نمی‌رسد.</span></p>
        <?php if (!$ready && $kind !== 'admin'): ?><p class="sub-trust is-warn"><?= hi('info', 'sm') ?><span>درگاه پرداخت هنوز راه‌اندازی نشده است.</span></p><?php endif; ?>
    <?php endif; ?>

    <?php if ($payments !== []): ?>
        <section class="card sub-history">
            <h3><?= hi('history') ?>پرداخت‌های شما</h3>
            <ul>
                <?php foreach ($payments as $pay): [$word, $tone] = $statusWord[$pay['status']] ?? [$pay['status'], '']; ?>
                    <li>
                        <span class="grow"><b><?= e($pay['plan_title']) ?></b><small class="muted num"><?= e(jdate('datetime', $pay['created_at'])) ?><?= $pay['ref_id'] ? '، کد پیگیری ' . e(fa_digits((string) $pay['ref_id'])) : '' ?></small></span>
                        <span class="num"><?= e(fa_number((int) $pay['amount'])) ?> تومان</span>
                        <span class="badge <?= e($tone) ?>"><?= e($word) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>
</div>
