<?php
$levels = ['red', 'orange', 'yellow', 'green'];
$levelCount = array_fill_keys($levels, 0);
foreach ($counties as $c) {
    $lv = isset($levelCount[$c['elec_level'] ?? '']) ? $c['elec_level'] : 'green';
    $levelCount[$lv]++;
}
$sorted = $counties;
usort($sorted, fn ($a, $b) => (float) ($b['ratio'] ?? 0) <=> (float) ($a['ratio'] ?? 0));
?>
<header class="a-head">
    <h1>نقشهٔ ایران</h1>
    <p class="muted">برق، گاز، دما و هوای استان‌های ایران؛ لایه را از روی نقشه عوض کنید و روی هر استان بزنید</p>
</header>

<div class="map-page" data-ui="map-page">
    <ul class="map-levels" aria-label="تعداد استان‌ها در هر سطح بار برق">
        <?php foreach ($levels as $level): ?>
            <li class="map-level" data-level="<?= e($level) ?>">
                <i aria-hidden="true"></i>
                <span class="map-level-word"><?= e(sky_word($level)) ?></span>
                <b class="map-level-num num"><?= e(fa_digits($levelCount[$level])) ?></b>
                <small>استان</small>
            </li>
        <?php endforeach; ?>
    </ul>

    <div class="map-body">
        <div class="map-main">
            <?= ui('map', ['key' => $mapKey, 'mode' => 'province', 'features' => $features, 'settingsUrl' => can_edit() ? url('/admin/settings') : null, 'class' => 'map-admin']) ?>
            <p class="muted xs map-source"><?= e(grid_basis_line($sources['grid'])) ?>. استان‌ها: API تقسیمات کشوری نشان. جمعیت: Wikidata</p>
        </div>

        <aside class="card map-side">
            <details class="map-list" open data-map-list>
                <summary>
                    <span class="map-list-title">استان‌ها به ترتیب بار</span>
                    <span class="muted xs num"><?= e(fa_digits(count($sorted))) ?> استان</span>
                    <?= icon('ti-chevron-down', 'icon-sm') ?>
                </summary>
                <ul class="map-rows">
                    <?php foreach ($sorted as $c): ?>
                        <li><button class="map-row" type="button" data-county="<?= e($c['slug']) ?>"><span class="map-row-dot" data-level="<?= e($c['elec_level']) ?>" aria-hidden="true"></span><span class="grow"><?= e($c['name']) ?></span><span class="num"><?= e(fa_digits(round($c['ratio']))) ?>٪</span></button></li>
                    <?php endforeach; ?>
                </ul>
            </details>
        </aside>
    </div>

    <dialog class="modal sheet" id="county-sheet" aria-labelledby="county-sheet-title">
        <div class="modal-head"><h2 id="county-sheet-title" data-f="name">استان</h2><button class="btn-icon" type="button" data-close-modal aria-label="بستن"><?= icon('ti-x') ?></button></div>
        <div class="rings rings-admin">
            <div class="ring-cell"><div class="ring-wrap" data-f="ringElec"><?= ring(0, 'green') ?><span class="ring-num num"><b data-f="ratio">۰</b><small>٪</small></span></div><span class="ring-name">برق</span><span class="ring-word" data-f="word"></span></div>
            <div class="ring-cell"><div class="ring-wrap" data-f="ringGas"><?= ring(0, 'green') ?><span class="ring-num num"><b data-f="gas">۰</b></span></div><span class="ring-name">فشار گاز</span><span class="ring-word" data-f="gasWord"></span></div>
        </div>
        <div class="map-sheet-grid">
            <div><b class="num" data-f="temp"></b><span>دما، درجه</span></div>
            <div><b class="num" data-f="aqi"></b><span>شاخص هوا، <i data-f="aqiWord"></i></span></div>
            <div><b class="num" data-f="load"></b><span>بار برآوردی، مگاوات</span></div>
            <div><b class="num" data-f="capacity"></b><span>ظرفیت، مگاوات</span></div>
        </div>
        <?php if (can_edit()): ?><a class="btn btn-primary btn-block mt-16" data-f="alertUrl" href="<?= e(url('/admin/alerts')) ?>"><?= icon('ti-send', 'icon-sm') ?>ارسال هشدار به محله</a><?php endif; ?>
    </dialog>
    <script type="application/json" data-map-page><?= json_encode(['alerts' => panel_url('/alerts?county='), 'counties' => array_column($features['features'], 'properties')], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
</div>
