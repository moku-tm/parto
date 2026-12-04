<?php

$cards = [
    'visitors' => ['ti-users', 'کاربر و بازدیدکنندهٔ یکتا'],
    'support'  => ['ri-hand-heart-fill', 'همراهی «من همراهم»'],
    'surveys'  => ['ti-checklist', 'پاسخ نظرسنجی'],
];
$a = $live['alert'];
?>
<div class="live<?= empty($embedded) ? '' : ' live-embedded' ?>" data-live data-url="<?= e(url('/api/live')) ?>">
    <header class="live-head">
        <?php if (empty($embedded)): ?>
        <a class="live-brand" href="<?= e(url('/')) ?>" data-no-spa>
            <span class="brand-mark"><?= icon('ti-bolt', 'icon-sm') ?></span>
            <span class="live-word"><?= partial('wordmark') ?></span>
        </a>
        <?php endif; ?>
        <div class="live-title">
            <h1>آمار زنده</h1>
            <p>مردمی که همین حالا با پرتو همراه‌اند</p>
        </div>
        <div class="live-meta">
            <span class="live-dot" aria-hidden="true"></span>
            <span class="live-updated">
                <b data-l="updated.jalali"><?= e($live['updated']['jalali']) ?></b>
                <small data-l="updated.miladi"><?= e($live['updated']['miladi']) ?></small>
            </span>
            <?php if (empty($embedded)): ?><?= partial('theme-toggle') ?><?php endif; ?>
        </div>
    </header>

    <section class="live-cards" aria-label="پیشرفت به سمت هدف">
        <?php foreach ($cards as $key => [$ic, $label]): $c = $live['cards'][$key]; ?>
            <article class="card live-card" data-card="<?= e($key) ?>">
                <div class="live-card-head"><span class="live-ic"><?= icon($ic) ?></span><span><?= e($label) ?></span></div>
                <div class="live-num num" data-count-live="<?= (int) $c['value'] ?>"><?= e(fa_number($c['value'])) ?></div>
                <div class="live-goal num">از هدف <b data-l="goal"><?= e(fa_number($c['goal'])) ?></b> <span class="live-pct" data-l="pct"><?= e(fa_digits($c['pct'])) ?>٪</span></div>
                <div class="live-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int) $c['pct'] ?>"><i style="width:<?= (int) $c['pct'] ?>%"></i></div>
                <p class="live-sub num" data-l="sub">
                    <?php if ($key === 'visitors'): ?>
                        امروز <?= e(fa_number($c['today'])) ?> نفر، <?= e(fa_number($c['accounts'])) ?> حساب ثبت‌شده
                    <?php else: ?>
                        امروز <?= e(fa_number($c['today'])) ?>
                    <?php endif; ?>
                </p>
            </article>
        <?php endforeach; ?>
    </section>

    <section class="live-row live-row-2">
        <article class="card live-alert<?= $a ? '' : ' is-calm' ?>" data-level="<?= e($a['level'] ?? 'green') ?>" data-l="alertBox">
            <div class="live-card-head"><span class="live-ic"><?= icon('ti-alert-triangle') ?></span><span>هشدار فعال</span></div>
            <div class="live-alert-body<?= $a ? '' : ' hide' ?>" data-l="alertOn">
                <div class="live-alert-text">
                    <span class="chip" data-level="<?= e($a['level'] ?? 'green') ?>" data-l="alertLevel"><?= e($a['levelLabel'] ?? '') ?></span>
                    <b class="live-alert-title" data-l="alertTitle"><?= e($a['title'] ?? '') ?></b>
                    <small class="muted" data-l="alertWhere"><?= e(($a['where'] ?? '') . (!empty($a['until']) ? '، تا ' . $a['until'] : '')) ?></small>
                </div>
                <div class="live-alert-num num"><span data-count-live="<?= (int) ($a['clicks'] ?? 0) ?>" data-l="alertClicks"><?= e(fa_number($a['clicks'] ?? 0)) ?></span><small>همراه</small></div>
            </div>
            <p class="live-calm<?= $a ? ' hide' : '' ?>" data-l="alertOff">الان هشدار فعالی نیست؛ شبکه آرومه.</p>
        </article>
        <article class="card live-saving">
            <div class="live-card-head"><span class="live-ic"><?= icon('ti-leaf') ?></span><span>صرفه‌جویی همراهان</span><span class="chip chip-src">برآورد</span></div>
            <div class="live-saving-num num" data-l="saving"><?= e($live['saving']['value']) ?><small><?= e($live['saving']['unit']) ?></small></div>
            <p class="live-sub">برآورد: <span class="num" data-l="savingPeople"><?= e(fa_number($live['saving']['people'])) ?></span> همراه × سهم خانگی ۳۳٪ × کاهش ۲۰٪ مصرف</p>
        </article>

    </section>

    <section class="live-row live-row-3">
        <article class="card live-chart-card">
            <div class="live-card-head"><span class="live-ic"><?= icon('ti-chart-bar') ?></span><span>فعالیت ۲۴ ساعت گذشته، ساعت به ساعت</span>
                <span class="live-legend">
                    <span><i class="lg-views"></i>بازدید</span>
                    <span><i class="lg-support"></i>من همراهم</span>
                    <span><i class="lg-surveys"></i>نظرسنجی</span>
                </span>
            </div>
            <div class="live-chart" data-l="chart" role="img" aria-label="نمودار میله‌ای بازدید، همراهی و نظرسنجی در ۲۴ ساعت گذشته"></div>
        </article>
        <article class="card live-top">
            <div class="live-card-head"><span class="live-ic"><?= icon('ti-map-pin') ?></span><span>پنج استان پیشتاز در همراهی</span></div>
            <ol class="live-top-list" data-l="counties">
                <?php foreach ($live['counties'] as $i => $row): ?>
                    <li><span class="live-rank num"><?= e(fa_digits($i + 1)) ?></span><span class="grow"><?= e($row['name']) ?></span><b class="num"><?= e(fa_number($row['n'])) ?></b></li>
                <?php endforeach; ?>
            </ol>
            <p class="live-calm<?= $live['counties'] ? ' hide' : '' ?>" data-l="countiesEmpty">هنوز همراهی ثبت نشده.</p>
        </article>

    </section>
</div>
<script type="application/json" id="live-data"><?= json_encode($live, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
