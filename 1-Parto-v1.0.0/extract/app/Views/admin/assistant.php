<?php
$verdicts = ['go' => ['آره', 'green'], 'wait' => ['صبر', 'yellow'], 'avoid' => ['نه', 'red'], 'info' => ['اطلاع', '']];
$intentNames = ['elec' => 'وسیلهٔ برقی', 'gas' => 'گاز و گرمایش', 'air' => 'کیفیت هوا', 'time' => 'بهترین ساعت', 'alert' => 'هشدار', 'temp' => 'دما', 'national' => 'شبکهٔ سراسری', 'saving' => 'صرفه‌جویی', 'status' => 'وضعیت', 'bill' => 'بررسی قبض'];
$share = $stats['total'] > 0 ? round($stats['agent'] / $stats['total'] * 100) : 0;
?>
<header class="a-head">
    <h1>دستیار</h1>
    <p class="muted">پرسش‌هایی که مردم از دستیار پرتو پرسیده‌اند، بدون هیچ اطلاعات هویتی</p>
</header>

<section class="card users-filter">
    <span class="chip" data-level="<?= $configured ? 'green' : 'yellow' ?>"><?= $configured ? 'ایجنت با مدل زبانی' : 'حالت قاعده‌محور' ?></span>
    <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/settings')) ?>"><?= icon('ti-settings', 'icon-sm') ?>تنظیمات مدل</a>
    <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/assistant/export')) ?>" data-no-spa download><?= icon('ti-download', 'icon-sm') ?>خروجی پرسش‌ها (CSV)</a>
</section>

<section class="users-stats" aria-label="خلاصه">
    <?= ui('stat', ['value' => $stats['today'], 'label' => 'پرسش امروز', 'foot' => 'از ابتدا ' . fa_number($stats['total']) . ' پرسش', 'highlight' => true]) ?>
    <?= ui('stat', ['value' => $stats['people'], 'label' => 'پرسش‌کنندهٔ یکتا']) ?>
    <?= ui('stat', ['value' => $share, 'unit' => '٪', 'label' => 'جواب با مدل زبانی', 'foot' => fa_number($stats['agent']) . ' پرسش']) ?>
    <?= ui('stat', ['value' => $stats['latency'], 'unit' => 'ms', 'label' => 'میانگین زمان پاسخ']) ?>
</section>

<div class="users-grid">
    <section class="card">
        <h2>موضوع پرسش‌ها</h2>
        <?php $items = []; foreach ($intents as $k => $n) { $items[] = ['label' => $intentNames[$k] ?? $k, 'value' => (int) $n]; } ?>
        <div class="mt-16"><?= ui('bar-list', ['items' => $items, 'percent' => true, 'empty' => 'هنوز پرسشی ثبت نشده']) ?></div>
    </section>
    <section class="card">
        <h2>نمونهٔ پرسش‌ها برای آزمون</h2>
        <ul class="list mt-16 small">
            <?php foreach (['الان لباسشویی روشن کنم؟', 'امروز کی اتو کنم؟', 'هوای الان برای بیرون رفتن خوبه؟', 'وضع برق استانم چطوره؟', 'بخاری رو چند درجه بذارم؟'] as $q): ?>
                <li class="list-item"><a href="<?= e(url('/assistant?q=' . rawurlencode($q))) ?>" target="_blank" rel="noopener"><?= e($q) ?></a></li>
            <?php endforeach; ?>
        </ul>
    </section>
</div>

<section class="card mt-24">
    <div class="row between">
        <h2>آخرین پرسش‌ها</h2>
        <span class="chip num"><?= e(fa_number(count($rows))) ?></span>
    </div>
    <?php if ($rows === []): ?>
        <?= ui('empty-state', ['icon' => 'ti-sparkles', 'title' => 'هنوز کسی از دستیار نپرسیده', 'text' => 'صفحهٔ دستیار را باز کنید و یکی از پرسش‌های نمونه را امتحان کنید.', 'action' => 'باز کردن دستیار', 'href' => url('/assistant')]) ?>
    <?php else: ?>
        <div class="a-table-wrap mt-16">
            <table class="a-table">
                <thead><tr><th>زمان</th><th>استان</th><th>پرسش</th><th>موضوع</th><th>حکم</th><th>پاسخ</th><th>حالت</th><th>زمان پاسخ</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $r): [$vw, $vl] = $verdicts[$r['verdict']] ?? ['اطلاع', '']; ?>
                    <tr>
                        <td><span class="num"><?= e(jdate('datetime', $r['created_at'])) ?></span><small class="muted"><?= e(miladi_date($r['created_at'])) ?></small></td>
                        <td><?= e($names[$r['county_slug']] ?? (string) $r['county_slug']) ?></td>
                        <td><span class="a-title"><?= e($r['question']) ?></span></td>
                        <td><?= e($intentNames[$r['intent']] ?? $r['intent']) ?></td>
                        <td><span class="chip"<?= $vl !== '' ? ' data-level="' . e($vl) . '"' : '' ?>><?= e($vw) ?></span></td>
                        <td><small class="muted"><?= e(mb_substr((string) $r['answer'], 0, 140)) ?></small></td>
                        <td><?= $r['mode'] === 'agent' ? 'مدل زبانی' : 'قاعده' ?></td>
                        <td class="num"><?= e(fa_number((int) $r['latency_ms'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
