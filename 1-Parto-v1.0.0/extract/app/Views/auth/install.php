<?php if ($state === 'locked'): ?>
    <?= partial('empty', ['icon' => 'ti-check', 'title' => 'پرتو قبلاً نصب شده است', 'text' => 'نصب‌کننده دوباره اجرا نمی‌شود تا داده‌ها امن بمانند. برای امنیت بیشتر فایل _tools/install.php را حذف کنید.', 'action' => 'ورود', 'actionUrl' => '/login']) ?>
<?php elseif ($state === 'db_error'): ?>
    <?= partial('empty', ['icon' => 'ti-alert-triangle', 'title' => 'اتصال به پایگاه داده ممکن نشد', 'text' => 'نام پایگاه داده، کاربر و رمز را در config/config.local.php بررسی کنید و مطمئن شوید کاربر به پایگاه داده دسترسی کامل دارد.']) ?>
    <?php if (!empty($detail)): ?><p class="muted xs ltr" dir="ltr" style="margin-top: 12px; word-break: break-word"><?= e($detail) ?></p><?php endif; ?>
<?php elseif ($state === 'done'): ?>
    <?= partial('empty', ['icon' => 'ti-check', 'title' => 'نصب کامل شد', 'text' => 'تنظیمات ذخیره شد، جدول‌ها ساخته شد و حساب مدیر آماده است. استان‌ها با وارد کردن کلید سرویس نشان در تنظیمات، از API نشان می‌آیند.' . (empty($removed) ? ' برای امنیت بیشتر فایل _tools/install.php را حذف کنید.' : ' نصب‌کننده هم خودکار حذف شد.'), 'action' => 'ورود به اتاق فرمان', 'actionUrl' => '/login']) ?>
<?php else: ?>
    <h1 class="auth-title">نصب پرتو</h1>
    <p class="muted small">همه‌چیز خودکار است: تنظیمات ذخیره می‌شود، جدول‌ها ساخته می‌شوند و اولین حساب مدیر ساخته می‌شود. نیازی به ویرایش هیچ فایلی نیست.</p>
    <?php foreach ($errors as $err): ?>
        <div class="toast toast-error mt-8" style="animation:none"><?= e($err) ?></div>
    <?php endforeach; ?>
    <form method="post" action="<?= e(url('/install')) ?>" class="stack mt-16" novalidate>
        <?= csrf_field() ?>
        <?php if (!empty($needsDb)): ?>
            <h3 class="mt-8">پایگاه داده</h3>
            <p class="muted xs">در cPanel › MySQL Databases یک پایگاه داده و کاربر بسازید و کاربر را با همهٔ دسترسی‌ها به آن اضافه کنید.</p>
            <div class="field">
                <label for="db_name">نام پایگاه داده</label>
                <input class="input ltr" id="db_name" name="db_name" value="<?= e($old['db_name'] ?? '') ?>" placeholder="cpaneluser_parto" required>
            </div>
            <div class="field">
                <label for="db_user">نام کاربری پایگاه داده</label>
                <input class="input ltr" id="db_user" name="db_user" value="<?= e($old['db_user'] ?? '') ?>" placeholder="cpaneluser_parto" autocomplete="off" required>
            </div>
            <div class="field">
                <label for="db_pass">رمز پایگاه داده</label>
                <input class="input" type="password" id="db_pass" name="db_pass" autocomplete="off">
            </div>
            <div class="row">
                <div class="field grow">
                    <label for="db_host">میزبان</label>
                    <input class="input ltr" id="db_host" name="db_host" value="<?= e($old['db_host'] ?? 'localhost') ?>">
                </div>
                <div class="field" style="width:110px">
                    <label for="db_port">پورت</label>
                    <input class="input ltr" id="db_port" name="db_port" value="<?= e($old['db_port'] ?? '3306') ?>" inputmode="numeric">
                </div>
            </div>
            <h3 class="mt-16">حساب مدیر</h3>
        <?php endif; ?>
        <div class="field">
            <label for="name">نام مدیر</label>
            <input class="input" id="name" name="name" value="<?= e($old['name'] ?? '') ?>" required>
        </div>
        <div class="field">
            <label for="email">ایمیل مدیر</label>
            <input class="input" type="email" id="email" name="email" value="<?= e($old['email'] ?? '') ?>" autocomplete="email" required>
        </div>
        <div class="field">
            <label for="password">رمز عبور (دست‌کم ۱۰ کاراکتر)</label>
            <input class="input" type="password" id="password" name="password" autocomplete="new-password" required>
        </div>
        <div class="field">
            <label for="password_confirmation">تکرار رمز عبور</label>
            <input class="input" type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required>
        </div>
        <button class="btn btn-primary btn-block" type="submit">نصب و ساخت حساب مدیر</button>
    </form>
<?php endif; ?>
