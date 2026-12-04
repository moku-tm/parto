<?php
$series = array_values($series ?? []);
if (count($series) < 2) {
    return;
}
$compare = array_values($compare ?? []);
$hasCompare = count($compare) === count($series);
$w = 640;
$h = 200;
$padT = 12;
$padB = 8;
$values = array_column($series, 1);
if ($hasCompare) {
    $values = array_merge($values, array_filter($compare, fn ($v) => $v !== null));
}
$min = min($values);
$max = max($values);
if ($max - $min < 0.001) {
    $max += 1;
    $min -= 1;
}
$n = count($series);
$x = fn (int $i) => round($i / ($n - 1) * $w, 2);
$y = fn (float $v) => round($padT + ($max - $v) / ($max - $min) * ($h - $padT - $padB), 2);
$pts = [];
foreach ($series as $i => $p) {
    $pts[] = $x($i) . ',' . $y((float) $p[1]);
}
$line = implode(' ', $pts);
$area = '0,' . $h . ' ' . $line . ' ' . $w . ',' . $h;
$line2 = '';
if ($hasCompare) {
    $p2 = [];
    foreach ($compare as $i => $v) {
        if ($v !== null) {
            $p2[] = $x($i) . ',' . $y((float) $v);
        }
    }
    $line2 = implode(' ', $p2);
}
$last = $series[$n - 1];
$top = 0;
foreach ($series as $i => $p) {
    if ($p[1] > $series[$top][1]) {
        $top = $i;
    }
}
$ticks = array_values(array_unique(array_map(fn ($k) => (int) round($k * ($n - 1) / 5), range(0, 5))));
$fmt = fn (float $v) => fa_number($v, abs($v) >= 1000 || abs($v - round($v)) < 0.05 ? 0 : 1);
$unit = $unit ?? '';
?>
<figure class="data-chart<?= $hasCompare ? ' has-compare' : '' ?>" role="img" aria-label="<?= e(($label ?? 'نمودار') . '، کمینه ' . $fmt($min) . ' و بیشینه ' . $fmt($max) . ' ' . $unit) ?>">
    <div class="dc-top">
        <div class="dc-now"><b class="num"><?= e($fmt((float) $last[1])) ?></b> <bdi class="muted small"><?= e($unit) ?></bdi><span class="muted small">، <?= e($last[2]) ?></span></div>
        <div class="dc-max muted small num">بیشینه <?= e($fmt((float) $series[$top][1])) ?>، <?= e($series[$top][2]) ?></div>
    </div>
    <div class="dc-plot">
        <svg viewBox="0 0 <?= $w ?> <?= $h ?>" preserveAspectRatio="none" aria-hidden="true" focusable="false">
            <line class="dc-grid" x1="0" x2="<?= $w ?>" y1="<?= $y($max) ?>" y2="<?= $y($max) ?>"></line>
            <line class="dc-grid" x1="0" x2="<?= $w ?>" y1="<?= $y($min) ?>" y2="<?= $y($min) ?>"></line>
            <?php if (!$hasCompare): ?><polygon class="dc-area" points="<?= e($area) ?>"></polygon><?php endif; ?>
            <polyline class="dc-line" points="<?= e($line) ?>"></polyline>
            <?php if ($line2 !== ''): ?><polyline class="dc-line2" points="<?= e($line2) ?>"></polyline><?php endif; ?>
        </svg>
        <span class="dc-dot" style="left: 100%; top: <?= e((string) round($y((float) $last[1]) / $h * 100, 2)) ?>%;"></span>
        <span class="dc-axis dc-axis-max num"><?= e($fmt($max)) ?></span>
        <span class="dc-axis dc-axis-min num"><?= e($fmt($min)) ?></span>
    </div>
    <div class="dc-labels num" aria-hidden="true">
        <?php foreach ($ticks as $k): ?><span style="left: <?= e((string) round($k / ($n - 1) * 100, 2)) ?>%;"><?= e($series[$k][0]) ?></span><?php endforeach; ?>
    </div>
    <?php if ($hasCompare): ?>
        <div class="dc-legend small muted">
            <span><i class="dc-key"></i><?= e($seriesLabel ?? 'واقعی') ?></span>
            <span><i class="dc-key dc-key2"></i><?= e($compareLabel ?? 'مقایسه') ?></span>
        </div>
    <?php endif; ?>
</figure>
