<?php
$decimals = $decimals ?? 0;
?>
<div class="<?= e(ui_class('stat', !empty($highlight) ? 'stat-hi' : '')) ?>">
    <div class="stat-num num"><?= count_up((float) ($value ?? 0), $decimals) ?><?php if (!empty($unit)): ?><small><?= e($unit) ?></small><?php endif; ?></div>
    <div class="stat-label"><?= e($label ?? '') ?></div>
    <?php if (!empty($trend)): ?><?= sparkline($trend) ?><?php endif; ?>
    <?php if (!empty($foot)): ?><div class="stat-foot num"><?= e($foot) ?></div><?php endif; ?>
</div>
