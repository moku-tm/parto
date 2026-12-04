<?php
$fieldId = $id ?? ('f-' . ($name ?? bin2hex(random_bytes(3))));
?>
<div class="<?= e(ui_class('field', $class ?? '')) ?>">
    <label for="<?= e($fieldId) ?>"><?= e($label ?? '') ?></label>
    <input class="<?= e(ui_class('input', !empty($numeric) ? 'num' : '', !empty($ltr) ? 'ltr' : '')) ?>" id="<?= e($fieldId) ?>"<?= ui_attrs([
        'type'         => $type ?? 'text',
        'name'         => $name ?? null,
        'value'        => $value ?? null,
        'placeholder'  => $placeholder ?? null,
        'inputmode'    => !empty($numeric) ? 'numeric' : null,
        'autocomplete' => $autocomplete ?? 'off',
        'required'     => !empty($required),
        'accept'       => $accept ?? null,
        'data-jalali'  => !empty($jalali),
        'dir'          => !empty($ltr) ? 'ltr' : null,
    ]) ?>>
    <?php if (!empty($hint)): ?><small class="muted xs"><?= e($hint) ?></small><?php endif; ?>
</div>
