<?php
$state = empty($real) ? 'missing' : (!empty($stale) ? 'stale' : 'fresh');
$words = ['fresh' => 'زنده', 'stale' => 'آخرین دادهٔ موجود', 'missing' => 'در انتظار داده'];
$levels = ['fresh' => 'green', 'stale' => 'yellow', 'missing' => 'orange'];
?>
<li class="source-row">
    <span class="source-dot" data-level="<?= e($levels[$state]) ?>" aria-hidden="true"></span>
    <span class="source-name"><b><?= e($name ?? '') ?></b><small class="ltr"><?= e($origin ?? '') ?></small></span>
    <span class="source-state"><span class="chip" data-level="<?= e($levels[$state]) ?>"><?= e($words[$state]) ?></span><?php if (!empty($at)): ?><small><?= e(time_ago((int) $at)) ?></small><?php endif; ?></span>
</li>
