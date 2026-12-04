<?php
$tabs = [
    ['home', 'خانه', '/', 'ti-home', 'ri-home-5-fill'],
    ['alerts', 'هشدارها', '/alerts', 'ti-alert-triangle', 'ri-alarm-warning-fill'],
    ['support', 'من همراهم', '/support', 'ti-heart-handshake', 'ri-hand-heart-fill'],
    ['survey', 'نظرسنجی', '/survey', 'ti-checklist', 'ri-survey-fill'],
    ['assistant', 'هوش مصنوعی', '/assistant', 'ti-sparkles', 'ri-sparkling-2-fill'],
];
?>
<nav class="tabbar" aria-label="منوی اصلی" data-slider>
    <?php foreach ($tabs as [$key, $label, $href, $ic, $fill]): ?>
        <a href="<?= e(url($href)) ?>" data-nav-key="<?= e($key) ?>" class="tab<?= ($tab ?? '') === $key ? ' is-active' : '' ?>"<?= ($tab ?? '') === $key ? ' aria-current="page"' : '' ?>>
            <?= icon_state($ic, $fill, ($tab ?? '') === $key) ?>
            <span><?= e($label) ?></span>
        </a>
    <?php endforeach; ?>
</nav>
