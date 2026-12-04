<?php
$jobs = \App\Services\Subscription::JOBS;
$picked = old('job', 'citizen');
$trial = \App\Services\Subscription::trialDays();
?>
<h1 class="auth-title">ساخت حساب</h1>
<p class="auth-sub">برای شهروندها رایگان است. نقش‌های تخصصی به پنل نقشه، داده‌ها و کیفیت هوا دسترسی دارند.</p>
<form method="post" action="<?= e(url('/register')) ?>" class="stack auth-form" novalidate>
    <?= csrf_field() ?>
    <fieldset class="role-pick">
        <legend>نقش شما</legend>
        <div class="role-grid">
            <?php foreach ($jobs as $key => [$label, $ic]): ?>
                <label class="role-opt">
                    <input type="radio" name="job" value="<?= e($key) ?>"<?= $picked === $key ? ' checked' : '' ?>>
                    <span class="role-card"><?= hi($ic, 'sm') ?><span><?= e($label) ?></span></span>
                </label>
            <?php endforeach; ?>
        </div>
        <p class="field-hint role-hint">نقش‌های تخصصی<?= $trial > 0 ? ' ' . e(fa_number($trial)) . ' روز پنل تخصصی را رایگان دارند و' : '' ?> باید تا ۲۴ ساعت پس از ثبت‌نام مدرک شناسایی بفرستند؛ وگرنه حساب غیرفعال می‌شود.</p>
    </fieldset>
    <div class="field">
        <label for="name">نام و نام خانوادگی</label>
        <input class="input" id="name" name="name" value="<?= e(old('name')) ?>" autocomplete="name" required>
    </div>
    <div class="field">
        <label for="email">ایمیل</label>
        <input class="input" type="email" id="email" name="email" value="<?= e(old('email')) ?>" autocomplete="email" placeholder="name@example.com" required>
    </div>
    <div class="field">
        <label for="password">رمز عبور</label>
        <input class="input" type="password" id="password" name="password" autocomplete="new-password" minlength="8" required aria-describedby="pw-hint">
        <small class="field-hint" id="pw-hint">دست‌کم ۸ کاراکتر</small>
    </div>
    <div class="field">
        <label for="password_confirmation">تکرار رمز عبور</label>
        <input class="input" type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required>
    </div>
    <button class="btn btn-primary lg" type="submit">ساخت حساب</button>
</form>
<div class="auth-switch">
    <span>حساب دارید؟</span>
    <a href="<?= e(url('/login')) ?>">ورود</a>
</div>
