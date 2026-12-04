<?php if (!$selected): ?>
<div class="page narrow" data-mod="home">
    <div class="card"><div class="empty"><?= hi('ti-map-2') ?><div>هنوز استانی ثبت نشده است. پس از وارد کردن کلید سرویس نشان، استان‌ها اینجا نمایش داده می‌شوند.</div></div></div>
</div>
<?php else: ?>
<?php
$b = $board[$selected['slug']];
$name = $selected['name'];
$g = $b['green'];
$levels = [
    ['all', 'layers', 'همه'],
    ['green', 'ti-leaf', sky_word('green')],
    ['yellow', 'ti-cloud', sky_word('yellow')],
    ['orange', 'ti-sunset-2', sky_word('orange')],
    ['red', 'ti-alert-triangle', sky_word('red')],
];
$sorted = $counties;
usort($sorted, fn ($x, $y) => $x['slug'] === $selected['slug'] ? -1 : ($y['slug'] === $selected['slug'] ? 1 : $y['ratio'] <=> $x['ratio']));
$tiles = [];
$tiles[] = ['gas', 'c-peach', 'flame', 'فشار گاز', fa_digits($b['gas']), 'از ۱۰۰', $b['gasWord'], 'برآورد', $b['gasLevel'], $b['gas']];
if (!$b['tempDemo']) {
    $extra = [];
    if ($selected['humidity'] !== null) {
        $extra[] = 'رطوبت ' . fa_digits((int) $selected['humidity']) . '٪';
    }
    if ($selected['wind'] !== null) {
        $extra[] = 'باد ' . fa_digits((int) round((float) $selected['wind'])) . ' کیلومتر بر ساعت';
    }
    $tiles[] = ['air', 'c-lavender', 'ti-temperature', 'دمای هوا', fa_digits($b['temp']) . '°', '', $extra !== [] ? implode('، ', $extra) : 'همین حالا', 'Open-Meteo', null, null];
}
if (!$b['aqiDemo']) {
    $pm = $selected['pm25'] !== null ? 'PM2.5: ' . fa_digits((int) round((float) $selected['pm25'])) : $b['aqiWord'];
    $tiles[] = ['air', 'c-mint', 'ti-wind', 'کیفیت هوا', fa_digits($b['aqi']), 'AQI', $b['aqiWord'] . ($selected['pm25'] !== null ? '، ' . $pm : ''), 'Open-Meteo', $b['aqiLevel'], min(100, (int) round($b['aqi'] / 2))];
}
$span = [1 => 's-12', 2 => 's-6', 3 => 's-4'][count($tiles)];
$srcWord = ['gps' => 'با GPS', 'ip' => 'از روی IP', 'pick' => 'انتخاب شما', 'default' => 'پیش‌فرض'];
?>
<div class="page dash home" data-mod="home">
    <div class="home-wrap">
        <div class="home-main">
            <div class="dash-intro">
                <h1 class="dash-title">برق <?= e($name) ?> <?= e($b['line']) ?></h1>
                <div class="dash-sub">
                    <span><?= e(greeting() . '، ' . fa_weekday() . ' ' . jdate('long') . '، ساعت ' . jdate('time')) ?></span>
                </div>
            </div>

            <div class="bento stagger">
                <?= partial('now-card', ['b' => $b, 'now' => $now, 'class' => 's-8']) ?>
                <?php if ($g): ?>
                    <a class="course-card c-pink tile tile-green s-4" href="<?= e(url('/county/' . $selected['slug'] . '?tab=elec')) ?>">
                        <div class="course-meta"><span class="course-icon"><?= hi('ti-leaf') ?></span><span class="ellipsis">بهترین زمان امروز</span><span class="rating">برآورد</span></div>
                        <div class="tile-v num"><?= e(fa_hour($g['from'])) ?><small>تا</small><?= e(fa_hour($g['to'])) ?></div>
                        <div class="tile-line"><?= $g['past'] ? 'بازهٔ امروز گذشته است؛ فردا هم حدود همین ساعت‌ها مناسب است' : 'لباسشویی و اتو را برای این ساعت‌ها بگذارید' ?></div>
                        <div class="course-foot"><span><?= e($b['act']) ?></span></div>
                    </a>
                <?php endif; ?>
                <?php foreach ($tiles as [$key, $tint, $ic, $label, $value, $unit, $word, $src, $level, $pct]): ?>
                    <a class="course-card <?= e($tint) ?> tile <?= e($span) ?>" href="<?= e(url('/county/' . $selected['slug'] . '?tab=' . $key)) ?>"<?= $level ? ' data-level="' . e($level) . '"' : '' ?>>
                        <div class="course-meta"><span class="course-icon"><?= hi($ic) ?></span><span class="ellipsis"><?= e($label) ?></span><span class="rating"><?= e($src) ?></span></div>
                        <div class="tile-v num"><?= e($value) ?><?php if ($unit !== ''): ?><small><?= e($unit) ?></small><?php endif; ?></div>
                        <div class="course-foot">
                            <span><?php if ($level): ?><span class="lv-dot"></span> <?php endif; ?><?= e($word) ?></span>
                            <?php if ($pct !== null): ?><span class="course-bar" aria-hidden="true"><i style="width: <?= e((string) max(4, min(100, (int) $pct))) ?>%;"></i></span><?php endif; ?>
                        </div>
                    </a>
                <?php endforeach; ?>
                <?= partial('curve-card', ['charts' => $charts, 'uid' => 'home-curve', 'class' => 's-12', 'heading' => 'بار برق ' . $name]) ?>
            </div>

            <div class="dash-courses home-provinces">
                <div class="row between section-row">
                    <h2 class="dash-section">وضعیت برق استان‌ها</h2>
                    <button class="btn sm quiet" type="button" data-expand-grid><span data-expand-label>همهٔ <?= e(fa_digits(count($counties))) ?> استان</span><?= hi('chevron-left', 'sm') ?></button>
                </div>
                <nav class="cat-list" aria-label="فیلتر استان‌ها با وضعیت برق" data-filter>
                    <?php foreach ($levels as $i => [$key, $ic, $label]): ?>
                        <button class="cat-btn<?= $i === 0 ? ' active' : '' ?>" type="button" aria-pressed="<?= $i === 0 ? 'true' : 'false' ?>" data-filter-level="<?= e($key) ?>"><i><?= hi($ic) ?></i><?= e($label) ?></button>
                    <?php endforeach; ?>
                </nav>
                <section class="course-grid" aria-label="استان‌ها" data-course-grid>
                    <?php foreach ($sorted as $i => $c): $cb = $board[$c['slug']]; ?>
                        <a class="course-card <?= e(['c-pink', 'c-peach', 'c-lavender', 'c-mint'][$i % 4]) ?><?= $i >= 4 ? ' is-extra' : '' ?><?= $c['slug'] === $selected['slug'] ? ' is-selected' : '' ?>" href="<?= e($cb['url']) ?>" data-level="<?= e($c['elec_level']) ?>">
                            <div class="course-meta">
                                <span class="course-icon"><?= hi('ti-bolt') ?></span>
                                <span class="lv-dot"></span><span class="ellipsis"><?= e($cb['skyWord']) ?><?= $c['slug'] === $selected['slug'] ? '، استان شما' : '' ?></span>
                                <?php if (!$cb['tempDemo']): ?><span class="rating"><?= hi('ti-temperature', 'sm') ?><?= e(fa_digits($cb['temp'])) ?>°</span><?php endif; ?>
                            </div>
                            <h3><?= e($c['name']) ?></h3>
                            <div class="course-foot">
                                <span><?= e(fa_digits($cb['ratio'])) ?>٪ ظرفیت، برآورد</span>
                                <span class="course-bar" aria-hidden="true"><i style="width: <?= e((string) max(4, min(100, $cb['ratio']))) ?>%;"></i></span>
                            </div>
                        </a>
                    <?php endforeach; ?>
                    <div class="empty hidden" data-filter-empty><?= hi('circle-check') ?><div>هیچ استانی در این وضعیت نیست</div></div>
                </section>
            </div>

            <div class="bento home-more">
                <?php if (($mapKey ?? '') !== ''): ?>
                    <div class="card map-card s-12">
                        <h3><?= hi('ti-map-2') ?>نقشهٔ استان‌ها</h3>
                        <div class="card-actions small text-2 hide-m">برای دیدن شهرستان‌ها بزرگ‌نمایی کنید</div>
                        <?= ui('map', ['key' => $mapKey, 'mode' => 'province', 'features' => $features, 'label' => 'نقشهٔ استان‌های ایران', 'class' => 'map-home']) ?>
                    </div>
                <?php endif; ?>
                <div class="card s-12">
                    <h3><?= hi('message-square-text') ?>پرسش از دستیار</h3>
                    <form class="col" action="<?= e(url('/assistant')) ?>" method="get">
                        <div class="ask-box">
                            <input class="inp" name="q" aria-label="پرسش از دستیار" placeholder="مثلاً الان لباسشویی را روشن کنم؟" maxlength="300" autocomplete="off">
                            <button class="btn" type="submit" aria-label="ارسال"><?= hi('send', 'sm') ?></button>
                        </div>
                        <div class="chip-row">
                            <?php foreach (['الان لباسشویی را روشن کنم؟', 'امروز چه ساعتی اتو کنم؟', 'هوا برای بیرون رفتن مناسب است؟', 'وضعیت برق ' . $name . ' چطور است؟'] as $q): ?>
                                <a class="chip" href="<?= e(url('/assistant?q=' . rawurlencode($q))) ?>"><?= e($q) ?></a>
                            <?php endforeach; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <aside class="home-panel" aria-label="پنل استان">
            <section class="profile">
                <div class="ava profile-photo"><?= e(mb_substr($name, 0, 1)) ?></div>
                <h2 class="profile-name"><a href="<?= e($b['url']) ?>"><?= e($name) ?></a></h2>
                <div class="profile-meta">برق <?= e($b['skyWord']) ?>، گاز <?= e($b['gasWord']) ?><?= $b['aqiDemo'] ? '' : '، هوا ' . e($b['aqiWord']) ?></div>
            </section>
            <button class="pill-row" type="button" data-open-modal="more-sheet">
                <?= hi('pin') ?>
                <?php if ($loc): ?>
                    <strong class="ellipsis"><?= e($loc['city'] !== '' ? $loc['city'] : $loc['province']) ?></strong><span class="tiny muted"><?= e($srcWord[$loc['source']] ?? '') ?></span>
                <?php else: ?>
                    <span>تشخیص موقعیت من</span>
                <?php endif; ?>
                <span class="grow"></span><?= hi('chevron-left', 'sm') ?>
            </button>

            <section class="panel-sec" aria-label="هشدارها">
                <div class="panel-sec-head"><span>هشدارهای فعال</span><?php if ($alerts !== []): ?><span class="good-result num"><?= e(fa_digits(count($alerts))) ?></span><?php endif; ?></div>
                <?php if ($alerts === []): ?>
                    <div class="panel-calm"><?= hi('circle-check') ?><span>هشدار فعالی وجود ندارد</span></div>
                <?php else: ?>
                    <div class="list">
                        <?php foreach (array_slice($alerts, 0, 4) as $a): ?>
                            <a class="list-item click panel-alert" href="<?= e(url('/alerts')) ?>" data-level="<?= e($a['level']) ?>">
                                <span class="lv-dot"></span>
                                <span class="grow"><span class="ellipsis"><?= e($a['title']) ?></span><span class="tiny muted"><?= e(($a['county_name'] ?? 'کل کشور') . '، ' . jdate('datetime', $a['starts_at'])) ?></span></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                    <?php if (count($alerts) > 4): ?><a class="btn sm quiet block" href="<?= e(url('/alerts')) ?>">همهٔ <?= e(fa_digits(count($alerts))) ?> هشدار</a><?php endif; ?>
                <?php endif; ?>
            </section>

            <h3 class="my-courses-title">من همراهم</h3>
            <?= partial('support-card', ['b' => $b]) ?>
        </aside>
    </div>
</div>
<?php endif; ?>
