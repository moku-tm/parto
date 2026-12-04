<?php

$val = fn (string $key, string $fallback) => old($key, $fallback);
$selCounty = $val('county', $prefill['county']);
$selLevel = $val('level', $prefill['level']);
$selDuration = $val('duration', '2');
$statusLabels = ['active' => 'فعال', 'scheduled' => 'زمان‌بندی‌شده', 'ended' => 'تمام‌شده'];
$activeCount = count(array_filter($alerts, fn ($a) => $a['status'] === 'active'));
$scheduledCount = count(array_filter($alerts, fn ($a) => $a['status'] === 'scheduled'));
?>
<header class="a-head">
    <h1>هشدارها</h1>
    <p class="muted"><?= can_edit() ? 'ساخت، زمان‌بندی و پایان هشدار برای یک استان یا کل کشور؛ همهٔ زمان‌ها به وقت تهران' : 'هشدارهای فعال، زمان‌بندی‌شده و پایان‌یافته؛ همهٔ زمان‌ها به وقت تهران' ?></p>
</header>

<div class="alerts-grid<?= can_edit() ? '' : ' is-view' ?>">
<?php if (can_edit()): ?>
    <section class="card alert-form-card" aria-labelledby="alert-form-title">
        <div class="row between">
            <h2 class="sim-h2" id="alert-form-title">هشدار تازه</h2>
            <?php if ($fromSim): ?><span class="chip chip-src"><?= icon('ti-adjustments-horizontal', 'icon-xs') ?>از شبیه‌ساز</span><?php endif; ?>
        </div>
        <form method="post" action="<?= e(url('/admin/alerts')) ?>" class="alert-form mt-16" data-ui="date-range">
            <?= csrf_field() ?>
            <div class="alert-form-row">
                <div class="field">
                    <label for="al-county">محدوده</label>
                    <div class="input-icon">
                        <select class="input" id="al-county" name="county">
                            <option value="">کل کشور</option>
                            <?php foreach ($counties as $c): ?><option value="<?= e($c['slug']) ?>"<?= $c['slug'] === $selCounty ? ' selected' : '' ?>><?= e($c['name_fa']) ?></option><?php endforeach; ?>
                        </select>
                        <?= icon('ti-chevron-down', 'icon icon-sm') ?>
                    </div>
                </div>
                <fieldset class="field level-pick">
                    <legend>سطح</legend>
                    <div class="level-options">
                        <?php foreach (['green', 'yellow', 'orange', 'red'] as $l): ?>
                            <label class="level-option" data-level="<?= $l ?>">
                                <input type="radio" name="level" value="<?= $l ?>"<?= $l === $selLevel ? ' checked' : '' ?> required>
                                <span><?= e(level_label($l)) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
            </div>
            <div class="field mt-16">
                <label for="al-title">عنوان</label>
                <input class="input" id="al-title" name="title" maxlength="190" minlength="3" required value="<?= e($val('title', $prefill['title'])) ?>" placeholder="مثلاً: احتیاط در مصرف برق تهران">
            </div>
            <div class="field mt-16">
                <label for="al-body">متن</label>
                <textarea class="input alert-body" id="al-body" name="body" rows="5" maxlength="1000" minlength="3" required placeholder="پیامی که روی صفحهٔ عمومی دیده می‌شود"><?= e($val('body', $prefill['body'])) ?></textarea>
            </div>
            <div class="alert-form-row three mt-16">
                <div class="field">
                    <label for="al-day">تاریخ شروع (شمسی)</label>
                    <input class="input num" id="al-day" name="day" inputmode="numeric" data-jalali placeholder="<?= e(jdate('short')) ?>" value="<?= e($val('day', jdate('short'))) ?>">
                </div>
                <div class="field">
                    <label for="al-time">ساعت شروع</label>
                    <input class="input num" id="al-time" name="time" inputmode="numeric" placeholder="<?= e(fa_digits(date('H:i'))) ?>" value="<?= e($val('time', fa_digits(date('H:i')))) ?>">
                </div>
                <div class="field">
                    <label for="al-duration">مدت</label>
                    <div class="input-icon">
                        <select class="input num" id="al-duration" name="duration">
                            <?php foreach ([1, 2, 4, 8] as $d): ?><option value="<?= $d ?>"<?= (string) $d === $selDuration ? ' selected' : '' ?>><?= e(fa_digits($d)) ?> ساعت</option><?php endforeach; ?>
                        </select>
                        <?= icon('ti-chevron-down', 'icon icon-sm') ?>
                    </div>
                </div>
            </div>
            <p class="muted xs mt-8">زمان شروع به‌طور پیش‌فرض همین الان است؛ برای زمان‌بندی، تاریخ و ساعت بعدی را بنویسید.</p>
            <button class="btn btn-primary btn-block mt-16" type="submit"><?= icon('ti-send', 'icon-sm') ?>ثبت هشدار</button>
        </form>
    </section>

<?php endif; ?>
    <section class="card alert-list-card" aria-labelledby="alert-list-title">
        <div class="row between">
            <h2 class="sim-h2" id="alert-list-title">فهرست هشدارها</h2>
            <div class="row">
                <span class="chip" data-state="active"><?= e(fa_digits($activeCount)) ?> فعال</span>
                <span class="chip" data-state="scheduled"><?= e(fa_digits($scheduledCount)) ?> زمان‌بندی‌شده</span>
            </div>
        </div>
        <?php if (!$alerts): ?>
            <?= partial('empty', ['icon' => 'ti-bell', 'title' => 'هنوز هشداری ساخته نشده', 'text' => 'هشدارهای فعال، زمان‌بندی‌شده و تمام‌شده اینجا فهرست می‌شوند.']) ?>
        <?php else: ?>
            <div class="a-table-wrap mt-16">
                <table class="a-table">
                    <thead>
                        <tr>
                            <th scope="col">هشدار</th>
                            <th scope="col">سطح</th>
                            <th scope="col">وضعیت</th>
                            <th scope="col">شروع</th>
                            <th scope="col">پایان</th>
                            <th scope="col">من همراهم</th>
                            <th scope="col"><span class="sr-only">اقدام</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($alerts as $a): ?>
                            <tr class="is-<?= e($a['status']) ?>">
                                <td>
                                    <b class="a-title"><?= e($a['title']) ?></b>
                                    <small class="muted"><?= e($a['county_name'] ?? 'کل کشور') ?><?= $a['creator_name'] ? ' · ' . e($a['creator_name']) : '' ?></small>
                                </td>
                                <td><span class="chip" data-level="<?= e($a['level']) ?>"><?= e(level_label($a['level'])) ?></span></td>
                                <td><span class="chip" data-state="<?= e($a['status']) ?>"><?= e($statusLabels[$a['status']] ?? '') ?></span></td>
                                <td class="num"><?= e(jdate('datetime', $a['starts_at'])) ?><small class="muted"><?= e(miladi_date($a['starts_at'])) ?></small></td>
                                <td class="num"><?php if ($a['ends_at']): ?><?= e(jdate('datetime', $a['ends_at'])) ?><small class="muted"><?= e(miladi_date($a['ends_at'])) ?></small><?php else: ?>—<?php endif; ?></td>
                                <td class="num"><b><?= e(fa_number((int) $a['clicks'])) ?></b> <small class="muted">نفر</small></td>
                                <td>
                                    <?php if ($a['status'] !== 'ended' && can_edit()): ?>
                                        <form method="post" action="<?= e(url('/admin/alerts/' . (int) $a['id'] . '/end')) ?>" data-confirm="این هشدار همین الان پایان یابد؟">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-ghost btn-sm" type="submit"><?= icon('ti-x', 'icon-sm') ?>پایان هشدار</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>
