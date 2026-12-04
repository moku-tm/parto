<?php
$items = $items ?? [];
$total = $total ?? array_sum(array_column($items, 'value'));
$max = max(1, ...array_map(fn ($item) => (int) $item['value'], $items ?: [['value' => 1]]));
?>
<ul class="bar-list"<?= !empty($label) ? ' aria-label="' . e($label) . '"' : '' ?>>
    <?php foreach ($items as $item):
        $share = $total > 0 ? $item['value'] / $total * 100 : 0;
    ?>
        <li class="bar-row">
            <span class="bar-name"><?= e($item['label']) ?></span>
            <span class="bar-track"><span class="bar-fill" style="--bar: <?= round($item['value'] / $max * 100, 1) ?>%"></span></span>
            <span class="bar-val num"><?= e(fa_number($item['value'])) ?><?php if (!empty($percent)): ?> <small><?= e(fa_number($share)) ?>٪</small><?php endif; ?></span>
        </li>
    <?php endforeach; ?>
    <?php if (!$items): ?><li class="bar-empty"><?= e($empty ?? 'هنوز داده‌ای نیست') ?></li><?php endif; ?>
</ul>
