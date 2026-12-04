<div class="page narrow" data-mod="bill" data-bill>
    <div class="page-head"><div><h2>بررسی قبض</h2><div class="sub">با شناسهٔ قبض نوع و درستی‌اش را ببین؛ با شناسهٔ پرداخت، مبلغ و دوره را هم</div></div></div>

    <form class="card bill-form" data-bill-form novalidate autocomplete="off">
        <label class="fld" for="bill-id">
            <span>شناسهٔ قبض</span>
            <input class="inp num" id="bill-id" name="bill" inputmode="numeric" dir="ltr" maxlength="40" placeholder="مثلاً ۷۷۴۸۳۱۷۸۰۰۱۴۲" aria-describedby="bill-id-err" data-bill-id>
            <small class="bill-err" id="bill-id-err" role="alert" hidden data-bill-error></small>
        </label>
        <label class="fld" for="pay-id">
            <span>شناسهٔ پرداخت <small class="muted">اختیاری</small></span>
            <input class="inp num" id="pay-id" name="pay" inputmode="numeric" dir="ltr" maxlength="40" placeholder="مثلاً ۱۷۷۰۱۶۰" aria-describedby="pay-id-err" data-pay-id>
            <small class="bill-err" id="pay-id-err" role="alert" hidden data-pay-error></small>
        </label>
        <button class="btn" type="submit"><?= hi('circle-check', 'sm') ?>بررسی</button>
        <p class="small muted bill-note">ارقام فارسی، عربی یا لاتین فرقی ندارد و فاصله و خط تیره خودش حذف می‌شود. شناسه‌ها از این صفحه بیرون نمی‌روند و جایی ذخیره نمی‌شوند.</p>
    </form>

    <section class="bill-result" aria-live="polite" hidden data-bill-result>
        <div class="card bill-card">
            <h3 data-bill-type></h3>
            <div class="bill-facts" data-bill-facts></div>
            <p class="small muted bill-hint" hidden data-bill-hint>شناسهٔ قبض درست است. برای دیدن مبلغ و دوره، شناسهٔ پرداخت را هم بنویس.</p>
            <div class="bill-actions">
                <button class="btn" type="button" hidden data-bill-pay><?= hi('ti-bolt', 'sm') ?>پرداخت در برق من</button>
                <button class="btn" type="button" hidden data-bill-copy><?= hi('copy', 'sm') ?><span data-copy-label>کپی شناسه‌ها</span></button>
            </div>
        </div>
        <p class="small muted bill-foot">پرداخت در سامانهٔ رسمی انجام می‌شود؛ پرتو پولی دریافت نمی‌کند.</p>
    </section>
</div>
