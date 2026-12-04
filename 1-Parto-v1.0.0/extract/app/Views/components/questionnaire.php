<?php
$id = $id ?? 'questionnaire';
$questions = $questions ?? [];
$total = count($questions);
$hidden = $hidden ?? [];
?>
<form class="qn" id="<?= e($id) ?>" data-ui="questionnaire" method="post" action="<?= e($action ?? '') ?>" novalidate>
    <?= csrf_field() ?>
    <?php foreach ($hidden as $name => $value): ?>
        <input type="hidden" name="<?= e($name) ?>" value="<?= e($value) ?>">
    <?php endforeach; ?>
    <div class="qn-top">
        <span class="qn-count num" data-qn-count><?= e(fa_digits('۱ از ' . $total)) ?></span>
        <div class="qn-progress" role="progressbar" aria-valuemin="1" aria-valuemax="<?= $total ?>" aria-valuenow="1" data-qn-progress>
            <span style="--qn-p: <?= $total > 0 ? round(100 / $total, 2) : 100 ?>%"></span>
        </div>
    </div>
    <div class="qn-steps">
        <?php foreach ($questions as $index => $question): ?>
            <fieldset class="qn-step<?= $index === 0 ? ' is-on' : '' ?>" data-qn-step data-type="<?= e($question['type']) ?>"<?= empty($question['optional']) ? ' data-required' : '' ?>>
                <legend class="qn-title"><?= e($question['title']) ?></legend>
                <?php if ($question['type'] === 'choice'): ?>
                    <div class="qn-options" role="radiogroup">
                        <?php foreach ($question['options'] as $value => $label): ?>
                            <label class="qn-option">
                                <input type="radio" name="<?= e($question['name']) ?>" value="<?= e($value) ?>">
                                <span class="qn-dot" aria-hidden="true"></span>
                                <span><?= e($label) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php elseif ($question['type'] === 'scale'): ?>
                    <div class="qn-scale" role="radiogroup">
                        <?php for ($value = $question['min']; $value <= $question['max']; $value++): ?>
                            <label class="qn-scale-item">
                                <input type="radio" name="<?= e($question['name']) ?>" value="<?= $value ?>">
                                <span class="num"><?= e(fa_digits($value)) ?></span>
                            </label>
                        <?php endfor; ?>
                    </div>
                    <div class="qn-scale-ends"><span><?= e($question['labels'][$question['min']] ?? '') ?></span><span><?= e($question['labels'][$question['max']] ?? '') ?></span></div>
                <?php else: ?>
                    <textarea class="qn-text" name="<?= e($question['name']) ?>" rows="4" maxlength="<?= (int) ($question['max'] ?? 500) ?>" placeholder="<?= e($question['placeholder'] ?? '') ?>"></textarea>
                    <?php if (!empty($question['optional'])): ?><p class="qn-hint">اختیاری</p><?php endif; ?>
                <?php endif; ?>
            </fieldset>
        <?php endforeach; ?>
    </div>
    <p class="qn-error" data-qn-error role="alert" hidden>یکی از گزینه‌ها رو انتخاب کن</p>
    <div class="qn-actions">
        <button class="qn-btn qn-back" type="button" data-qn-back hidden>قبلی</button>
        <button class="qn-btn qn-next" type="button" data-qn-next>بعدی</button>
        <button class="qn-btn qn-submit" type="submit" data-qn-submit><?= e($submit ?? 'ثبت') ?></button>
    </div>
</form>
