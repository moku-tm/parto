<div class="empty">
    <?php if (!empty($badge)): ?><span class="chip chip-demo"><?= e($badge) ?></span><?php endif; ?>
    <div class="empty-icon"><?= icon($icon ?? 'ti-sparkles') ?></div>
    <h2><?= e($title ?? '') ?></h2>
    <?php if (!empty($text)): ?><p><?= e($text) ?></p><?php endif; ?>
    <?php if (!empty($action) && !empty($href)): ?>
        <a class="btn btn-primary mt-8" href="<?= e($href) ?>"><?= e($action) ?></a>
    <?php endif; ?>
</div>
