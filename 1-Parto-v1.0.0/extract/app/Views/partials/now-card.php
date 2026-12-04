<?php
$compact = !empty($compact);
?>
<section class="now-card <?= e($now['tint']) ?><?= $compact ? ' is-compact' : '' ?><?= !empty($class) ? ' ' . e($class) : '' ?>" data-level="<?= e($b['level']) ?>" aria-label="وضعیت مصرف برق">
    <div class="now-top">
        <span class="course-icon"><?= hi($now['icon']) ?></span>
        <span class="now-q">زمان روشن کردن وسایل پرمصرف</span>
        <span class="rating">برآورد</span>
    </div>
    <h2 class="now-title"><?= e($now['title']) ?></h2>
    <p class="now-line"><?= e($now['line']) ?></p>
    <div class="now-meta">
        <div class="now-num">
            <b class="num"><?= e(fa_digits($b['ratio'])) ?>٪</b>
            <span>از ظرفیت شبکه، <?= e($b['skyWord']) ?></span>
            <span class="course-bar" aria-hidden="true"><i style="width: <?= e((string) max(4, min(100, $b['ratio']))) ?>%;"></i></span>
        </div>
        <?php if ($now['when'] !== null): ?>
            <div class="now-num">
                <b class="num"><?= e($now['when']) ?></b>
                <span>بهترین زمان در ۲۴ ساعت آینده</span>
            </div>
        <?php endif; ?>
        <?php if (!$compact && $now['peak'] !== null): ?>
            <div class="now-num">
                <b class="num"><?= e($now['peak']) ?></b>
                <span>اوج بار پیش‌بینی‌شده</span>
            </div>
        <?php endif; ?>
    </div>
    <?php if (!$compact): ?>
        <div class="now-actions">
            <a class="btn sm" href="<?= e(url('/assistant?q=' . rawurlencode('الان لباسشویی را روشن کنم؟'))) ?>"><?= hi('message-square-text', 'sm') ?>پرسش از دستیار</a>
            <a class="btn sm on-card" href="<?= e($b['url']) ?>"><?= hi('chart-line', 'sm') ?>جزئیات <?= e($b['name']) ?></a>
        </div>
    <?php endif; ?>
</section>
