<?php
use App\Services\DatasetImport;

$label = DatasetImport::LABELS[$kind];
$unit = ['peaks' => 'مگاوات', 'weather' => '°C', 'normals' => '°C', 'model' => 'مگاوات'][$kind];
$limit = $kind === 'weather' ? 48 : 60;
$placeName = ($selected['name_fa'] ?? '') . ($city !== '' && $city !== ($selected['name_fa'] ?? '') ? '، ' . $city : '');
$metrics = $model ? DatasetImport::metrics($model) : [];
$metricCards = [
    'mae'     => ['MAE', fn ($v) => DatasetImport::num($v, 0) . ' مگاوات'],
    'mape'    => ['MAPE', fn ($v) => DatasetImport::num($v, 2) . '٪'],
    'r2'      => ['R²', fn ($v) => DatasetImport::num($v, 3)],
    'n_train' => ['روزهای آموزش', fn ($v) => fa_number((int) $v)],
    'n_test'  => ['روزهای آزمون', fn ($v) => fa_number((int) $v)],
];
$cityLabel = fn (string $c) => $c === '' ? 'کل استان' : $c;
?>
<header class="a-head data-head">
    <div>
        <h1><?= e($label) ?></h1>
        <p class="muted">
            <?php if ($sources === []): ?>
                هنوز فایلی برای این بخش بارگذاری نشده
            <?php else: ?>
                منبع: <?php foreach ($sources as $i => $s): ?><?= $i > 0 ? '، ' : '' ?><bdi><?= e($s['source']) ?></bdi> (آخرین دریافت <?= e(jdate('long', $s['fetched_at'])) ?>)<?php endforeach; ?>
            <?php endif; ?>
        </p>
    </div>
    <div class="row wrap data-head-actions">
        <?php if (can_edit()): ?><a class="btn btn-primary btn-sm" href="<?= e(url('/admin/data?kind=' . $kind)) ?>"><?= icon('ti-upload', 'icon-sm') ?>بارگذاری فایل</a><?php endif; ?>
    </div>
</header>
<?= partial('data-tabs', ['tab' => $kind]) ?>

<?php if ($provinces !== []): ?>
    <form class="data-filter mt-16" method="get" action="<?= e(panel_url('/data/' . $kind)) ?>">
        <div class="field">
            <label for="dt-p">استان</label>
            <div class="input-icon">
                <select class="input" id="dt-p" name="p" data-nav-select>
                    <?php foreach ($provinces as $c): ?><option value="<?= e($c['slug']) ?>"<?= $selected && $c['slug'] === $selected['slug'] ? ' selected' : '' ?>><?= e($c['name_fa']) ?></option><?php endforeach; ?>
                </select>
                <?= icon('ti-chevron-down', 'icon icon-sm') ?>
            </div>
        </div>
        <?php if (count($cities) > 1): ?>
            <div class="field">
                <label for="dt-city">شهر</label>
                <div class="input-icon">
                    <select class="input" id="dt-city" name="city" data-nav-select>
                        <?php foreach ($cities as $c): ?><option value="<?= e($c) ?>"<?= $c === $city ? ' selected' : '' ?>><?= e($cityLabel($c)) ?></option><?php endforeach; ?>
                    </select>
                    <?= icon('ti-chevron-down', 'icon icon-sm') ?>
                </div>
            </div>
        <?php elseif ($city !== ''): ?>
            <input type="hidden" name="city" value="<?= e($city) ?>">
        <?php endif; ?>
        <?php if ($months !== []): ?>
            <div class="field">
                <label for="dt-m">ماه منحنی ساعتی</label>
                <div class="input-icon">
                    <select class="input" id="dt-m" name="m" data-nav-select>
                        <?php foreach ($months as $m): ?><option value="<?= e((string) $m) ?>"<?= $m === $month ? ' selected' : '' ?>><?= e(DatasetImport::MONTHS[$m]) ?></option><?php endforeach; ?>
                    </select>
                    <?= icon('ti-chevron-down', 'icon icon-sm') ?>
                </div>
            </div>
        <?php endif; ?>
        <noscript><button class="btn btn-ghost btn-sm" type="submit">نمایش</button></noscript>
    </form>
<?php endif; ?>

<?php if ($kind === 'model'): ?>
    <?php if ($model === null): ?>
        <section class="card mt-16">
            <?= partial('empty', ['icon' => 'i-chart-line', 'title' => $table === [] ? 'هنوز مدلی بارگذاری نشده' : 'هیچ مدل کشوری فعال نیست', 'text' => $table === [] ? 'فایل parto_model.json یا CSV مدل را بارگذاری کنید؛ پس از ثبت، از جدول مدل‌ها فعالش کنید.' : 'از جدول پایین، مدل کشوری مناسب را فعال کنید تا معیارها و نمودار مقایسه دیده شود.', 'action' => $table === [] ? 'بارگذاری مدل' : null, 'actionUrl' => '/admin/data?kind=model']) ?>
        </section>
    <?php else: ?>
        <section class="card mt-16">
            <h2>مدل فعال کشوری</h2>
            <p class="muted small mt-8">آموزش‌دیده از <?= e(jdate('long', $model['fit_from'])) ?> تا <?= e(jdate('long', $model['fit_to'])) ?><?= $model['base_temp'] !== null ? '، دمای پایه ' . e(DatasetImport::num($model['base_temp'])) . '°' : '' ?></p>
            <?php if ($metrics === []): ?>
                <p class="muted mt-16">فایل مدل معیار ارزیابی نداشت.</p>
            <?php else: ?>
                <div class="data-sum mt-16">
                    <?php foreach ($metricCards as $k => [$title, $fmt]): if (!isset($metrics[$k])) { continue; } ?>
                        <div class="data-num"><span class="muted small"><?= e($title) ?></span><b class="num"><bdi><?= e($fmt($metrics[$k])) ?></bdi></b></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?php if ($unknown !== []): ?><p class="muted small mt-8">ضریب‌های <bdi dir="ltr"><?= e(implode(', ', $unknown)) ?></bdi> در پیش‌بینی به کار نمی‌روند.</p><?php endif; ?>
        </section>
        <section class="card mt-16">
            <h2>پیک واقعی در برابر پیش‌بینی مدل</h2>
            <?php if (count($series) < 2): ?>
                <?= partial('empty', ['icon' => 'ti-temperature', 'title' => 'روز مشترکی برای مقایسه نیست', 'text' => 'برای این نمودار روزهایی لازم است که هم پیک سراسری و هم دمای ساعتی تهران یا کرج داشته باشند.']) ?>
            <?php else: ?>
                <?= partial('data-chart', ['series' => $series, 'compare' => $compare, 'unit' => 'مگاوات', 'label' => 'پیک واقعی در برابر پیش‌بینی', 'seriesLabel' => 'پیک واقعی', 'compareLabel' => 'پیش‌بینی مدل (برآورد)']) ?>
                <p class="muted small mt-8"><?= e(fa_number(count($series))) ?> روز. دمای روزانه میانگین دمای ساعتی <?= e(implode(' و ', $tempCities)) ?> از جدول هواشناسی است؛ تعطیلی در این برآورد صفر فرض شده.</p>
            <?php endif; ?>
        </section>
    <?php endif; ?>
<?php endif; ?>

<?php if ($table === []): ?>
    <?php if ($kind !== 'model'): ?>
        <section class="card mt-16">
            <?= partial('empty', ['icon' => 'ti-database', 'title' => 'هنوز داده‌ای در این بخش نیست', 'text' => 'فایل را با منبع و تاریخ دریافت بارگذاری کنید؛ پیش از ثبت پیش‌نمایش می‌بینید.', 'action' => 'بارگذاری فایل', 'actionUrl' => '/admin/data?kind=' . $kind]) ?>
        </section>
    <?php endif; ?>
<?php else: ?>
    <?php if ($kind !== 'model' && count($series) >= 2): ?>
        <section class="card mt-16">
            <h2><?= e(['peaks' => 'پیک شب شبکهٔ سراسری، ۹۰ روز آخر', 'weather' => 'دمای ساعتی ' . $placeName . '، ۷ روز آخر', 'normals' => 'نرمال دمای ماهانهٔ ' . $placeName][$kind]) ?></h2>
            <?= partial('data-chart', ['series' => $series, 'unit' => $unit, 'label' => $label]) ?>
            <p class="muted small mt-8">دادهٔ واقعی، منبع: <?= e(implode('، ', array_column($sources, 'source'))) ?></p>
        </section>
    <?php endif; ?>
    <?php if ($kind === 'normals' && count($hourly) >= 2): ?>
        <section class="card mt-16">
            <h2>منحنی ۲۴ ساعتهٔ <?= e(DatasetImport::MONTHS[$month]) ?>، <?= e($placeName) ?></h2>
            <?= partial('data-chart', ['series' => $hourly, 'unit' => '°C', 'label' => 'نرمال ساعتی ' . DatasetImport::MONTHS[$month]]) ?>
        </section>
    <?php endif; ?>

    <section class="card mt-16">
        <h2><?= $kind === 'model' ? 'مدل‌ها' : 'ردیف‌ها' ?></h2>
        <?php if ($kind === 'model'): ?><p class="muted small mt-8">در هر دامنه فقط یک مدل فعال است. مدل تازه خودکار فعال نمی‌شود.</p><?php endif; ?>
        <?php if (count($table) > $limit): ?><p class="muted small mt-8"><?= e(fa_number($limit)) ?> ردیف آخر از <?= e(fa_number(count($table))) ?></p><?php endif; ?>
        <div class="a-table-wrap mt-16">
            <table class="a-table data-table">
                <thead><tr><?php foreach (DatasetImport::DISPLAY[$kind] as $col): ?><th scope="col"><bdi><?= e($col) ?></bdi></th><?php endforeach; ?><th scope="col">بارگذاری</th><?php if ($kind === 'model'): ?><th scope="col"><span class="sr-only">فعال‌سازی</span></th><?php endif; ?></tr></thead>
                <tbody>
                    <?php foreach (array_slice($table, 0, $limit) as $r): ?>
                        <tr>
                            <?php foreach (DatasetImport::display($kind, $r) as $cell): ?><td class="num"><bdi><?= e($cell) ?></bdi></td><?php endforeach; ?>
                            <td class="num muted"><?= !empty($r['dataset_id']) ? '#' . e(fa_digits((int) $r['dataset_id'])) : '—' ?></td>
                            <?php if ($kind === 'model'): ?>
                                <td>
                                    <?php if (empty($r['is_active']) && !can_edit()): ?>
                                        <span class="muted">—</span>
                                    <?php elseif (empty($r['is_active'])): ?>
                                        <form method="post" action="<?= e(url('/admin/data/model/' . (int) $r['id'] . '/activate')) ?>">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-ghost btn-sm" type="submit">فعال کن</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="badge"><?= icon('ti-check', 'icon-sm') ?>فعال</span>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>

<?php if ($uploads !== []): ?>
    <section class="card mt-16">
        <h2>بارگذاری‌های این بخش</h2>
        <?= partial('data-uploads', ['uploads' => $uploads]) ?>
    </section>
<?php endif; ?>
