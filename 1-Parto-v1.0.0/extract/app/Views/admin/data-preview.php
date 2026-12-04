<?php
use App\Services\DatasetImport;

$kind = $meta['kind'];
$rows = $scan['sample'];
$rejected = (int) $scan['error_count'] + (int) $scan['duplicates'];
$valid = (int) $scan['valid'];
?>
<header class="a-head">
    <h1>پیش‌نمایش <?= e(DatasetImport::LABELS[$kind]) ?></h1>
    <p class="muted"><bdi><?= e($meta['file_name']) ?></bdi>، منبع <bdi><?= e($meta['source']) ?></bdi>، دریافت <?= e(jdate('long', $meta['fetched_at'])) ?><?= $kind === 'weather' ? '، زمان فایل ' . ($meta['tz'] === 'utc' ? 'UTC و به وقت تهران تبدیل شده' : 'به وقت تهران') : '' ?>. هنوز چیزی در پایگاه داده ثبت نشده.</p>
</header>
<?= partial('data-tabs', ['tab' => $kind]) ?>

<section class="data-sum mt-16" aria-label="خلاصهٔ فایل">
    <div class="card data-num"><span class="muted small">ردیف سالم</span><b class="num"><?= e(fa_number($valid)) ?></b><span class="muted small">از <?= e(fa_number((int) $scan['total'])) ?> ردیف داده<?= $scan['header'] ? '، بدون سربرگ' : '' ?></span></div>
    <div class="card data-num"><span class="muted small">تازه</span><b class="num"><?= e(fa_number((int) $scan['fresh'])) ?></b><span class="muted small">اضافه می‌شود</span></div>
    <div class="card data-num"><span class="muted small">موجود</span><b class="num"><?= e(fa_number((int) $scan['existing'])) ?></b><span class="muted small">به‌روز می‌شود اگر فرق داشته باشد</span></div>
    <div class="card data-num"><span class="muted small">ردشده</span><b class="num"><?= e(fa_number($rejected)) ?></b><span class="muted small"><?= $scan['duplicates'] > 0 ? e(fa_number((int) $scan['duplicates'])) . ' تکراری در فایل، ' : '' ?><?= e(fa_number((int) $scan['error_count'])) ?> نامعتبر</span></div>
</section>

<?php if ($scan['columns'] !== []): ?>
    <section class="card mt-16">
        <h2>نگاشت ستون‌ها</h2>
        <p class="muted small mt-8"><?= $scan['header'] ? 'از روی سربرگ فایل' : 'فایل سربرگ نداشت؛ ستون‌ها به ترتیب پیش‌فرض خوانده شدند' ?></p>
        <ul class="data-map mt-16">
            <?php foreach ($scan['columns'] as [$col, $field]): ?>
                <li class="<?= $field === null ? 'is-skip' : '' ?>"><bdi dir="auto" class="num"><?= e($col) ?></bdi><?= icon('ti-arrow-right', 'icon-sm data-map-arrow') ?><span><?= $field === null ? 'نادیده' : e($field) ?></span></li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>

<section class="card mt-16">
    <h2>ردیف‌های سالم</h2>
    <p class="muted small mt-8"><?= $valid > count($rows) ? 'بیست ردیف اول از ' . e(fa_number($valid)) . ' ردیف' : 'همهٔ ردیف‌ها' ?></p>
    <div class="a-table-wrap mt-16">
        <table class="a-table data-table">
            <thead><tr><th scope="col">خط</th><?php foreach (DatasetImport::DISPLAY[$kind] as $col): ?><th scope="col"><bdi><?= e($col) ?></bdi></th><?php endforeach; ?></tr></thead>
            <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr><td class="num muted"><?= e(fa_digits((int) ($r['_line'] ?? 0))) ?></td><?php foreach (DatasetImport::display($kind, $r) as $cell): ?><td class="num"><bdi><?= e($cell) ?></bdi></td><?php endforeach; ?></tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($kind === 'model'): ?><p class="muted small mt-8">مدل تازه پس از ثبت غیرفعال می‌ماند تا از جدول مدل‌ها فعالش کنید.</p><?php endif; ?>
</section>

<?php if ($scan['errors'] !== []): ?>
    <section class="card mt-16">
        <h2>ردیف‌های ردشده</h2>
        <?php if ((int) $scan['error_count'] > count($scan['errors'])): ?><p class="muted small mt-8"><?= e(fa_number(count($scan['errors']))) ?> مورد اول از <?= e(fa_number((int) $scan['error_count'])) ?></p><?php endif; ?>
        <ul class="data-errors mt-16">
            <?php foreach ($scan['errors'] as [$line, $msg]): ?>
                <li><span class="num muted">خط <?= e(fa_digits((int) $line)) ?></span><span><?= e($msg) ?></span></li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>

<div class="data-actions mt-16">
    <form method="post" action="<?= e(url('/admin/data/commit/' . $token)) ?>">
        <?= csrf_field() ?>
        <button class="btn btn-primary" type="submit"><?= icon('ti-check', 'icon-sm') ?>ثبت <?= e(fa_number($valid)) ?> ردیف</button>
    </form>
    <form method="post" action="<?= e(url('/admin/data/cancel/' . $token)) ?>">
        <?= csrf_field() ?>
        <button class="btn btn-ghost" type="submit">انصراف</button>
    </form>
</div>
