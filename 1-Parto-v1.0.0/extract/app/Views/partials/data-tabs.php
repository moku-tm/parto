<?php
$items = [
    'all'       => ['همه', panel_path('/data')],
    'peaks'     => ['پیک', panel_path('/data/peaks')],
    'weather'   => ['هواشناسی', panel_path('/data/weather')],
    'normals'   => ['نرمال اقلیمی', panel_path('/data/normals')],
    'model'     => ['مدل', panel_path('/data/model')],
    'temp-peak' => ['دما و پیک', panel_path('/data/temp-peak')],
];
$current = $tab ?? 'all';
?>
<nav class="tabs data-tabs" aria-label="بخش‌های داده">
    <?php foreach ($items as $k => [$label, $href]): $on = $k === $current; ?>
        <a class="tab<?= $on ? ' active' : '' ?>" href="<?= e(url($href)) ?>"<?= $on ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
</nav>
