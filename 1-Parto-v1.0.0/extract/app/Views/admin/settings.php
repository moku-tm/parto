<?php
$pending = array_filter($migrations, fn ($m) => $m['applied_at'] === null);
$required = array_filter($launch, fn ($c) => $c[3]);
$ready = count(array_filter($required, fn ($c) => $c[1]));
?>
<header class="a-head">
    <h1>تنظیمات</h1>
    <p class="muted">نسخه، به‌روزرسانی پایگاه داده و کارهای زمان‌بندی‌شده</p>
</header>

<div class="settings-grid">
    <section class="card launch-card">
        <div class="row between">
            <h2>آمادگی انتشار</h2>
            <span class="chip" data-level="<?= $ready === count($required) ? 'green' : 'yellow' ?>"><?= e(fa_number($ready)) ?> از <?= e(fa_number(count($required))) ?> مورد لازم</span>
        </div>
        <p class="muted small mt-8">پیش از فرستادن لینک سایت برای دیگران، موردهای لازم باید سبز باشند.</p>
        <ul class="launch-list mt-16">
            <?php foreach ($launch as [$label, $ok, $note, $must]): ?>
                <li class="<?= $ok ? 'is-ok' : ($must ? 'is-bad' : 'is-opt') ?>">
                    <?= icon($ok ? 'ti-check' : 'ti-x', 'icon-sm') ?>
                    <span><b><?= e($label) ?></b><small class="muted"><bdi><?= e($note) ?></bdi></small></span>
                    <?php if (!$must): ?><span class="muted xs">اختیاری</span><?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
        <p class="muted small mt-16">لینک پیش‌نمایش در تلگرام و واتس‌اپ: عنوان، توضیح و تصویر پرتو. <a href="<?= e(url('/sitemap.xml')) ?>" target="_blank" rel="noopener">sitemap.xml</a> و <a href="<?= e(url('/robots.txt')) ?>" target="_blank" rel="noopener">robots.txt</a> آماده‌اند.</p>
    </section>

    <section class="card">
        <div class="row between">
            <h2>به‌روزرسانی پایگاه داده</h2>
            <span class="chip" data-level="<?= $pending ? 'yellow' : 'green' ?>"><?= $pending ? e(fa_number(count($pending))) . ' در انتظار' : 'به‌روز' ?></span>
        </div>
        <p class="muted small mt-8">مهاجرت‌ها فقط جدول و ستون اضافه می‌کنند و هیچ داده‌ای پاک نمی‌شود. پس از هر به‌روزرسانی خودکار اجرا می‌شوند؛ این دکمه برای اجرای دستی است.</p>
        <?php if ($error): ?><p class="small mt-8" style="color:var(--danger)">خواندن وضعیت مهاجرت‌ها ممکن نشد.</p><?php endif; ?>
        <ul class="mig-list mt-16">
            <?php foreach ($migrations as $m): ?>
                <li>
                    <span class="ltr small"><?= e($m['name']) ?></span>
                    <?php if ($m['applied_at']): ?>
                        <span class="muted xs"><?= e(jdate('datetime', $m['applied_at'])) ?></span>
                    <?php else: ?>
                        <span class="chip" data-level="yellow">اجرا نشده</span>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
        <form method="post" action="<?= e(url('/admin/settings/migrate')) ?>" class="mt-16">
            <?= csrf_field() ?>
            <button class="btn btn-primary" type="submit"><?= icon('ti-check', 'icon-sm') ?> اجرای مهاجرت‌ها</button>
        </form>
    </section>

    <section class="card">
        <h2>نسخه</h2>
        <div class="big-num num mt-8"><?= e(fa_digits($version)) ?></div>
        <p class="muted small">برای به‌روزرسانی، فایل zip نسخهٔ جدید را روی همین پوشه استخراج کنید. تنظیمات، آپلودها و پوشهٔ storage دست نمی‌خورند.</p>
    </section>

    <section class="card">
        <div class="row between">
            <h2>منابع داده</h2>
            <span class="chip">کش: <?= e($cacheDriver === 'apcu' ? 'APCu' : 'فایل') ?></span>
        </div>
        <ul class="source-list mt-8">
            <?= ui('source-status', ['name' => 'دما و پیش‌بینی ساعتی', 'origin' => 'api.open-meteo.com'] + $sources['weather']) ?>
            <?= ui('source-status', ['name' => 'کیفیت هوا', 'origin' => 'air-quality-api.open-meteo.com'] + $sources['air']) ?>
            <?= ui('source-status', ['name' => 'پیک شبکهٔ سراسری', 'origin' => 'igmc.ir', 'real' => $sources['grid']['real'], 'stale' => false]) ?>
        </ul>
        <div class="form-actions">
            <form method="post" action="<?= e(url('/admin/settings/refresh')) ?>"><?= csrf_field() ?><button class="btn btn-primary btn-sm" type="submit"><?= icon('ti-refresh', 'icon-sm') ?>به‌روزرسانی الان</button></form>
            <form method="post" action="<?= e(url('/admin/settings/subregions')) ?>"><?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit"><?= icon('ti-map-pin', 'icon-sm') ?>دریافت شهرستان‌ها از نشان</button></form>
            <form method="post" action="<?= e(url('/admin/settings/cache')) ?>"><?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit"><?= icon('ti-database', 'icon-sm') ?>پاک کردن کش</button></form>
        </div>
    </section>

    <section class="card">
        <div class="row between">
            <h2>هدف‌های نمایش زنده</h2>
            <a class="btn btn-ghost btn-sm" href="<?= e(url('/live')) ?>" target="_blank" rel="noopener"><?= icon('ti-world', 'icon-sm') ?>نمایش زنده</a>
        </div>
        <p class="muted small mt-8">نوار پیشرفت کارت‌های صفحهٔ «آمار زنده» به سمت این عددها پر می‌شود.</p>
        <form method="post" action="<?= e(url('/admin/settings/live')) ?>" class="mt-16">
            <?= csrf_field() ?>
            <div class="live-goals-form">
                <?= ui('field', ['name' => 'live_goal_visitors', 'label' => 'کاربر و بازدیدکنندهٔ یکتا', 'value' => fa_digits($liveGoals['live_goal_visitors']), 'numeric' => true, 'required' => true]) ?>
                <?= ui('field', ['name' => 'live_goal_support', 'label' => 'همراهی «من همراهم»', 'value' => fa_digits($liveGoals['live_goal_support']), 'numeric' => true, 'required' => true]) ?>
                <?= ui('field', ['name' => 'live_goal_surveys', 'label' => 'پاسخ نظرسنجی', 'value' => fa_digits($liveGoals['live_goal_surveys']), 'numeric' => true, 'required' => true]) ?>
            </div>
            <button class="btn btn-primary btn-sm mt-16" type="submit"><?= icon('ti-check', 'icon-sm') ?>ذخیرهٔ هدف‌ها</button>
        </form>
    </section>

    <section class="card">
        <h2>پیک روزانهٔ شبکهٔ سراسری</h2>
        <p class="muted small mt-8">عدد پیک را از گزارش روزانهٔ igmc.ir وارد کنید. بار هر استان بر پایهٔ همین عدد، جمعیت و دمای همان استان برآورد می‌شود.</p>
        <form method="post" action="<?= e(url('/admin/settings/grid')) ?>" class="mt-16" data-ui="date-range">
            <?= csrf_field() ?>
            <div class="form-grid">
                <?= ui('field', ['name' => 'day', 'label' => 'تاریخ (شمسی)', 'placeholder' => jdate('short'), 'numeric' => true, 'jalali' => true, 'required' => true]) ?>
                <?= ui('field', ['name' => 'peak_mw', 'label' => 'پیک شب (مگاوات)', 'placeholder' => '۴۲۹۴۹', 'numeric' => true, 'required' => true]) ?>
                <?= ui('field', ['name' => 'peak_time', 'label' => 'ساعت پیک شب', 'placeholder' => '۱۸:۴۱', 'numeric' => true]) ?>
                <?= ui('field', ['name' => 'day_peak_mw', 'label' => 'پیک روز (مگاوات)', 'placeholder' => '۳۹۰۱۲', 'numeric' => true]) ?>
            </div>
            <div class="form-actions"><button class="btn btn-primary btn-sm" type="submit"><?= icon('ti-check', 'icon-sm') ?>ثبت پیک</button></div>
        </form>
        <a class="btn btn-ghost btn-sm mt-16" href="<?= e(url('/admin/data/peaks')) ?>"><?= icon('ti-database', 'icon-sm') ?>بارگذاری فایل و تاریخچه در بخش داده‌ها</a>
        <?php if ($peaks): ?>
            <ul class="peak-list">
                <?php foreach ($peaks as $peak): ?>
                    <li><span><?= e(jdate('long', $peak['day'])) ?></span><span class="num"><?= e(fa_number((int) $peak['peak_mw'])) ?> مگاوات<?= $peak['peak_time'] ? '، ' . e(fa_digits(substr($peak['peak_time'], 0, 5))) : '' ?></span></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="card">
        <h2>کلید نقشهٔ نشان</h2>
        <p class="muted small mt-8">کلید «وب» را از پنل platform.neshan.org بسازید و دامنهٔ سایت را برایش ثبت کنید. کلید «سرویس» فقط روی سرور استفاده می‌شود و به مرورگر نمی‌رسد.</p>
        <form method="post" action="<?= e(url('/admin/settings/keys')) ?>" class="mt-16">
            <?= csrf_field() ?>
            <?= ui('field', ['name' => 'neshan_web_key', 'label' => 'کلید نقشهٔ نشان (وب)', 'value' => $webKey, 'placeholder' => 'web.xxxxxxxx', 'ltr' => true]) ?>
            <?= ui('field', ['name' => 'neshan_service_key', 'label' => 'کلید سرویس نشان (برای استان‌ها و شهرها)', 'value' => $serviceKey, 'placeholder' => 'service.xxxxxxxx', 'ltr' => true, 'class' => 'mt-8']) ?>
            <div class="form-actions"><button class="btn btn-primary btn-sm" type="submit"><?= icon('ti-key', 'icon-sm') ?>ذخیرهٔ کلیدها</button></div>
        </form>
        <form method="post" action="<?= e(url('/admin/settings/shapes')) ?>" class="mt-8">
            <?= csrf_field() ?>
            <button class="btn btn-ghost btn-sm" type="submit"<?= $serviceKey === '' ? ' disabled' : '' ?>><?= icon('ti-world', 'icon-sm') ?>دریافت استان‌ها از نشان</button>
            <p class="muted xs mt-8">استان‌ها بعد از ذخیرهٔ کلید خودکار می‌آیند؛ این دکمه دوباره از نشان می‌گیردشان.</p>
        </form>
    </section>

    <section class="card">
        <div class="row between">
            <h2>دستیار هوش مصنوعی</h2>
            <span class="chip" data-level="<?= $llm['hasKey'] && $llm['base'] !== '' && $llm['model'] !== '' ? 'green' : 'yellow' ?>"><?= $llm['hasKey'] && $llm['base'] !== '' && $llm['model'] !== '' ? 'ایجنت فعال' : 'قاعده‌محور' ?></span>
        </div>
        <p class="muted small mt-8">هر سرویس سازگار با OpenAI Chat Completions که function calling دارد. کلید فقط روی سرور می‌ماند. اگر چیزی تنظیم نشده باشد یا سرویس خطا بدهد، دستیار با قاعده‌ها و دادهٔ لحظه‌ای جواب می‌دهد.</p>
        <form method="post" action="<?= e(url('/admin/settings/assistant')) ?>" class="mt-16">
            <?= csrf_field() ?>
            <label class="row between mt-8"><span>استفاده از مدل زبانی</span><span class="switch"><input type="checkbox" name="assistant_enabled" value="1"<?= $llm['enabled'] ? ' checked' : '' ?>><span></span></span></label>
            <?= ui('field', ['name' => 'llm_base_url', 'label' => 'آدرس سرویس (بدون /chat/completions)', 'value' => $llm['base'], 'placeholder' => 'https://api.example.com/v1', 'ltr' => true, 'class' => 'mt-8']) ?>
            <?= ui('field', ['name' => 'llm_model', 'label' => 'نام مدل', 'value' => $llm['model'], 'placeholder' => 'gpt-4o-mini', 'ltr' => true, 'class' => 'mt-8']) ?>
            <?= ui('field', ['name' => 'llm_api_key', 'type' => 'password', 'label' => 'کلید API', 'value' => '', 'placeholder' => $llm['hasKey'] ? 'ذخیره شده (…' . $llm['keyTail'] . ')؛ برای تغییر کلید تازه بنویسید' : 'sk-…', 'ltr' => true, 'class' => 'mt-8', 'autocomplete' => 'new-password']) ?>
            <?= ui('field', ['name' => 'llm_timeout', 'type' => 'number', 'label' => 'حداکثر زمان انتظار (ثانیه)', 'value' => $llm['timeout'], 'numeric' => true, 'ltr' => true, 'class' => 'mt-8']) ?>
            <?php if ($llm['hasKey']): ?><label class="row mt-8 small"><input type="checkbox" name="llm_forget" value="1"> پاک کردن کلید ذخیره‌شده</label><?php endif; ?>
            <div class="form-actions"><button class="btn btn-primary btn-sm" type="submit"><?= icon('ti-key', 'icon-sm') ?>ذخیره</button></div>
        </form>
        <div class="form-actions">
            <form method="post" action="<?= e(url('/admin/settings/assistant/test')) ?>"><?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit"><?= icon('ti-refresh', 'icon-sm') ?>آزمایش اتصال</button></form>
            <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/assistant')) ?>"><?= icon('ti-sparkles', 'icon-sm') ?>پرسش‌های مردم</a>
        </div>
    </section>

    <section class="card">
        <h2>کران دادهٔ زنده</h2>
        <p class="muted small mt-8">اختیاری است؛ داده‌ها با اولین بازدید هم خودکار به‌روز می‌شوند. برای تازه ماندن همیشگی، در cPanel › Cron Jobs هر ۱۵ دقیقه این فرمان را اجرا کنید:</p>
        <code class="code-box ltr">*/15 * * * * php <?= e($cronPath) ?> &gt;/dev/null 2&gt;&amp;1</code>
    </section>
    <section class="card danger-card" id="reset">
        <h2>ازنوسازی</h2>
        <p class="muted small mt-8">همهٔ داده‌ها پاک می‌شوند و پرتو مثل روز اول می‌شود: کاربرها (به‌جز حساب شما)، پیک‌ها، هواشناسی، نرمال‌ها، مدل‌ها، هشدارها، نظرسنجی‌ها، همراهی‌ها، گفتگوهای دستیار، آمار بازدید و کش. جدول‌های مرجع استان‌ها و شهرستان‌ها و ساختار پایگاه داده می‌مانند. این کار برگشت ندارد.</p>
        <form method="post" action="<?= e(url('/admin/settings/reset')) ?>" class="mt-16" data-confirm="همهٔ داده‌ها برای همیشه پاک شوند؟">
            <?= csrf_field() ?>
            <?= ui('field', ['name' => 'password', 'type' => 'password', 'label' => 'رمز عبور حساب خودتان', 'required' => true, 'autocomplete' => 'current-password', 'ltr' => true]) ?>
            <label class="row mt-8 small"><input type="checkbox" name="wipe_settings" value="1"> کلیدهای API و تنظیمات هم پاک شوند</label>
            <div class="form-actions"><button class="btn danger btn-sm" type="submit"><?= icon('i-trash-2', 'icon-sm') ?>پاک کردن همه و شروع از نو</button></div>
        </form>
    </section>
</div>
