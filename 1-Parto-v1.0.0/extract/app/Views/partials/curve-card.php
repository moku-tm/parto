<?php
$charts = array_filter($charts ?? []);
if ($charts === []) {
    return;
}
$uid = $uid ?? 'curve';
$keys = array_keys($charts);
$first = $keys[0];
$many = count($charts) > 1;
?>
<section class="card curve-card<?= !empty($class) ? ' ' . e($class) : '' ?>" data-curve>
    <div class="curve-head">
        <h3><?= hi($icon ?? 'chart-line') ?><?= e($heading ?? 'نمودار برق') ?></h3>
        <?php if ($many): ?>
            <div class="tabs curve-tabs" role="tablist" aria-label="بازهٔ نمودار">
                <?php foreach ($charts as $k => $ch): ?>
                    <button class="tab<?= $k === $first ? ' active' : '' ?>" type="button" role="tab" id="<?= e($uid . '-t-' . $k) ?>" aria-controls="<?= e($uid . '-p-' . $k) ?>" aria-selected="<?= $k === $first ? 'true' : 'false' ?>" tabindex="<?= $k === $first ? '0' : '-1' ?>" data-curve-tab="<?= e($k) ?>"><?= e($ch['tab']) ?></button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    <?php foreach ($charts as $k => $ch): $marks = array_filter(array_column($ch['bars'], 'mark')); ?>
        <div class="curve-pane" id="<?= e($uid . '-p-' . $k) ?>"<?= $many ? ' role="tabpanel" aria-labelledby="' . e($uid . '-t-' . $k) . '"' : '' ?> data-curve-pane="<?= e($k) ?>"<?= $k === $first ? '' : ' hidden' ?>>
            <div class="curve-top">
                <div class="grow">
                    <div class="curve-title"><?= e($ch['title']) ?></div>
                    <div class="small muted"><?= e($ch['note']) ?></div>
                </div>
                <div class="curve-max">
                    <span class="tiny muted">بیشترین</span>
                    <b class="num"><?= e($ch['max']) ?></b>
                    <span class="tiny muted num"><?= e($ch['maxAt']) ?></span>
                </div>
            </div>
            <div class="curve-bars<?= $ch['dense'] ? ' is-dense' : '' ?>" role="img" aria-label="<?= e($ch['title'] . '، بیشترین ' . $ch['max'] . ' در ' . $ch['maxAt']) ?>">
                <?php foreach ($ch['bars'] as $bar): ?>
                    <div class="curve-col<?= $bar['cur'] ? ' is-current' : '' ?><?= $bar['mark'] ? ' is-mark' : '' ?><?= $bar['value'] === null ? ' is-empty' : '' ?>" title="<?= e($bar['title'] . '، ' . ($bar['value'] === null ? 'بدون داده' : $bar['text'])) ?>"><span class="curve-bar"<?= $bar['level'] ? ' data-level="' . e($bar['level']) . '"' : '' ?> style="--h: <?= (int) $bar['h'] ?>%;"></span></div>
                <?php endforeach; ?>
            </div>
            <div class="curve-labels<?= $ch['dense'] ? ' is-dense' : '' ?>" aria-hidden="true">
                <?php foreach ($ch['bars'] as $bar): ?><span class="<?= $bar['cur'] ? 'cur' : '' ?>"><?= e($bar['label']) ?></span><?php endforeach; ?>
            </div>
            <div class="curve-foot">
                <span class="badge<?= $ch['estimate'] ? '' : ' ok' ?>"><?= $ch['estimate'] ? 'برآورد' : 'دادهٔ واقعی' ?></span>
                <span class="tiny muted"><?= e($ch['source']) ?></span>
                <?php if ($marks !== []): ?><span class="curve-key tiny"><i aria-hidden="true"></i>سبزترین بازه</span><?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</section>
