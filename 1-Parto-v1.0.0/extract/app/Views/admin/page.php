<header class="a-head">
    <h1><?= e($title) ?></h1>
    <p class="muted">این بخش در نسخهٔ بعد کامل می‌شه</p>
</header>
<section class="card">
    <?= partial('empty', ['icon' => $icon, 'title' => $emptyTitle, 'text' => $emptyText, 'soon' => true]) ?>
</section>
