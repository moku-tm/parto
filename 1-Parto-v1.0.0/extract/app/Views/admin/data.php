<?php
use App\Services\DatasetImport;

$tints = ['peaks' => 'c-peach', 'weather' => 'c-lavender', 'normals' => 'c-mint', 'model' => 'c-pink'];
$range = function (string $k, array $s): string {
    $n = (int) ($s['n'] ?? 0);
    if ($n === 0) {
        return 'هنوز داده‌ای ثبت نشده';
    }
    return match ($k) {
        'peaks'   => fa_number($n) . ' روز، از ' . jdate('long', $s['first']) . ' تا ' . jdate('long', $s['last']),
        'weather' => fa_number($n) . ' ساعت در ' . fa_number((int) $s['provinces']) . ' استان، تا ' . jdate('long', $s['last']),
        'normals' => fa_number($n) . ' ردیف برای ' . fa_number((int) $s['provinces']) . ' استان' . ((int) ($s['hourly'] ?? 0) > 0 ? '، با دادهٔ ساعتی' : '') . (!empty($s['period']) ? '، دورهٔ ' . fa_digits($s['period']) : ''),
        'model'   => fa_number($n) . ' مدل برای ' . fa_number((int) $s['scopes']) . ' دامنه، ' . ((int) ($s['active'] ?? 0) > 0 ? fa_number((int) $s['active']) . ' فعال' : 'هیچ‌کدام فعال نیست'),
    };
};
$oldKind = \App\Core\Flash::old('kind', $kind);
$oldKind = DatasetImport::isKind($oldKind) ? $oldKind : 'peaks';
$oldTz = \App\Core\Flash::old('tz', 'tehran') === 'utc' ? 'utc' : 'tehran';
?>
<header class="a-head">
    <h1>داده‌ها</h1>
    <p class="muted">دادهٔ واقعی تیم داده با منبع و تاریخ دریافت. هر بارگذاری ردیف‌های تازه را اضافه و ردیف‌های موجود را به‌روز می‌کند و چیزی پاک نمی‌شود.</p>
</header>
<?= partial('data-tabs', ['tab' => 'all']) ?>

<?php if (!$ready): ?>
    <section class="card mt-16">
        <?= partial('empty', ['icon' => 'ti-database', 'title' => 'جدول‌های داده هنوز ساخته نشده‌اند', 'text' => 'از تنظیمات «اجرای مهاجرت» را بزنید تا جدول‌های تازه ساخته شوند.', 'action' => 'رفتن به تنظیمات', 'actionUrl' => '/admin/settings']) ?>
    </section>
<?php else: ?>
    <section class="data-kinds mt-16" aria-label="مجموعه‌های داده">
        <?php foreach (DatasetImport::LABELS as $k => $label): $s = $summary[$k] ?? []; $last = $latest[$k] ?? null; ?>
            <a class="course-card <?= e($tints[$k]) ?>" href="<?= e(panel_url('/data/' . $k)) ?>">
                <div class="course-meta"><span class="course-icon"><?= hi(DatasetImport::ICONS[$k]) ?></span><span class="ellipsis"><?= e($label) ?></span><span class="rating num"><?= e(fa_number((int) ($s['n'] ?? 0))) ?></span></div>
                <h3><?= e($range($k, $s)) ?></h3>
                <div class="course-foot"><span><?= $last ? e($last['source'] . '، دریافت ' . jdate('long', $last['fetched_at'])) : 'بارگذاری نشده' ?></span></div>
            </a>
        <?php endforeach; ?>
    </section>

    <div class="data-grid">
        <section class="card">
<?php if (can_edit()): ?>
            <h2>بارگذاری فایل</h2>
            <form method="post" action="<?= e(url('/admin/data/upload')) ?>" enctype="multipart/form-data" class="mt-16" data-ui="date-range">
                <?= csrf_field() ?>
                <div class="form-grid">
                    <div class="field">
                        <label for="dt-kind">نوع داده</label>
                        <div class="input-icon">
                            <select class="input" id="dt-kind" name="kind">
                                <?php foreach (DatasetImport::LABELS as $k => $label): ?><option value="<?= e($k) ?>"<?= $k === $oldKind ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
                            </select>
                            <?= icon('ti-chevron-down', 'icon icon-sm') ?>
                        </div>
                    </div>
                    <?= ui('field', ['name' => 'source', 'label' => 'منبع', 'value' => \App\Core\Flash::old('source', $oldKind === 'peaks' ? 'igmc.ir' : ''), 'placeholder' => 'مثلاً igmc.ir', 'required' => true, 'ltr' => true]) ?>
                    <?= ui('field', ['name' => 'fetched_at', 'label' => 'تاریخ دریافت از منبع (شمسی)', 'value' => \App\Core\Flash::old('fetched_at'), 'placeholder' => jdate('short'), 'numeric' => true, 'jalali' => true, 'required' => true]) ?>
                    <div class="field">
                        <label for="dt-tz">زمان فایل</label>
                        <div class="input-icon">
                            <select class="input" id="dt-tz" name="tz">
                                <option value="tehran"<?= $oldTz === 'tehran' ? ' selected' : '' ?>>به وقت تهران</option>
                                <option value="utc"<?= $oldTz === 'utc' ? ' selected' : '' ?>>UTC؛ به وقت تهران تبدیل می‌شود</option>
                            </select>
                            <?= icon('ti-chevron-down', 'icon icon-sm') ?>
                        </div>
                        <small class="muted xs">فقط برای هواشناسی ساعتی</small>
                    </div>
                    <?= partial('file-pick', ['id' => 'dt-file', 'name' => 'file', 'label' => 'فایل CSV یا JSON مدل', 'accept' => '.csv,.txt,.json,text/csv,application/json', 'required' => true, 'hint' => 'حداکثر ۸ مگابایت؛ ستون‌ها از روی سربرگ شناخته می‌شوند']) ?>
                </div>
                <div class="form-actions"><button class="btn btn-primary btn-sm" type="submit"><?= icon('ti-upload', 'icon-sm') ?>بررسی و پیش‌نمایش</button></div>
            </form>
            <?php else: ?>
            <h2>داده‌های پایه</h2>
            <p class="muted small mt-8">بارگذاری و ویرایش داده فقط با مدیر سامانه است؛ برای دیدن جزئیات هر نوع داده، کارت بالای صفحه را باز کنید.</p>
            <?php endif; ?>
            <h3 class="mt-24 small">نام ستون‌های پذیرفته</h3>
            <dl class="data-cols">
                <?php foreach (DatasetImport::FIELDS as $k => $fields): ?>
                    <div class="data-col-row">
                        <dt><?= e(DatasetImport::LABELS[$k]) ?></dt>
                        <dd>
                            <?php foreach ($fields as $f => [$title, $aliases]): $req = in_array($f, DatasetImport::REQUIRED[$k], true); ?>
                                <span class="data-col<?= $req ? ' is-req' : '' ?>" title="<?= e(implode('، ', $aliases)) ?>"><?= e($title) ?> <bdi class="muted" dir="ltr"><?= e($aliases[0]) ?></bdi></span>
                            <?php endforeach; ?>
                        </dd>
                    </div>
                <?php endforeach; ?>
            </dl>
            <p class="muted small mt-8">ستون‌های پررنگ لازم‌اند و ستون‌های ناشناخته نادیده گرفته می‌شوند. هواشناسی یک ستون زمان مثل <bdi dir="ltr">2026-09-01T13:00</bdi> یا تاریخ و ساعت جدا می‌پذیرد. مکان با نام استان، شهر یا نام لاتین مرکز استان. مدل به شکل <bdi dir="ltr">parto_model.json</bdi> هم پذیرفته است.</p>
        </section>

        <section class="card">
            <h2>بارگذاری‌های اخیر</h2>
            <?php if ($uploads === []): ?>
                <?= partial('empty', ['icon' => 'ti-upload', 'title' => 'هنوز فایلی بارگذاری نشده', 'text' => 'هر بارگذاری با منبع، تاریخ دریافت و شمار ردیف‌ها اینجا ثبت می‌شود.']) ?>
            <?php else: ?>
                <?= partial('data-uploads', ['uploads' => $uploads]) ?>
            <?php endif; ?>
        </section>
    </div>
<?php endif; ?>
