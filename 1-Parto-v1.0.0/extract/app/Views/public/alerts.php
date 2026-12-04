<div class="page narrow" data-mod="alerts">
    <div class="page-head"><div><h2>هشدارها</h2><div class="sub">هشدارهای برق، گاز و هوای کشور، همین الان</div></div></div>
    <?php if (!$alerts): ?>
        <div class="card"><div class="empty"><?= hi('circle-check') ?><div>آسمون صافه؛ فعلاً هشداری نداریم. اگه وضعیت شبکه یا هوا عوض بشه، اینجا خبرت می‌کنیم.</div><div class="row"><a class="btn sm" href="<?= e(url('/assistant')) ?>">از دستیار بپرس</a></div></div></div>
    <?php else: ?>
        <div class="row between section-row"><h2 class="dash-section"><?= e(fa_digits(count($alerts))) ?> هشدار فعال</h2></div>
        <div class="col alert-cards">
            <?php foreach ($alerts as $a): ?>
                <article class="course-card <?= e(level_tint($a['level'])) ?> alert-card" data-level="<?= e($a['level']) ?>">
                    <div class="course-meta">
                        <span class="course-icon"><?= hi('circle-alert') ?></span>
                        <span class="lv-dot"></span><span class="ellipsis"><?= e($a['county_name'] ?? 'کل کشور') ?></span>
                        <span class="rating"><?= e(level_label($a['level'])) ?></span>
                    </div>
                    <h3><?= e($a['title']) ?></h3>
                    <?php if (!empty($a['body'])): ?><p class="alert-body"><?= e($a['body']) ?></p><?php endif; ?>
                    <div class="course-foot"><span><?= e(jdate('datetime', $a['starts_at'])) ?><?= $a['ends_at'] ? ' تا ' . e(jdate('time', $a['ends_at'])) : '' ?></span><a class="pill-soft on-card" href="<?= e(url('/support')) ?>"><?= hi('ti-heart-handshake', 'sm') ?>من همراهم</a></div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
