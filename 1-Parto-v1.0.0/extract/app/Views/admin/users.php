<header class="a-head">
    <h1>آمار کاربران</h1>
    <p class="muted"><?= e($range->label()) ?>، همه از دادهٔ واقعی پایگاه داده</p>
</header>

<section class="card users-filter">
    <?= ui('date-range', ['range' => $range, 'action' => url('/admin/users')]) ?>
    <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/users/export?' . http_build_query($exportQuery))) ?>" data-no-spa download><?= icon('ti-download', 'icon-sm') ?>خروجی نظرسنجی (CSV)</a>
</section>

<section class="users-stats" aria-label="خلاصه">
    <?= ui('stat', ['value' => $visitors, 'label' => 'بازدیدکنندهٔ یکتا', 'trend' => array_values($visitorDaily), 'foot' => fa_number($views) . ' بازدید صفحه']) ?>
    <?= ui('stat', ['value' => $support, 'label' => '«من همراهم»', 'trend' => array_values($supportDaily), 'foot' => 'از ابتدا ' . fa_number($supportAll) . ' نفر', 'highlight' => true]) ?>
    <?= ui('stat', ['value' => $surveys, 'label' => 'پاسخ نظرسنجی', 'foot' => 'از ابتدا ' . fa_number($surveysAll) . ' پاسخ']) ?>
    <?= ui('stat', ['value' => $recommend, 'decimals' => 1, 'unit' => 'از ۵', 'label' => 'میانگین تمایل به معرفی', 'foot' => $surveys > 0 ? 'بر پایهٔ ' . fa_number($surveys) . ' پاسخ' : 'هنوز پاسخی نیست']) ?>
</section>

<div class="users-grid">
    <section class="card">
        <h2>بازدید و همراهی روزانه</h2>
        <div class="day-table mt-16" role="table" aria-label="آمار روزانه">
            <div class="day-row day-head" role="row"><span role="columnheader">روز</span><span role="columnheader">بازدیدکننده</span><span role="columnheader">من همراهم</span></div>
            <?php foreach (array_reverse(array_keys($visitorDaily)) as $day): ?>
                <div class="day-row" role="row">
                    <span role="cell"><?= e(jdate('long', $day)) ?></span>
                    <span role="cell" class="num"><?= e(fa_number($visitorDaily[$day])) ?></span>
                    <span role="cell" class="num"><?= e(fa_number($supportDaily[$day] ?? 0)) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="card">
        <h2>«من همراهم» به تفکیک استان</h2>
        <div class="mt-16"><?= ui('bar-list', ['items' => $supportByCounty, 'percent' => true, 'empty' => 'در این بازه کسی همراه نشده']) ?></div>
        <h2 class="mt-24">صفحه‌های پربازدید</h2>
        <div class="mt-16"><?= ui('bar-list', ['items' => $topPaths, 'empty' => 'بازدیدی ثبت نشده']) ?></div>
    </section>
</div>

<section class="card mt-24">
    <div class="row between">
        <h2>نتیجهٔ نظرسنجی</h2>
        <span class="chip num"><?= e(fa_number($surveys)) ?> پاسخ</span>
    </div>
    <?php if ($surveys === 0): ?>
        <?= ui('empty-state', ['icon' => 'ti-checklist', 'title' => 'هنوز پاسخی در این بازه نیست', 'text' => 'لینک نظرسنجی را با کاربران به اشتراک بگذارید.', 'action' => 'باز کردن نظرسنجی', 'href' => url('/survey')]) ?>
    <?php else: ?>
        <div class="survey-grid mt-16">
            <?php foreach ($breakdown as $block): ?>
                <div class="survey-q">
                    <h3><?= e($block['title']) ?></h3>
                    <?= ui('bar-list', ['items' => $block['items'], 'total' => $surveys, 'percent' => true]) ?>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if ($ideas): ?>
            <h3 class="mt-24">پیشنهادهای کاربران</h3>
            <ul class="ideas mt-16">
                <?php foreach ($ideas as $idea): ?>
                    <li><p><?= e($idea['idea']) ?></p><span class="muted xs"><?= e($countyNames[$idea['county_slug']] ?? 'بی‌نام') ?>، <?= e(time_ago($idea['created_at'])) ?></span></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    <?php endif; ?>
</section>
