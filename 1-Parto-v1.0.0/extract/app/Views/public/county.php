<?php
$g = $b['green'];
$slug = $c['slug'];
$base = url('/county/' . $slug);
$span = fn (int $n) => [1 => 's-12', 2 => 's-6', 3 => 's-4', 4 => 's-3'][max(1, min(4, $n))];
$summary = [
    ['برق', 'ti-bolt', fa_digits($b['ratio']) . '٪', $b['skyWord'] . '، برآورد', $b['level']],
    ['گاز', 'flame', fa_digits($b['gas']), $b['gasWord'] . '، برآورد', $b['gasLevel']],
];
if (!$b['tempDemo']) {
    $summary[] = ['دما', 'ti-temperature', fa_digits($b['temp']) . '°', 'همین حالا، Open-Meteo', null];
}
if (!$b['aqiDemo']) {
    $summary[] = ['هوا', 'ti-wind', fa_digits($b['aqi']), $b['aqiWord'] . '، Open-Meteo', $b['aqiLevel']];
}
$peak = $forecast['peak'] ?? null;
$elecCards = [
    ['بار فعلی', fa_number($c['load']), 'مگاوات، برآورد', $b['level']],
    ['ظرفیت', fa_number($c['capacity']), 'مگاوات، برآورد', null],
];
if ($g) {
    $elecCards[] = ['ساعت سبز امروز', fa_hour($g['from']) . ' تا ' . fa_hour($g['to']), $g['past'] ? 'امروز گذشت، برآورد' : 'بهترین زمان مصرف، برآورد', 'green'];
}
if ($peak) {
    $elecCards[] = ['اوج احتمالی', $peak['text'], fa_digits((string) $peak['ratio']) . '٪ ظرفیت در ۲۴ ساعت آینده، برآورد', $peak['level']];
}
$gasTip = [
    'green'  => 'فشار گاز پایداره؛ مصرف معمول مشکلی نداره',
    'yellow' => 'بخاری رو یک درجه کم کن و درها رو بسته نگه دار',
    'orange' => 'دمای خونه رو روی ۲۰ درجه نگه دار و اتاق‌های خالی رو گرم نکن',
    'red'    => 'وسایل گازی غیرضروری رو خاموش کن تا فشار برگرده',
][$b['gasLevel']] ?? '';
$airCards = [];
if (!$b['tempDemo']) {
    $airCards[] = ['دمای هوا', fa_digits($b['temp']) . '°', 'همین حالا، Open-Meteo', null];
    if ($c['humidity'] !== null) {
        $airCards[] = ['رطوبت', fa_digits((int) $c['humidity']) . '٪', 'Open-Meteo', null];
    }
    if ($c['wind'] !== null) {
        $airCards[] = ['باد', fa_digits((int) round((float) $c['wind'])), 'کیلومتر بر ساعت، Open-Meteo', null];
    }
}
if (!$b['aqiDemo']) {
    $airCards[] = ['شاخص کیفیت هوا', fa_digits($b['aqi']), $b['aqiWord'] . '، Open-Meteo', $b['aqiLevel']];
    if ($c['pm25'] !== null) {
        $airCards[] = ['PM2.5', fa_digits((int) round((float) $c['pm25'])), 'میکروگرم در مترمکعب، Open-Meteo', null];
    }
}
$hasForecast = $forecast !== null && empty($forecast['empty']);
$mapInElec = $towns === null && ($mapKey ?? '') !== '';
$srcTag = fn (?string $s) => $s ?? 'برآورد';
?>
<div class="page county" data-mod="county">
    <div class="page-head county-head">
        <div class="row county-who">
            <a class="btn icon" href="<?= e(url('/?c=' . $slug)) ?>" aria-label="بازگشت به خانه"><?= hi('arrow-right') ?></a>
            <div class="ava county-ava"><?= e(mb_substr($c['name'], 0, 1)) ?></div>
            <div class="grow">
                <h2><?= e($c['name']) ?></h2>
                <div class="sub"><?= e(fa_weekday() . ' ' . jdate('long') . '، ساعت ' . jdate('time')) ?></div>
            </div>
        </div>
        <div class="row wrap county-actions">
            <a class="btn sm ghost" href="<?= e(url('/assistant?q=' . rawurlencode('وضع برق ' . $c['name'] . ' چطوره؟'))) ?>"><?= hi('message-square-text', 'sm') ?>تحلیل با دستیار</a>
        </div>
    </div>

    <div class="bento county-sum stagger">
        <?php foreach ($summary as [$label, $ic, $value, $note, $level]): ?>
            <div class="card stat-card <?= e($span(count($summary))) ?>"<?= $level ? ' data-level="' . e($level) . '"' : '' ?>>
                <div class="stat"><div class="l"><?= e($label) ?></div><div class="v num"><?= e($value) ?></div><div class="d"><?php if ($level): ?><span class="lv-dot"></span><?php endif; ?><?= e($note) ?></div></div>
            </div>
        <?php endforeach; ?>
        <?= partial('now-card', ['b' => $b, 'now' => $now, 'compact' => true, 'class' => 's-12']) ?>
    </div>

    <nav class="tabs county-tabs" role="tablist" aria-label="بخش‌های <?= e($c['name']) ?>" data-ptabs>
        <?php foreach ($tabs as $k => [$label, $ic]): $on = $k === $pane; ?>
            <a class="tab<?= $on ? ' active' : '' ?>" href="<?= e($base . '?tab=' . $k) ?>" role="tab" id="ptab-<?= e($k) ?>" aria-controls="pane-<?= e($k) ?>" aria-selected="<?= $on ? 'true' : 'false' ?>" tabindex="<?= $on ? '0' : '-1' ?>" data-ptab="<?= e($k) ?>"><?= hi($ic, 'sm') ?><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>

    <section class="ptab-pane" id="pane-elec" role="tabpanel" aria-labelledby="ptab-elec" data-pane="elec"<?= $pane === 'elec' ? '' : ' hidden' ?>>
        <div class="bento">
            <?php foreach ($elecCards as [$label, $value, $note, $level]): ?>
                <div class="card stat-card <?= e($span(count($elecCards))) ?>"<?= $level ? ' data-level="' . e($level) . '"' : '' ?>>
                    <div class="stat"><div class="l"><?= e($label) ?></div><div class="v num"><?= e($value) ?></div><div class="d"><?php if ($level): ?><span class="lv-dot"></span><?php endif; ?><?= e($note) ?></div></div>
                </div>
            <?php endforeach; ?>
            <?= partial('curve-card', ['charts' => $charts, 'uid' => 'county-curve', 'class' => 's-12', 'heading' => 'نمودار برق ' . $c['name']]) ?>
            <div class="card <?= $mapInElec ? 's-4' : 's-12' ?>">
                <h3><?= hi('info') ?>این عددها از کجا میان</h3>
                <div class="list">
                    <div class="list-item"><?= hi('ti-bolt') ?><span class="grow small"><?= e(grid_basis_line($grid)) ?></span></div>
                    <div class="list-item"><?= hi('ti-users') ?><span class="grow small">جمعیت <?= e(fa_number($c['population'])) ?> نفر، سرشماری ۱۳۹۵</span></div>
                    <div class="list-item"><?= hi('lightbulb') ?><span class="grow small"><?= e($b['act']) ?></span></div>
                </div>
            </div>
            <?php if ($mapInElec): ?>
                <div class="card map-card s-8">
                    <h3><?= hi('ti-map-2') ?>نقشهٔ <?= e($c['name']) ?></h3>
                    <?= ui('map', ['key' => $mapKey, 'mode' => 'county', 'focus' => $slug, 'features' => $features, 'label' => 'نقشهٔ ' . $c['name']]) ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section class="ptab-pane" id="pane-gas" role="tabpanel" aria-labelledby="ptab-gas" data-pane="gas"<?= $pane === 'gas' ? '' : ' hidden' ?>>
        <div class="bento">
            <a class="course-card <?= e(level_tint($b['gasLevel'])) ?> tile <?= $b['tempDemo'] ? 's-6' : 's-4' ?>" href="<?= e(url('/assistant?q=' . rawurlencode('وضع گاز ' . $c['name'] . ' چطوره؟'))) ?>" data-level="<?= e($b['gasLevel']) ?>">
                <div class="course-meta"><span class="course-icon"><?= hi('flame') ?></span><span class="ellipsis">شاخص فشار گاز</span><span class="rating">برآورد</span></div>
                <div class="tile-v num"><?= e(fa_digits($b['gas'])) ?><small>از ۱۰۰</small></div>
                <div class="course-foot"><span><span class="lv-dot"></span> <?= e($b['gasWord']) ?></span><span class="course-bar" aria-hidden="true"><i style="width: <?= e((string) max(4, min(100, $b['gas']))) ?>%;"></i></span></div>
            </a>
            <div class="card <?= $b['tempDemo'] ? 's-6' : 's-4' ?>">
                <h3><?= hi('lightbulb') ?>الان چی کار کنیم</h3>
                <p class="small text-2"><?= e($gasTip) ?></p>
            </div>
            <?php if (!$b['tempDemo']): ?>
                <div class="card stat-card s-4">
                    <div class="stat"><div class="l">دمای الان</div><div class="v num"><?= e(fa_digits($b['temp'])) ?>°</div><div class="d">Open-Meteo؛ هرچه سردتر، مصرف گاز بیشتر</div></div>
                </div>
            <?php endif; ?>
            <?= partial('curve-card', ['charts' => $gasChart !== [] ? ['gas' => $gasChart] : [], 'uid' => 'gas-curve', 'class' => 's-12', 'heading' => 'فشار گاز ' . $c['name'], 'icon' => 'flame']) ?>
            <div class="card s-12">
                <h3><?= hi('info') ?>این عدد چطور حساب می‌شه</h3>
                <p class="small text-2">دادهٔ رسمی و لحظه‌ای فشار گاز استان‌ها منتشر نمی‌شه. شاخص پرتو از دمای واقعی Open-Meteo و منحنی ساعتی مصرف برآورد می‌شه و برای مقایسهٔ ساعت‌ها و استان‌هاست، نه عدد اندازه‌گیری‌شده.</p>
            </div>
        </div>
    </section>

    <?php if (isset($tabs['air'])): ?>
    <section class="ptab-pane" id="pane-air" role="tabpanel" aria-labelledby="ptab-air" data-pane="air"<?= $pane === 'air' ? '' : ' hidden' ?>>
        <div class="bento">
            <?php foreach ($airCards as [$label, $value, $note, $level]): ?>
                <div class="card stat-card <?= e($span(count($airCards) > 4 ? 3 : count($airCards))) ?>"<?= $level ? ' data-level="' . e($level) . '"' : '' ?>>
                    <div class="stat"><div class="l"><?= e($label) ?></div><div class="v num"><?= e($value) ?></div><div class="d"><?php if ($level): ?><span class="lv-dot"></span><?php endif; ?><?= e($note) ?></div></div>
                </div>
            <?php endforeach; ?>
            <?php if (!$b['aqiDemo']): ?>
                <a class="course-card <?= e(level_tint($b['aqiLevel'])) ?> tile s-12 air-tip" href="<?= e(url('/assistant?q=' . rawurlencode('هوای الان برای بیرون رفتن خوبه؟'))) ?>" data-level="<?= e($b['aqiLevel']) ?>">
                    <div class="course-meta"><span class="course-icon"><?= hi('ti-wind') ?></span><span class="ellipsis">کیفیت هوا: <?= e($b['aqiWord']) ?></span><span class="rating">Open-Meteo</span></div>
                    <h3><?= e($b['aqiLine']) ?></h3>
                </a>
            <?php endif; ?>
            <?php if ($hasForecast): ?>
                <?= partial('forecast-card', ['slug' => $slug, 'fc' => $forecast, 'class' => 's-12']) ?>
            <?php endif; ?>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($towns !== null): $sum = $towns['summary']; $src = $towns['sources']; ?>
    <section class="ptab-pane" id="pane-towns" role="tabpanel" aria-labelledby="ptab-towns" data-pane="towns"<?= $pane === 'towns' ? '' : ' hidden' ?>>
        <?php
        $townCards = [['شهرستان', fa_digits($sum['count']), 'در ' . $c['name'], null]];
        if ($sum['hot']) {
            $townCards[] = ['گرم‌ترین', fa_digits((int) round($sum['hot']['temp'])) . '°', $sum['hot']['name'] . '، Open-Meteo', null];
        }
        if ($sum['cold'] && $sum['cold'] !== $sum['hot']) {
            $townCards[] = ['سردترین', fa_digits((int) round($sum['cold']['temp'])) . '°', $sum['cold']['name'] . '، Open-Meteo', null];
        }
        if ($sum['air']) {
            $townCards[] = ['بدترین هوا', fa_digits($sum['air']['aqi']), $sum['air']['name'] . '، Open-Meteo', $sum['air']['air_level']];
        }
        ?>
        <div class="bento">
            <?php foreach ($townCards as [$label, $value, $note, $level]): ?>
                <div class="card stat-card <?= e($span(count($townCards))) ?>"<?= $level ? ' data-level="' . e($level) . '"' : '' ?>>
                    <div class="stat"><div class="l"><?= e($label) ?></div><div class="v num"><?= e($value) ?></div><div class="d"><?php if ($level): ?><span class="lv-dot"></span><?php endif; ?><?= e($note) ?></div></div>
                </div>
            <?php endforeach; ?>
            <div class="card town-card <?= ($mapKey ?? '') !== '' ? 's-6' : 's-12' ?>">
                <h3><?= hi('ti-list') ?>شهرستان‌های <?= e($c['name']) ?></h3>
                <div class="list town-list">
                    <?php foreach ($towns['items'] as $t): ?>
                        <div class="list-item town-row">
                            <div class="grow">
                                <div class="ellipsis town-name"><?= e($t['name']) ?></div>
                                <div class="tiny muted"><?= $t['population'] > 0 ? e(fa_number($t['population'])) . ' نفر' : 'جمعیت نامشخص' ?></div>
                            </div>
                            <div class="town-vals">
                                <?php if ($t['ratio'] !== null): ?><span class="badge" data-level="<?= e((string) $t['elec_level']) ?>" title="برق، برآورد"><span class="lv-dot"></span><?= e(fa_digits((int) round($t['ratio']))) ?>٪</span><?php endif; ?>
                                <?php if ($t['temp'] !== null): ?><span class="badge" title="دما، Open-Meteo"><?= e(fa_digits((int) round($t['temp']))) ?>°</span><?php endif; ?>
                                <?php if ($t['aqi'] !== null): ?><span class="badge" data-level="<?= e((string) $t['air_level']) ?>" title="شاخص هوا، Open-Meteo"><span class="lv-dot"></span><?= e(fa_digits($t['aqi'])) ?></span><?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <p class="tiny muted town-src">برق: <?= e($srcTag($src['load'] ?? null)) ?>، سهم جمعیتی از برآورد استان<?= !empty($src['temp']) ? '؛ دما: ' . e($src['temp']) : '' ?><?= !empty($src['air']) ? '؛ هوا: ' . e($src['air']) : '' ?></p>
            </div>
            <?php if (($mapKey ?? '') !== ''): ?>
                <div class="card map-card s-6">
                    <h3><?= hi('ti-map-2') ?>نقشهٔ <?= e($c['name']) ?></h3>
                    <div class="card-actions small text-2 hide-m">برای دیدن شهرستان‌ها زوم کن</div>
                    <?= ui('map', ['key' => $mapKey, 'mode' => 'county', 'focus' => $slug, 'features' => $features, 'label' => 'نقشهٔ ' . $c['name']]) ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
    <?php endif; ?>

    <?php if (isset($tabs['alerts'])): ?>
    <section class="ptab-pane" id="pane-alerts" role="tabpanel" aria-labelledby="ptab-alerts" data-pane="alerts"<?= $pane === 'alerts' ? '' : ' hidden' ?>>
        <div class="bento">
            <div class="col alert-cards s-8">
                <?php foreach ($alerts as $a): ?>
                    <article class="course-card <?= e(level_tint($a['level'])) ?> alert-card" data-level="<?= e($a['level']) ?>">
                        <div class="course-meta">
                            <span class="course-icon"><?= hi('circle-alert') ?></span>
                            <span class="lv-dot"></span><span class="ellipsis"><?= e($a['county_name'] ?? 'کل کشور') ?></span>
                            <span class="rating"><?= e(level_label($a['level'])) ?></span>
                        </div>
                        <h3><?= e($a['title']) ?></h3>
                        <?php if (!empty($a['body'])): ?><p class="alert-body"><?= e($a['body']) ?></p><?php endif; ?>
                        <div class="course-foot"><span><?= e(jdate('datetime', $a['starts_at'])) ?><?= $a['ends_at'] ? ' تا ' . e(jdate('datetime', $a['ends_at'])) : '' ?></span></div>
                    </article>
                <?php endforeach; ?>
            </div>
            <div class="s-4 county-support">
                <h3 class="my-courses-title">من همراهم</h3>
                <?= partial('support-card', ['b' => $b]) ?>
            </div>
        </div>
    </section>
    <?php endif; ?>
</div>
