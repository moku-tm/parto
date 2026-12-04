<?php
$mapKey = (string) ($key ?? '');
$mode = $mode ?? 'province';
$settingsUrl = $settingsUrl ?? null;
?>
<?php if ($mapKey === ''): ?>
    <div class="<?= e(ui_class('map-empty', $class ?? '')) ?>">
        <?= ui('empty-state', [
            'icon'   => 'ti-map-pin-off',
            'title'  => 'نقشه هنوز کلید ندارد',
            'text'   => 'برای نمایش نقشهٔ نشان، کلید وب را در تنظیمات وارد کنید.',
            'action' => $settingsUrl ? 'رفتن به تنظیمات' : null,
            'href'   => $settingsUrl,
        ]) ?>
    </div>
<?php else: ?>
    <div class="<?= e(ui_class('map', 'map-' . $mode, $class ?? '')) ?>" data-ui="map"
         data-key="<?= e($mapKey) ?>"
         data-mode="<?= e($mode) ?>"
         data-focus="<?= e($focus ?? '') ?>"
         data-sdk-js="<?= e(asset('vendor/neshan/neshan-maplibre-sdk.umd.js')) ?>"
         data-sdk-css="<?= e(asset('vendor/neshan/neshan-maplibre-sdk.css')) ?>"
         role="region" aria-label="<?= e($label ?? 'نقشهٔ استان‌های ایران') ?>">
        <div class="map-canvas" data-map-canvas></div>
        <div class="map-status" data-map-status>در حال بارگذاری نقشه</div>
        <div class="map-tip" data-map-tip hidden></div>
        <script type="application/json" data-map-data><?= json_encode($features ?? ['type' => 'FeatureCollection', 'features' => []], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
    </div>
<?php endif; ?>
