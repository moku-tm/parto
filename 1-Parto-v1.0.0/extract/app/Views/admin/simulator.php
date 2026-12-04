<header class="a-head">
    <h1>شبیه‌ساز بحران</h1>
    <p class="muted">دما و مشارکت مردم را تغییر دهید و اثرش را روی بار برق و فشار گاز ببینید؛ چیزی ذخیره نمی‌شود</p>
</header>

<?php if (!$counties || !$initial): ?>
    <section class="card"><?= partial('empty', ['icon' => 'ti-map-2', 'title' => 'استانی ثبت نشده', 'text' => 'کلید سرویس نشان را در تنظیمات وارد کنید تا استان‌ها از API نشان بیایند.', 'action' => 'تنظیمات', 'actionUrl' => '/admin/settings']) ?></section>
<?php else: ?>
<div class="sim" data-simulator data-url="<?= e(panel_url('/simulator/run')) ?>">
    <form class="card sim-form" data-sim-form data-no-spa novalidate>
        <?= csrf_field() ?>
        <div class="field">
            <label for="sim-county">محدوده</label>
            <div class="input-icon">
                <select class="input" id="sim-county" name="county">
                    <option value="">کل کشور</option>
                    <?php foreach ($counties as $c): ?><option value="<?= e($c['slug']) ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
                </select>
                <?= icon('ti-chevron-down', 'icon icon-sm') ?>
            </div>
        </div>
        <div class="field">
            <label for="sim-delta">تغییر دما <output class="sim-out num" for="sim-delta" data-out="delta">۰ درجه</output></label>
            <input class="sim-range" type="range" id="sim-delta" name="delta" min="-10" max="10" step="1" value="0">
            <div class="sim-scale num" aria-hidden="true"><span dir="ltr">−۱۰</span><span>۰</span><span dir="ltr">+۱۰</span></div>
        </div>
        <div class="field">
            <label for="sim-part">مشارکت مردم در صرفه‌جویی <output class="sim-out num" for="sim-part" data-out="participation">۱۰٪</output></label>
            <input class="sim-range" type="range" id="sim-part" name="participation" min="0" max="30" step="1" value="10">
            <div class="sim-scale num" aria-hidden="true"><span>۰٪</span><span>۱۵٪</span><span>۳۰٪</span></div>
        </div>
        <div class="field">
            <label for="sim-hour">ساعت روز</label>
            <div class="input-icon">
                <select class="input num" id="sim-hour" name="hour">
                    <?php for ($h = 0; $h < 24; $h++): ?><option value="<?= $h ?>"<?= $h === $hour ? ' selected' : '' ?>><?= e(fa_hour($h)) ?></option><?php endfor; ?>
                </select>
                <?= icon('ti-clock', 'icon icon-sm') ?>
            </div>
        </div>
        <p class="muted xs">بار هر استان با همان فرمول برآورد داشبورد حساب می‌شود. فرض صرفه‌جویی: هر خانهٔ همراه حدود ۲۰٪ از مصرفش را کم می‌کند و سهم خانگی ۳۳٪ بار است.</p>
    </form>

    <div class="sim-result" aria-live="polite">
        <div class="sim-cards">
            <section class="card sim-card" data-side="before">
                <div class="row between"><span class="card-title">قبل از سناریو</span><span class="chip" data-f="level" data-level="green"></span></div>
                <div class="sim-big num"><span data-f="load"></span><small>مگاوات</small></div>
                <div class="sim-meta num"><span><b data-f="ratio"></b> ظرفیت</span><span>فشار گاز <b data-f="gas"></b></span></div>
            </section>
            <section class="card sim-card" data-side="after">
                <div class="row between"><span class="card-title">بعد از سناریو</span><span class="chip" data-f="level" data-level="green"></span></div>
                <div class="sim-big num"><span data-f="load"></span><small>مگاوات</small></div>
                <div class="sim-meta num"><span><b data-f="ratio"></b> ظرفیت</span><span>فشار گاز <b data-f="gas"></b></span></div>
            </section>
        </div>

        <section class="card sim-verdict" data-f="verdict" data-level="green">
            <span class="light light-lg"></span>
            <div class="grow">
                <div class="card-title">سطح هشدار پیشنهادی برای <span data-f="scope"></span>، ساعت <span class="num" data-f="hour"></span></div>
                <b class="sim-level" data-f="levelLabel"></b>
                <p class="sim-sentence" data-f="sentence"></p>
            </div>
            <?php if (can_edit()): ?><a class="btn btn-primary" data-f="alertUrl" href="<?= e(url('/admin/alerts')) ?>"><?= icon('ti-send', 'icon-sm') ?>ساخت هشدار از این سناریو</a><?php endif; ?>
        </section>

        <section class="card sim-chart-card">
            <div class="row between">
                <h2 class="sim-h2">بار برق امروز، ساعت به ساعت</h2>
                <span class="chip chip-src">برآورد</span>
            </div>
            <div class="legend">
                <span><i class="lg-before"></i>قبل</span>
                <span><i class="lg-after"></i>بعد (رنگ = سطح)</span>
                <span><i class="lg-cap"></i>سقف ظرفیت</span>
            </div>
            <div class="sim-chart" data-f="chart" role="img" aria-label="نمودار میله‌ای بار برق ۲۴ ساعت امروز، قبل و بعد از سناریو، به مگاوات"></div>
        </section>
    </div>
</div>
<script type="application/json" id="sim-data"><?= json_encode($initial, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<?php endif; ?>
