<?php
$payload = [
    'points' => array_map(fn ($p) => [round((float) $p[0], 1), (int) $p[1], jdate('long', $p[2])], $points),
    'x'      => 'میانگین دمای روزانه (°C)',
    'y'      => 'پیک سراسری (مگاوات)',
];
$strength = function (?float $r): string {
    if ($r === null) {
        return '';
    }
    $a = abs($r);
    $word = $a >= 0.7 ? 'قوی' : ($a >= 0.4 ? 'متوسط' : ($a >= 0.2 ? 'ضعیف' : 'ناچیز'));
    return 'همبستگی ' . $word . ($r >= 0 ? ' و هم‌جهت' : ' و خلاف جهت');
};
?>
<header class="a-head">
    <h1>دما و پیک</h1>
    <p class="muted">رابطهٔ میانگین دمای روزانه با پیک شبکهٔ سراسری در روزهایی که هر دو داده را دارند.</p>
</header>
<?= partial('data-tabs', ['tab' => 'temp-peak']) ?>

<?php if (count($points) < 3): ?>
    <section class="card mt-16">
        <?= partial('empty', ['icon' => 'ti-temperature', 'title' => count($points) === 0 ? 'روز مشترکی پیدا نشد' : 'روزهای مشترک برای نمودار کم است', 'text' => 'این نمودار روزهایی را لازم دارد که هم پیک سراسری ثبت شده باشد و هم دمای ساعتی تهران یا کرج. فایل هواشناسی ساعتی همان بازهٔ پیک‌ها را بارگذاری کنید.', 'action' => 'بارگذاری هواشناسی', 'actionUrl' => '/admin/data?kind=weather']) ?>
    </section>
<?php else: ?>
    <section class="data-sum mt-16" aria-label="خلاصه">
        <div class="card data-num"><span class="muted small">روزهای مشترک</span><b class="num"><?= e(fa_number(count($points))) ?></b><span class="muted small">هر نقطه یک روز</span></div>
        <div class="card data-num"><span class="muted small">ضریب همبستگی پیرسون</span><b class="num" dir="ltr"><?= $r === null ? '—' : e(($r < 0 ? '−' : '') . fa_number(abs($r), 2)) ?></b><span class="muted small"><?= e($strength($r)) ?></span></div>
        <div class="card data-num"><span class="muted small">بازهٔ دما</span><b class="num"><bdi><?= e(fa_number(min(array_column($points, 0)), 1) . ' تا ' . fa_number(max(array_column($points, 0)), 1)) ?></bdi></b><span class="muted small">درجهٔ سانتی‌گراد</span></div>
        <div class="card data-num"><span class="muted small">بازهٔ پیک</span><b class="num"><bdi><?= e(fa_number(min(array_column($points, 1))) . ' تا ' . fa_number(max(array_column($points, 1)))) ?></bdi></b><span class="muted small">مگاوات</span></div>
    </section>
    <section class="card mt-16">
        <h2>میانگین دمای روزانه در برابر پیک سراسری</h2>
        <div class="scatter mt-16" data-scatter role="img" aria-label="نمودار پراکندگی <?= e(fa_number(count($points))) ?> روز، ضریب همبستگی <?= e($r === null ? 'نامشخص' : fa_number($r, 2)) ?>">
            <script type="application/json" data-scatter-data><?= json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
        </div>
        <p class="muted small mt-8">دمای روزانه میانگین دمای ساعتی <?= e(implode(' و ', $cities)) ?> از جدول هواشناسی است و پیک از جدول پیک سراسری. همبستگی علیت را نشان نمی‌دهد.</p>
    </section>
<?php endif; ?>

<?php if ($uploads !== []): ?>
    <section class="card mt-16">
        <h2>فایل‌های پشت این نمودار</h2>
        <?= partial('data-uploads', ['uploads' => $uploads]) ?>
    </section>
<?php endif; ?>
