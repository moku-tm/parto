<?php
$range = $range ?? null;
$action = $action ?? '';
?>
<form class="date-range" method="get" action="<?= e($action) ?>" data-ui="date-range">
    <div class="segmented date-range-presets" role="group" aria-label="بازهٔ زمانی">
        <?php foreach (\App\Services\DateRange::PRESETS as $key => $label): ?>
            <a class="seg<?= $range && $range->preset === (string) $key ? ' is-on' : '' ?>" href="<?= e($action . '?range=' . $key) ?>"<?= $range && $range->preset === (string) $key ? ' aria-current="true"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
    </div>
    <label class="date-field">
        <span>از</span>
        <input class="input num" name="from" inputmode="numeric" placeholder="۱۴۰۵/۰۹/۰۱" pattern="[0-9۰-۹]{4}/[0-9۰-۹]{1,2}/[0-9۰-۹]{1,2}" value="<?= e($range && $range->preset === 'custom' ? jalali_input($range->from) : '') ?>" data-jalali>
    </label>
    <label class="date-field">
        <span>تا</span>
        <input class="input num" name="to" inputmode="numeric" placeholder="<?= e(jdate('short')) ?>" pattern="[0-9۰-۹]{4}/[0-9۰-۹]{1,2}/[0-9۰-۹]{1,2}" value="<?= e($range && $range->preset === 'custom' ? jalali_input($range->to) : '') ?>" data-jalali>
    </label>
    <button class="btn btn-primary btn-sm" type="submit">اعمال</button>
</form>
