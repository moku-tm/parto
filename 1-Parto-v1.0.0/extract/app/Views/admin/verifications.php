<?php
use App\Services\Subscription;
use App\Services\Verification;

$tabs = [
    'pending'  => 'در انتظار بررسی',
    'none'     => 'ارسال نشده',
    'locked'   => 'غیرفعال‌شده',
    'rejected' => 'رد شده',
    'approved' => 'تأیید شده',
];
$tone = ['pending' => 'warn', 'none' => 'err', 'rejected' => 'err', 'approved' => 'ok'];
?>
<header class="a-head">
    <h1>مدارک شناسایی</h1>
    <p class="muted">نقش‌های تخصصی باید تا ۲۴ ساعت پس از ثبت‌نام مدرک بفرستند؛ وگرنه حسابشان تا ارسال مدرک غیرفعال می‌شود.</p>
</header>

<nav class="ver-tabs" aria-label="فیلتر وضعیت">
    <?php foreach ($tabs as $k => $label): ?>
        <a class="ver-tab<?= $filter === $k ? ' is-on' : '' ?>" href="<?= e(url('/admin/verifications?status=' . $k)) ?>"<?= $filter === $k ? ' aria-current="page"' : '' ?>><?= e($label) ?><b class="num"><?= e(fa_number($counts[$k] ?? 0)) ?></b></a>
    <?php endforeach; ?>
</nav>

<section class="card">
    <?php if ($rows === []): ?>
        <p class="muted small">کاربری در این وضعیت نیست.</p>
    <?php else: ?>
        <div class="sub-table-wrap">
            <table class="sub-table ver-table">
                <thead><tr><th>کاربر</th><th>نقش</th><th>مدرک</th><th>زمان</th><th>وضعیت</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($rows as $r):
                    $st = (string) $r['doc_status'];
                    $isLocked = in_array($st, ['none', 'rejected'], true) && !empty($r['doc_deadline']) && strtotime((string) $r['doc_deadline']) < time();
                ?>
                    <tr>
                        <td><b><?= e($r['name']) ?></b><small class="muted ltr d-block"><?= e($r['email']) ?></small></td>
                        <td><?= e(Subscription::jobLabel($r['job'])) ?></td>
                        <td>
                            <?php if (!empty($r['doc_path'])): ?>
                                <a class="ver-file" href="<?= e(url('/admin/verifications/' . (int) $r['id'] . '/file')) ?>" target="_blank" rel="noopener" data-no-spa><?= hi('file-text', 'sm') ?><?= e(Verification::TYPES[$r['doc_type']] ?? 'مدرک') ?></a>
                            <?php else: ?>
                                <span class="muted">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="num small">
                            <?php if (!empty($r['doc_submitted_at']) && $st !== 'none'): ?>ارسال <?= e(jdate('datetime', $r['doc_submitted_at'])) ?>
                            <?php elseif (!empty($r['doc_deadline'])): ?>مهلت <?= e(jdate('datetime', $r['doc_deadline'])) ?>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                        <td>
                            <span class="sub-badge <?= e($isLocked ? 'err' : ($tone[$st] ?? 'warn')) ?>"><?= e($isLocked ? 'غیرفعال' : (Verification::LABELS[$st] ?? $st)) ?></span>
                            <?php if ($st === 'rejected' && !empty($r['doc_note'])): ?><small class="muted d-block"><?= e($r['doc_note']) ?></small><?php endif; ?>
                        </td>
                        <td>
                            <?php if ($st === 'pending'): ?>
                                <div class="ver-actions">
                                    <form method="post" action="<?= e(url('/admin/verifications/' . (int) $r['id'] . '/approve')) ?>"><?= csrf_field() ?><button class="btn btn-primary btn-sm" type="submit"><?= hi('check', 'sm') ?>تأیید</button></form>
                                    <form method="post" action="<?= e(url('/admin/verifications/' . (int) $r['id'] . '/reject')) ?>" class="ver-reject"><?= csrf_field() ?>
                                        <input class="input input-sm" name="note" maxlength="250" placeholder="علت رد (اختیاری)" aria-label="علت رد">
                                        <button class="btn btn-ghost btn-sm" type="submit">رد</button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
