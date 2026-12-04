<?php

$user = \App\Core\Auth::user();
$firstName = explode(' ', trim($user['name'] ?? ''))[0] ?: 'اپراتور';
$up = $province['change'] >= 0;
$gasLevel = \App\Services\Levels::gas($gasAvg);
$airLevel = \App\Services\Levels::air($aqiAvg);
$activeCount = count(array_filter($counties, fn ($c) => $c['level'] !== 'green'));
$sel = $counties[0] ?? null;
foreach ($counties as $c) { if ($karaj && $c['slug'] === $karaj['slug']) { $sel = $c; } }

$dashData = [
    'series'   => $series,
    'counties' => array_map(fn ($c) => [
        'slug' => $c['slug'], 'name' => $c['name'], 'population' => $c['population'],
        'load' => $c['load'], 'capacity' => $c['capacity'], 'ratio' => $c['ratio'],
        'gas' => $c['gas'], 'temp' => $c['temp'], 'aqi' => $c['aqi'],
        'level' => $c['level'], 'levelLabel' => level_label($c['level']),
        'url' => panel_url('/alerts?county=' . $c['slug']),
    ], $counties),
];
?>
<header class="a-head a-head-live">
    <div>
        <h1>نمای کلی کشور</h1>
        <p class="muted"><?= e(jdate('long')) ?>، وضعیت لحظه‌ای شبکهٔ برق و گاز</p>
    </div>
    <a class="btn btn-ghost" href="<?= e(url('/live')) ?>" target="_blank" rel="noopener"><?= icon('ti-world', 'icon-sm') ?>نمایش زنده</a>
</header>

<?php if (!$counties): ?>
    <section class="card"><?= partial('empty', ['icon' => 'ti-map-2', 'title' => 'استانی ثبت نشده', 'text' => 'کلید سرویس نشان را در تنظیمات وارد کنید تا استان‌ها از API نشان بیایند.', 'action' => 'تنظیمات', 'actionUrl' => '/admin/settings']) ?></section>
<?php else: ?>

<div class="dash-top">
    <section class="card hero dash-load" aria-labelledby="hero-title">
        <?= sky_layers($state['level'], null, true) ?>
        <div class="hero-in">
            <div class="row between">
                <span class="card-title" id="hero-title">بار فعلی کشور</span>
                <span class="chip chip-src" title="برآورد بر پایهٔ دادهٔ واقعی شبکهٔ سراسری">برآورد</span>
            </div>
            <div class="hero-figure">
                <div class="big-num num"><?= count_up($province['now']) ?><small>مگاوات</small></div>
                <div class="hero-ratio num"><?= e(fa_digits($state['ratio'])) ?><small>٪ ظرفیت</small></div>
            </div>
            <p class="hero-line">شبکه <?= e(sky_line($state['level'])) ?>
                <span class="hero-delta num"><?= icon($up ? 'ti-trending-up' : 'ti-trending-down', 'icon-xs') ?><?= e(fa_number(abs($province['change']), 1)) ?>٪ نسبت به دیروز همین ساعت</span></p>
            <p class="hero-src"><?= e(grid_basis_line($sources['grid'])) ?></p>
            <ul class="mini-rings" aria-label="استان‌ها">
                <?php foreach ($counties as $c): ?>
                    <li title="<?= e($c['name']) ?>: <?= e(fa_digits(round($c['ratio']))) ?>٪">
                        <span class="mr-ring"><?= ring($c['ratio'], $c['elec_level'], 'sm') ?></span>
                        <span class="mr-val num"><?= e(fa_digits(round($c['ratio']))) ?>٪</span>
                        <span class="mr-name"><?= e($c['name']) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div class="dash-actions">
                <?php if (can_edit()): ?><button class="btn btn-light" type="button" data-open-modal="send-sheet"><?= icon('ti-send', 'icon-sm') ?>ارسال هشدار</button><?php endif; ?>
                <a class="btn btn-frost" href="<?= e(panel_url('/simulator')) ?>"><?= icon('ti-adjustments-horizontal', 'icon-sm') ?>شبیه‌سازی بحران</a>
            </div>
        </div>
    </section>

    <section class="dash-stats" aria-label="آمار">
        <div class="stat">
            <div class="stat-num num"><?= count_up($karaj['temp'] ?? 0, 1) ?><small>°</small></div>
            <div class="stat-label">دمای <?= e($karaj['name'] ?? 'تهران') ?></div>
            <?= sparkline($tempTrend) ?>
            <div class="stat-foot">۸ ساعت اخیر، <?= e(fresh_note($sources['weather'])) ?></div>
        </div>
        <div class="stat">
            <div class="stat-num num"><?= count_up($karaj['aqi'] ?? 0) ?></div>
            <div class="stat-label">شاخص هوای <?= e($karaj['name'] ?? 'تهران') ?>، <?= e(aqi_word($karaj['air_level'] ?? 'green')) ?></div>
            <?= sparkline($aqiTrend) ?>
            <div class="stat-foot">۸ ساعت اخیر، <?= e(fresh_note($sources['air'])) ?></div>
        </div>
        <div class="stat">
            <div class="stat-num num"><?= count_up($users24) ?></div>
            <div class="stat-label">بازدیدکنندهٔ یکتا</div>
            <?= sparkline($usersTrend) ?>
            <div class="stat-foot">۲۴ ساعت اخیر</div>
        </div>
        <div class="stat stat-hi">
            <div class="stat-num num"><?= count_up($supportToday) ?></div>
            <div class="stat-label">«من همراهم» امروز</div>
            <?= sparkline($supportTrend) ?>
            <div class="stat-foot num">از ابتدا <?= e(fa_number($supportAll)) ?> نفر</div>
        </div>
    </section>

    <section class="card dash-chart" aria-labelledby="chart-title">
        <div class="row between">
            <h2 id="chart-title">بار و ظرفیت، ۲۴ ساعت گذشته</h2>
            <span class="chip chip-src" title="برآورد بر پایهٔ دادهٔ واقعی شبکهٔ سراسری">برآورد</span>
        </div>
        <div class="legend">
            <span><i class="lg-load"></i>بار مصرفی</span>
            <span><i class="lg-cap"></i>سقف ظرفیت</span>
            <span><i class="lg-green"></i>ساعت سبز</span>
        </div>
        <div class="chart" id="load-chart" role="img" aria-label="نمودار بار و ظرفیت کشور در ۲۴ ساعت گذشته، به مگاوات"></div>
    </section>
</div>

<section class="card dash-alerts" aria-label="هشدارها">
    <span class="dash-alerts-ic"><?= icon('ti-alert-triangle') ?></span>
    <div class="dash-alerts-num"><b class="num"><?= e(fa_number(count($activeAlerts))) ?></b><span>هشدار فعال</span></div>
    <div class="dash-alerts-num"><b class="num"><?= e(fa_number($alertClicksToday)) ?></b><span>همراهی با هشدارها امروز</span></div>
    <a class="btn btn-ghost btn-sm" href="<?= e(panel_url('/alerts')) ?>"><?= can_edit() ? 'مدیریت هشدارها' : 'همهٔ هشدارها' ?><?= icon('ti-chevron-left', 'icon-sm') ?></a>
</section>

<section class="filters" id="filters" aria-label="فیلترها">
    <div class="filters-label"><b>فیلتر فعال</b><span class="filters-count num" id="filter-count">۰</span></div>
    <div class="input-icon">
        <select class="input" data-filter="county" aria-label="استان">
            <option value="">همهٔ استان‌ها</option>
            <?php foreach ($counties as $c): ?><option value="<?= e($c['slug']) ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
        </select>
        <?= icon('ti-chevron-down', 'icon icon-sm') ?>
    </div>
    <div class="input-icon">
        <select class="input" data-filter="level" aria-label="سطح هشدار">
            <option value="">همهٔ سطح‌ها</option>
            <?php foreach (['green', 'yellow', 'orange', 'red'] as $l): ?><option value="<?= $l ?>"><?= e(level_label($l)) ?></option><?php endforeach; ?>
        </select>
        <?= icon('ti-chevron-down', 'icon icon-sm') ?>
    </div>
    <div class="input-icon">
        <input class="input num" data-filter="from" inputmode="numeric" placeholder="از <?= e(jdate('short', strtotime('-7 days'))) ?>" aria-label="از تاریخ">
        <?= icon('ti-calendar', 'icon icon-sm') ?>
    </div>
    <div class="input-icon">
        <input class="input num" data-filter="to" inputmode="numeric" placeholder="تا <?= e(jdate('short')) ?>" aria-label="تا تاریخ">
        <?= icon('ti-calendar', 'icon icon-sm') ?>
    </div>
    <div class="input-icon">
        <input class="input" type="search" data-filter="q" placeholder="جستجوی استان" aria-label="جستجو">
        <?= icon('ti-search', 'icon icon-sm') ?>
    </div>
</section>

<section class="ops" id="ops">
    <div class="ops-notch">
        <div class="segmented" role="tablist" data-slider>
            <button type="button" role="tab" class="is-active" data-tab="all" aria-selected="true">همه <span class="count num"><?= e(fa_number(count($counties))) ?></span></button>
            <button type="button" role="tab" data-tab="active" aria-selected="false">فعال <span class="count num"><?= e(fa_number($activeCount)) ?></span></button>
            <button type="button" role="tab" data-tab="draft" aria-selected="false">پیش‌نویس <span class="count num"><?= e(fa_number(count($draftAlerts))) ?></span></button>
        </div>
    </div>

    <div class="ops-grid">
        <div class="ops-list-wrap">
            <h2 class="ops-title" id="ops-title">همهٔ استان‌ها</h2>
            <div class="ops-list" id="ops-list">
                <?php foreach ($counties as $c): ?>
                    <button type="button" class="ops-row<?= $sel && $c['slug'] === $sel['slug'] ? ' is-selected' : '' ?>"
                            data-slug="<?= e($c['slug']) ?>" data-level="<?= e($c['level']) ?>" data-name="<?= e($c['name']) ?>"
                            aria-pressed="<?= $sel && $c['slug'] === $sel['slug'] ? 'true' : 'false' ?>">
                        <span class="ops-dot" data-level="<?= e($c['level']) ?>"></span>
                        <span class="ops-name"><b><?= e($c['name']) ?></b><small><?= e(sky_word($c['elec_level'])) ?>، <?= e(fa_digits(round($c['ratio']))) ?>٪ ظرفیت</small></span>
                        <span class="chip ops-chip" data-level="<?= e($c['level']) ?>"><?= e(level_label($c['level'])) ?></span>
                        <span class="ops-val num"><?= e(fa_number($c['load'])) ?> <small>مگاوات</small></span>
                    </button>
                <?php endforeach; ?>
                <div class="ops-empty hide" id="ops-empty"><?= partial('empty', ['icon' => 'ti-check', 'title' => 'موردی پیدا نشد', 'text' => 'فیلترها را تغییر دهید.']) ?></div>
            </div>
            <div class="ops-list hide" id="ops-drafts">
                <?php if (!$draftAlerts): ?>
                    <?= partial('empty', ['icon' => 'ti-file-text', 'title' => 'پیش‌نویسی نیست', 'text' => 'هشدارهای زمان‌بندی‌شده اینجا نمایش داده می‌شوند.']) ?>
                <?php else: foreach ($draftAlerts as $a): ?>
                    <div class="ops-row" data-level="<?= e($a['level']) ?>">
                        <span class="ops-dot" data-level="<?= e($a['level']) ?>"></span>
                        <span class="ops-name"><b><?= e($a['title']) ?></b><small><?= e($a['county_name'] ?? 'کل کشور') ?> · <?= e(jdate('datetime', $a['starts_at'])) ?></small></span>
                        <span class="chip ops-chip" data-level="<?= e($a['level']) ?>"><?= e(level_label($a['level'])) ?></span>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>

        <?php if ($sel): ?>
        <div class="ops-detail" id="ops-detail">
            <div class="od-head">
                <div><span class="od-label">جزئیات استان</span><h3 class="od-title" data-f="name"><?= e($sel['name']) ?></h3></div>
                <div class="od-center"><span class="od-label">جمعیت</span><b class="num" data-f="population"><?= e(fa_number($sel['population'])) ?></b></div>
                <div class="od-end"><span class="od-label">وضعیت</span><span class="chip" data-f="level" data-level="<?= e($sel['level']) ?>"><?= e(level_label($sel['level'])) ?></span></div>
            </div>
            <div class="od-metrics">
                <div class="od-metric"><b class="num"><span data-f="load"><?= e(fa_number($sel['load'])) ?></span> <small>مگاوات</small></b><span>بار</span></div>
                <div class="od-metric"><b class="num" data-f="gas"><?= e(fa_number($sel['gas'], 1)) ?></b><span>فشار گاز (شاخص)</span></div>
                <div class="od-metric"><b class="num" data-f="temp"><?= e(fa_number($sel['temp'], 1)) ?>°</b><span>دما</span></div>
                <?php if (can_edit()): ?><button type="button" class="od-add" data-open-modal="action-modal"><?= icon('ti-plus') ?><span>افزودن اقدام</span></button><?php endif; ?>
            </div>
            <div class="od-foot">
                <div><span class="od-label">ظرفیت</span><b class="num"><span data-f="capacity"><?= e(fa_number($sel['capacity'])) ?></span> <small>مگاوات</small></b></div>
                <div><span class="od-label">ذخیره</span><b class="num"><span data-f="reserve"><?= e(fa_number($sel['capacity'] - $sel['load'])) ?></span> <small>مگاوات</small></b></div>
                <div><span class="od-label">بار / ظرفیت</span><b class="num" data-f="ratio"><?= e(fa_number($sel['ratio'], 1)) ?>٪</b></div>
                <?php if (can_edit()): ?><button class="btn btn-pill od-cta" type="button" data-open-modal="send-sheet"><?= icon('ti-send', 'icon-sm') ?>ارسال هشدار به محله</button><?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>

<dialog class="modal sheet" id="send-sheet" aria-labelledby="send-title">
    <div class="modal-head"><h2 id="send-title">ارسال هشدار به <span data-f="name"><?= e($sel['name'] ?? 'کشور') ?></span></h2><button class="btn-icon" type="button" data-close-modal aria-label="بستن"><?= icon('ti-x') ?></button></div>
    <div class="send-preview" data-level="<?= e($sel['level'] ?? 'yellow') ?>">
        <span class="lv-dot"></span>
        <div><b>مصرف رو کم کنیم</b><p>شبکهٔ برق <span data-f="name"><?= e($sel['name'] ?? '') ?></span> نزدیک پیکه. اگه می‌تونی تا یک ساعت وسایل پرمصرف رو روشن نکن.</p></div>
    </div>
    <p class="muted small">پیش‌نمایش پیامی که روی گوشی شهروندها دیده می‌شه. ارسال واقعی از صفحهٔ هشدارها انجام می‌شه.</p>
    <a class="btn btn-primary btn-block mt-16" data-f="url" href="<?= e(panel_url('/alerts?county=' . ($sel['slug'] ?? ''))) ?>">ادامه در هشدارها</a>
</dialog>

<dialog class="modal" id="action-modal" aria-label="افزودن اقدام">
    <div class="modal-head"><h3>افزودن اقدام</h3><button class="btn-icon" type="button" data-close-modal aria-label="بستن"><?= icon('ti-x') ?></button></div>
    <?= partial('empty', ['icon' => 'ti-plus', 'title' => 'به‌زودی', 'text' => 'ثبت اقدام‌های عملیاتی (مثل قطع برنامه‌ریزی‌شده یا اعزام تیم) در نسخهٔ بعد اضافه می‌شود.']) ?>
</dialog>

<script type="application/json" id="dash-data"><?= json_encode($dashData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<?php endif; ?>
