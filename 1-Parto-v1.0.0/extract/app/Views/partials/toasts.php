<div class="toasts" role="status" aria-live="polite">
    <?php foreach (\App\Core\Flash::messages() as $m): ?>
        <div class="toast toast-<?= e($m['type']) ?>"><?= e($m['message']) ?></div>
    <?php endforeach; ?>
</div>
