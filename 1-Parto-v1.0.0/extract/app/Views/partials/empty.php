<?php
// دکمه‌های راه‌اندازی اتاق فرمان برای نقش‌های فقط‌مشاهده نمایش داده نمی‌شود
if (!empty($actionUrl) && str_starts_with((string) $actionUrl, '/admin') && !can_edit()) {
    $action = null;
    $text = 'مدیر سامانه هنوز این بخش را راه‌اندازی نکرده است.';
}
?>
<div class="empty">
    <?php if (!empty($soon)): ?><span class="chip chip-demo">به‌زودی</span><?php endif; ?>
    <div class="empty-icon"><?= icon($icon ?? 'ti-sparkles') ?></div>
    <h2><?= e($title) ?></h2>
    <?php if (!empty($text)): ?><p><?= e($text) ?></p><?php endif; ?>
    <?php if (!empty($action)): ?>
        <?php if (!empty($actionUrl)): ?>
            <a class="btn btn-primary mt-8" href="<?= e(url($actionUrl)) ?>"><?= e($action) ?></a>
        <?php else: ?>
            <button class="btn btn-primary mt-8" type="button" disabled><?= e($action) ?></button>
        <?php endif; ?>
    <?php endif; ?>
</div>
