<?php
$p = $edit ?? ['id' => '', 'title' => '', 'tagline' => '', 'days' => 30, 'price' => 100000, 'features' => '', 'sort' => 0, 'is_featured' => 0, 'is_active' => 1];
$isEdit = $edit !== null;
$statusWord = ['paid' => ['پرداخت‌شده', 'ok'], 'pending' => ['در انتظار', 'warn'], 'failed' => ['ناموفق', 'err']];
$gatewayOk = $cfg['sandbox'] || $cfg['merchant'] !== '';
?>
<header class="a-head">
    <h1>اشتراک‌ها</h1>
    <p class="muted">پلن‌ها، درگاه زرین‌پال و پرداخت‌های کاربران</p>
</header>

<section class="sub-kpis" aria-label="خلاصه">
    <div class="sub-kpi"><span>اشتراک فعال</span><b class="num"><?= e(fa_number($counts['active'])) ?></b><small>کاربر</small></div>
    <div class="sub-kpi"><span>در دورهٔ آزمایشی</span><b class="num"><?= e(fa_number($counts['trial'])) ?></b><small>کاربر</small></div>
    <div class="sub-kpi"><span>منقضی‌شده</span><b class="num"><?= e(fa_number($counts['expired'])) ?></b><small>کاربر</small></div>
    <div class="sub-kpi is-hi"><span>درآمد ۳۰ روز اخیر</span><b class="num"><?= e(fa_number($totals['month'])) ?></b><small>تومان، از ابتدا <?= e(fa_number($totals['sum'])) ?></small></div>
</section>

<div class="sub-admin-grid">
    <section class="card">
        <div class="row between">
            <h2>درگاه و قوانین</h2>
            <span class="chip" data-level="<?= $gatewayOk ? 'green' : 'yellow' ?>"><?= $cfg['sandbox'] ? 'حالت آزمایشی درگاه' : ($cfg['merchant'] !== '' ? 'درگاه آماده' : 'مرچنت وارد نشده') ?></span>
        </div>
        <form method="post" action="<?= e(url('/admin/subscriptions/settings')) ?>" class="mt-16">
            <?= csrf_field() ?>
            <?= ui('field', ['name' => 'zarinpal_merchant', 'label' => 'مرچنت زرین‌پال', 'value' => $cfg['merchant'], 'placeholder' => 'xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx', 'ltr' => true, 'hint' => 'کد ۳۶ کاراکتری از پنل زرین‌پال. دامنهٔ سایت باید در زرین‌پال تأیید شده باشد.']) ?>
            <p class="muted xs mt-8">آدرس بازگشت: <code dir="ltr"><?= e($cfg['callback']) ?></code></p>
            <label class="row between mt-16"><span>حالت آزمایشی درگاه (sandbox)</span><span class="switch"><input type="checkbox" name="zarinpal_sandbox" value="1"<?= $cfg['sandbox'] ? ' checked' : '' ?>><span></span></span></label>
            <label class="row between mt-8"><span>الزام اشتراک برای پنل تخصصی</span><span class="switch"><input type="checkbox" name="sub_enabled" value="1"<?= $cfg['enabled'] ? ' checked' : '' ?>><span></span></span></label>
            <div class="sub-two mt-8">
                <?= ui('field', ['name' => 'trial_days', 'label' => 'روزهای رایگان پس از ثبت‌نام', 'value' => (string) $cfg['trialDays'], 'numeric' => true]) ?>
                <?= ui('field', ['name' => 'assistant_daily_limit', 'label' => 'سقف روزانهٔ پیام دستیار', 'value' => (string) $cfg['aiLimit'], 'numeric' => true]) ?>
            </div>
            <p class="muted xs mt-8">دستیار برای همهٔ کاربران واردشده رایگان است، حتی بدون اشتراک.</p>
            <div class="form-actions"><button class="btn btn-primary btn-sm" type="submit"><?= icon('ti-check', 'icon-sm') ?>ذخیرهٔ تنظیمات</button></div>
        </form>
    </section>

    <section class="card" id="plan-form">
        <div class="row between">
            <h2><?= $isEdit ? 'ویرایش پلن' : 'پلن تازه' ?></h2>
            <?php if ($isEdit): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/subscriptions')) ?>">انصراف</a><?php endif; ?>
        </div>
        <form method="post" action="<?= e(url('/admin/subscriptions/plans')) ?>" class="mt-16">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= e((string) $p['id']) ?>">
            <?= ui('field', ['name' => 'title', 'label' => 'عنوان', 'value' => (string) $p['title'], 'placeholder' => 'مثلاً اشتراک یک‌ماهه', 'required' => true]) ?>
            <?= ui('field', ['name' => 'tagline', 'label' => 'توضیح کوتاه', 'value' => (string) $p['tagline'], 'placeholder' => 'مثلاً دسترسی کامل به همهٔ بخش‌ها', 'class' => 'mt-8']) ?>
            <div class="sub-two mt-8">
                <?= ui('field', ['name' => 'price', 'label' => 'قیمت (تومان)', 'value' => (string) $p['price'], 'numeric' => true, 'required' => true]) ?>
                <?= ui('field', ['name' => 'days', 'label' => 'مدت (روز)', 'value' => (string) $p['days'], 'numeric' => true, 'required' => true]) ?>
            </div>
            <div class="field mt-8">
                <label for="f-features">ویژگی‌ها (هر خط یک مورد)</label>
                <textarea class="input sub-textarea" id="f-features" name="features" rows="4"><?= e((string) $p['features']) ?></textarea>
            </div>
            <div class="sub-two mt-8">
                <?= ui('field', ['name' => 'sort', 'label' => 'ترتیب نمایش', 'value' => (string) $p['sort'], 'numeric' => true]) ?>
                <div class="sub-flags">
                    <label class="row between"><span>فعال</span><span class="switch"><input type="checkbox" name="is_active" value="1"<?= (int) $p['is_active'] === 1 ? ' checked' : '' ?>><span></span></span></label>
                    <label class="row between"><span>پیشنهاد ویژه</span><span class="switch"><input type="checkbox" name="is_featured" value="1"<?= (int) $p['is_featured'] === 1 ? ' checked' : '' ?>><span></span></span></label>
                </div>
            </div>
            <div class="form-actions"><button class="btn btn-primary btn-sm" type="submit"><?= icon($isEdit ? 'ti-check' : 'ti-plus', 'icon-sm') ?><?= $isEdit ? 'ذخیرهٔ پلن' : 'افزودن پلن' ?></button></div>
        </form>
    </section>
</div>

<section class="card mt-16">
    <h2>پلن‌ها</h2>
    <?php if ($plans === []): ?>
        <p class="muted mt-8">هنوز پلنی تعریف نشده است. اولین پلن را از فرم بالا اضافه کنید.</p>
    <?php else: ?>
        <div class="sub-plan-list mt-16">
            <?php foreach ($plans as $pl): ?>
                <article class="sub-plan-row<?= (int) $pl['is_active'] === 1 ? '' : ' is-off' ?>">
                    <div class="grow">
                        <b><?= e($pl['title']) ?></b><?php if ((int) $pl['is_featured'] === 1): ?> <span class="chip" data-level="green">ویژه</span><?php endif; ?><?php if ((int) $pl['is_active'] !== 1): ?> <span class="chip">غیرفعال</span><?php endif; ?>
                        <small class="muted"><?= e(fa_number((int) $pl['price'])) ?> تومان برای <?= e(fa_number((int) $pl['days'])) ?> روز<?= $pl['tagline'] !== '' ? '، ' . e($pl['tagline']) : '' ?></small>
                    </div>
                    <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/subscriptions?edit=' . $pl['id'] . '#plan-form')) ?>"><?= icon('i-pencil', 'icon-sm') ?>ویرایش</a>
                    <form method="post" action="<?= e(url('/admin/subscriptions/plans/' . $pl['id'] . '/toggle')) ?>">
                        <?= csrf_field() ?>
                        <button class="btn btn-ghost btn-sm" type="submit"><?= (int) $pl['is_active'] === 1 ? 'غیرفعال کردن' : 'فعال کردن' ?></button>
                    </form>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="card mt-16">
    <h2>دادن اشتراک دستی</h2>
    <p class="muted small mt-8">برای هدیه، جبران یا پرداخت خارج از درگاه. روزها به پایان اشتراک فعلی کاربر اضافه می‌شود.</p>
    <form method="post" action="<?= e(url('/admin/subscriptions/grant')) ?>" class="sub-grant mt-16">
        <?= csrf_field() ?>
        <?= ui('field', ['name' => 'email', 'label' => 'ایمیل کاربر', 'type' => 'email', 'ltr' => true, 'required' => true]) ?>
        <?= ui('field', ['name' => 'days', 'label' => 'روز', 'value' => '30', 'numeric' => true, 'required' => true]) ?>
        <button class="btn btn-primary btn-sm" type="submit"><?= icon('i-star', 'icon-sm') ?>دادن اشتراک</button>
    </form>
</section>

<section class="card mt-16">
    <h2>پرداخت‌های اخیر</h2>
    <?php if ($payments === []): ?>
        <p class="muted mt-8">هنوز پرداختی ثبت نشده است.</p>
    <?php else: ?>
        <div class="sub-table-wrap mt-16">
            <table class="sub-table">
                <thead><tr><th>زمان</th><th>کاربر</th><th>پلن</th><th>مبلغ (تومان)</th><th>وضعیت</th><th>کد پیگیری</th></tr></thead>
                <tbody>
                <?php foreach ($payments as $pay): [$word, $tone] = $statusWord[$pay['status']] ?? [$pay['status'], '']; ?>
                    <tr>
                        <td class="num"><?= e(jdate('datetime', $pay['created_at'])) ?></td>
                        <td><?= e((string) ($pay['user_name'] ?: '—')) ?><small class="muted" dir="ltr"><?= e((string) ($pay['user_email'] ?? '')) ?></small></td>
                        <td><?= e($pay['plan_title']) ?></td>
                        <td class="num"><?= e(fa_number((int) $pay['amount'])) ?></td>
                        <td><span class="sub-badge <?= e($tone) ?>"><?= e($word) ?></span><?php if ($pay['status'] === 'failed' && $pay['message']): ?><small class="muted"><?= e($pay['message']) ?></small><?php endif; ?></td>
                        <td class="num" dir="ltr"><?= e((string) ($pay['ref_id'] ?: '—')) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
