<h1 class="auth-title">ورود به پرتو</h1>
<p class="auth-sub">با ایمیل و رمز عبور حساب خود وارد شوید.</p>
<form method="post" action="<?= e(url('/login')) ?>" class="stack auth-form" novalidate>
    <?= csrf_field() ?>
    <div class="field">
        <label for="email">ایمیل</label>
        <input class="input" type="email" id="email" name="email" value="<?= e(old('email')) ?>" autocomplete="email" placeholder="name@example.com" required autofocus>
    </div>
    <div class="field">
        <label for="password">رمز عبور</label>
        <input class="input" type="password" id="password" name="password" autocomplete="current-password" required>
    </div>
    <button class="btn btn-primary lg" type="submit">ورود</button>
</form>
<div class="auth-switch">
    <span>حساب ندارید؟</span>
    <a href="<?= e(url('/register')) ?>">ثبت‌نام کنید</a>
</div>
