<div class="card forecast<?= !empty($class) ? ' ' . e($class) : '' ?>" data-forecast data-slug="<?= e($slug) ?>">
    <h3><?= hi('clock') ?>۲۴ ساعت آینده</h3>
    <div class="card-actions"><span class="badge">دما: Open-Meteo، برق: برآورد</span></div>
    <script type="application/json" data-forecast-data><?= json_encode($fc ?? null, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
    <ol class="hours fc-hours" data-fc="hours" aria-label="ساعت‌های پیش رو"></ol>
    <div class="fc-chart" data-fc="chart"></div>
    <div class="fc-lines" data-fc="lines"></div>
    <p class="fc-empty small muted" data-fc="empty" hidden>دادهٔ ساعتی پیش‌بینی برای این استان هنوز نرسیده؛ چند دقیقهٔ دیگه دوباره سر بزن.</p>
    <p class="fc-src" data-fc="src"></p>
</div>
