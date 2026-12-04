<div class="page narrow" data-mod="survey">
    <div class="page-head"><div><h2>نظرسنجی</h2><div class="sub">پنج پرسش کوتاه و بی‌نام، کمتر از یک دقیقه</div></div></div>
    <div class="card survey-card">
    <?php if ($answered): ?>
        <div class="empty"><?= hi('circle-check') ?><div>ممنون که وقت گذاشتی. تا الان <?= e(fa_number($total)) ?> نفر جواب دادن.</div><div class="row"><a class="btn sm" href="<?= e(url('/support')) ?>">من هم همراهم</a></div></div>
    <?php else: ?>
        <?= ui('questionnaire', [
            'id'        => 'parto-survey',
            'action'    => url('/survey'),
            'questions' => $questions,
            'hidden'    => ['county' => $county],
            'submit'    => 'ثبت نظر',
        ]) ?>
    <?php endif; ?>
    </div>
</div>
