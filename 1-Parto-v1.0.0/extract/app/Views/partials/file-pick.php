<?php
$id = $id ?? 'fp-' . bin2hex(random_bytes(3));
?>
<div class="field">
    <label for="<?= e($id) ?>"><?= e($label ?? 'فایل') ?></label>
    <label class="file-pick" data-file-pick>
        <input class="sr-only" type="file" id="<?= e($id) ?>" name="<?= e($name ?? 'file') ?>" accept="<?= e($accept ?? '') ?>"<?= !empty($required) ? ' required' : '' ?>>
        <span class="btn btn-ghost btn-sm file-pick-btn" aria-hidden="true"><?= icon('ti-upload', 'icon-sm') ?>انتخاب فایل</span>
        <span class="file-pick-name ellipsis" data-file-name dir="auto">فایلی انتخاب نشده</span>
    </label>
    <?php if (!empty($hint)): ?><small class="muted xs"><?= e($hint) ?></small><?php endif; ?>
</div>
