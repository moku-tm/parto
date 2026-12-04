<?php
$grid = $report['grid'];
$people = $report['people'];
$at = (int) $report['generated'];
$both = fn ($ts) => jdate('datetime', $ts) . ' / ' . miladi_date($ts);
$src = fn (bool $real, string $name) => $real ? 'منبع: ' . $name : 'برآورد';
$peak = $grid['peak'] ?? $grid['latestPeak'];
?>
<div class="report" data-report>
<header class="a-head report-head">
    <div>
        <h1>گزارش‌ها</h1>
        <p class="muted"><?= e($range->label()) ?></p>
        <p class="muted small num">تهیه: <?= e(jdate('datetime', $at)) ?>، <?= e(miladi_date($at)) ?>، به وقت تهران</p>
    </div>
    <span class="chip report-level" data-level="<?= e($level) ?>">وضعیت کلی: <?= e(level_label($level)) ?></span>
</header>

<section class="card users-filter report-tools no-print">
    <?= ui('date-range', ['range' => $range, 'action' => panel_url('/reports')]) ?>
    <div class="row report-actions">
        <button class="btn btn-ghost btn-sm" type="button" data-report-print><?= icon('ti-printer', 'icon-sm') ?>نسخهٔ چاپی</button>
        <a class="btn btn-ghost btn-sm" href="<?= e(panel_url('/reports/export?' . http_build_query($exportQuery))) ?>" data-no-spa download><?= icon('ti-download', 'icon-sm') ?>خلاصهٔ استان‌ها (CSV)</a>
    </div>
</section>

<section class="card report-section">
    <div class="row between">
        <h2><?= icon('ti-bolt', 'icon-sm') ?> شبکه</h2>
        <span class="chip chip-src">وضعیت لحظهٔ تهیهٔ گزارش</span>
    </div>
    <?php if ($grid['empty']): ?>
        <?= ui('empty-state', ['icon' => 'ti-map-pin', 'title' => 'دادهٔ استان‌ها در دسترس نیست', 'text' => 'پس از ثبت استان‌ها و به‌روزرسانی منابع، این بخش پر می‌شود.']) ?>
    <?php else: ?>
        <div class="report-stats mt-16">
            <?= ui('stat', ['value' => $grid['state']['load'], 'unit' => 'مگاوات', 'label' => 'بار شبکهٔ برق کشور', 'foot' => 'برآورد']) ?>
            <?= ui('stat', ['value' => $grid['state']['ratio'], 'unit' => '٪', 'label' => 'درصد ظرفیت برق', 'foot' => 'برآورد']) ?>
            <?php if ($peak): ?>
                <?= ui('stat', ['value' => (float) $peak['peak_mw'], 'unit' => 'مگاوات', 'label' => $grid['peak'] ? 'پیک واقعی کشور در بازه' : 'آخرین پیک واقعی ثبت‌شده', 'foot' => jdate('long', $peak['day']) . '، منبع: ' . ($peak['source'] ?: 'igmc.ir'), 'highlight' => true]) ?>
            <?php else: ?>
                <div class="stat"><div class="stat-num">—</div><div class="stat-label">پیک واقعی کشور</div><div class="stat-foot">در national_peaks ثبت نشده</div></div>
            <?php endif; ?>
            <div class="stat">
                <div class="report-levels">
                    <?php foreach (['red', 'orange', 'yellow', 'green'] as $lv): ?>
                        <span class="chip num" data-level="<?= e($lv) ?>"><?= e(fa_number($grid['levels'][$lv] ?? 0)) ?></span>
                    <?php endforeach; ?>
                </div>
                <div class="stat-label">استان‌ها به تفکیک سطح</div>
                <div class="stat-foot">برآورد</div>
            </div>
        </div>

        <div class="report-grid mt-16">
            <div>
                <h3>بیشترین درصد ظرفیت برق <span class="chip chip-src">برآورد</span></h3>
                <ol class="report-list">
                    <?php foreach ($grid['topElec'] as $c): ?>
                        <li><span><?= e($c['name']) ?></span><b class="num"><?= e(fa_number($c['ratio'], 1)) ?>٪</b><span class="chip" data-level="<?= e($c['elec_level']) ?>"><?= e(level_label($c['elec_level'])) ?></span></li>
                    <?php endforeach; ?>
                </ol>
            </div>
            <div>
                <h3>کمترین شاخص فشار گاز <span class="chip chip-src">برآورد</span></h3>
                <ol class="report-list">
                    <?php foreach ($grid['lowGas'] as $c): ?>
                        <li><span><?= e($c['name']) ?></span><b class="num"><?= e(fa_number($c['gas'], 1)) ?></b><span class="chip" data-level="<?= e($c['gas_level']) ?>"><?= e(level_label($c['gas_level'])) ?></span></li>
                    <?php endforeach; ?>
                </ol>
            </div>
            <div>
                <h3>دما و هوا</h3>
                <ul class="report-list">
                    <?php if ($grid['hottest']): ?>
                        <li><span>گرم‌ترین: <?= e($grid['hottest']['name']) ?></span><b class="num"><?= e(fa_number($grid['hottest']['temp'], 1)) ?>°</b><small class="muted"><?= e($src(empty($grid['hottest']['temp_demo']), 'Open-Meteo')) ?></small></li>
                    <?php endif; ?>
                    <?php if ($grid['coldest']): ?>
                        <li><span>سردترین: <?= e($grid['coldest']['name']) ?></span><b class="num"><?= e(fa_number($grid['coldest']['temp'], 1)) ?>°</b><small class="muted"><?= e($src(empty($grid['coldest']['temp_demo']), 'Open-Meteo')) ?></small></li>
                    <?php endif; ?>
                    <?php if ($grid['worstAir']): ?>
                        <li><span>بدترین هوا: <?= e($grid['worstAir']['name']) ?></span><b class="num"><?= e(fa_number($grid['worstAir']['aqi'])) ?></b><small class="muted"><?= e($src(empty($grid['worstAir']['aqi_demo']), 'Open-Meteo')) ?></small></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    <?php endif; ?>
</section>

<section class="card report-section">
    <div class="row between">
        <h2><?= icon('ti-users', 'icon-sm') ?> مردم</h2>
        <span class="chip chip-src">منبع: پایگاه دادهٔ پرتو</span>
    </div>
    <div class="report-stats mt-16">
        <?= ui('stat', ['value' => $people['visitors'], 'label' => 'بازدیدکنندهٔ یکتا', 'foot' => fa_number($people['views']) . ' بازدید صفحه']) ?>
        <?= ui('stat', ['value' => $people['support'], 'label' => '«من همراهم»', 'foot' => 'شمارش یکتای همراهی‌ها', 'highlight' => true]) ?>
        <?= ui('stat', ['value' => $people['surveys'], 'label' => 'پاسخ نظرسنجی', 'foot' => $people['surveys'] > 0 ? 'میانگین معرفی ' . fa_number($people['recommend'], 1) . ' از ۵' : 'هنوز پاسخی نیست']) ?>
        <?= ui('stat', ['value' => count($people['alerts']), 'label' => 'هشدار در این بازه', 'foot' => fa_number(array_sum(array_column($people['alerts'], 'clicks'))) . ' همراه']) ?>
    </div>

    <div class="report-grid report-grid-2 mt-24">
        <div>
            <h3>همراهی به تفکیک استان</h3>
            <?= ui('bar-list', ['items' => $people['byCounty'], 'percent' => true, 'total' => $people['support'], 'empty' => 'در این بازه کسی همراه نشده']) ?>
        </div>
        <div>
            <h3>هشدارهای بازه</h3>
            <?php if ($people['alerts'] === []): ?>
                <p class="muted small">در این بازه هشداری فعال نبوده است.</p>
            <?php else: ?>
                <ul class="report-alerts">
                    <?php foreach ($people['alerts'] as $a): ?>
                        <li>
                            <div class="row between">
                                <b><?= e($a['title']) ?></b>
                                <span class="chip" data-level="<?= e($a['level']) ?>"><?= e(level_label($a['level'])) ?></span>
                            </div>
                            <small class="muted num"><?= e($a['where']) ?>، از <?= e($both($a['start'])) ?><?= $a['end'] ? ' تا ' . e($both($a['end'])) : '' ?></small>
                            <span class="num small"><?= e(fa_number($a['clicks'])) ?> همراه</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>

    <h3 class="mt-24">خلاصهٔ نظرسنجی</h3>
    <?php if ($people['surveys'] === 0): ?>
        <p class="muted small">در این بازه پاسخی ثبت نشده است.</p>
    <?php else: ?>
        <div class="survey-grid mt-16">
            <?php foreach ($people['breakdown'] as $block): ?>
                <div class="survey-q">
                    <h4><?= e($block['title']) ?></h4>
                    <?= ui('bar-list', ['items' => $block['items'], 'total' => $people['surveys'], 'percent' => true]) ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="report-texts">
    <article class="card report-text report-notice">
        <div class="row between">
            <h2>اطلاعیهٔ عمومی</h2>
            <button class="btn btn-ghost btn-sm no-print" type="button" data-copy="report-notice"><?= icon('ti-copy', 'icon-sm') ?>کپی</button>
        </div>
        <p class="muted xs">برای کانال و شبکهٔ اجتماعی، حداکثر چهار خط</p>
        <pre class="report-pre" id="report-notice"><?= e($notice) ?></pre>
    </article>
    <article class="card report-text">
        <div class="row between">
            <h2>گزارش مدیریتی</h2>
            <button class="btn btn-ghost btn-sm no-print" type="button" data-copy="report-official"><?= icon('ti-copy', 'icon-sm') ?>کپی</button>
        </div>
        <p class="muted xs">متن رسمی، ساخته‌شده از عددهای همین صفحه</p>
        <pre class="report-pre" id="report-official"><?= e($official) ?></pre>
    </article>
</section>
</div>
