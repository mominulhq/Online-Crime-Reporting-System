<?php
require __DIR__ . '/includes/bootstrap.php';

$months = (int) (query_param('months') ?: 12);
$division = in_array(query_param('division'), DIVISIONS, true) ? query_param('division') : null;
$bundle = stats_bundle($months, $division);

$pageTitle = 'Crime Statistics';
$activeNav = 'stats';
$pageScripts = ['https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js', 'js/charts.js'];
require APP_ROOT . '/includes/partials/header.php';
?>

<section class="page-head">
    <div class="container">
        <h1>Crime statistics</h1>
        <p>Live figures from every report filed through this portal. Only counts are published, never personal details.</p>
    </div>
</section>

<div class="container py-4" id="statsRoot" data-api="<?= e(url('api/stats.php')) ?>">

    <?php include APP_ROOT . '/includes/partials/stats_filters.php'; ?>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3"><div class="kpi"><span class="kpi-label">Reports filed</span><span class="kpi-value" data-kpi="total">—</span><span class="kpi-note" data-kpi-note="period"></span></div></div>
        <div class="col-6 col-lg-3"><div class="kpi"><span class="kpi-label">Resolved</span><span class="kpi-value" data-kpi="resolution_rate">—</span><span class="kpi-note">of reports in the period</span></div></div>
        <div class="col-6 col-lg-3"><div class="kpi"><span class="kpi-label">Average time to resolve</span><span class="kpi-value" data-kpi="avg_days">—</span><span class="kpi-note">days, resolved reports</span></div></div>
        <div class="col-6 col-lg-3"><div class="kpi"><span class="kpi-label">Filed this month</span><span class="kpi-value" data-kpi="this_month">—</span><span class="kpi-note" data-kpi-note="month_delta"></span></div></div>
    </div>

    <div class="row g-4">
        <div class="col-12">
            <?php $chart = ['id' => 'chartTrend', 'title' => 'Reports filed and resolved per month', 'sub' => 'Resolved counts a report in the month it was closed.', 'height' => 300]; include APP_ROOT . '/includes/partials/chart_card.php'; ?>
        </div>
        <div class="col-lg-6">
            <?php $chart = ['id' => 'chartCategory', 'title' => 'Reports by category', 'sub' => 'Number of reports in the period.', 'height' => 300]; include APP_ROOT . '/includes/partials/chart_card.php'; ?>
        </div>
        <div class="col-lg-6">
            <?php $chart = ['id' => 'chartDivision', 'title' => 'Reports by division', 'sub' => 'All eight divisions; the division filter does not apply here.', 'height' => 300]; include APP_ROOT . '/includes/partials/chart_card.php'; ?>
        </div>
        <div class="col-12">
            <?php $chart = ['id' => 'heatmap', 'title' => 'When reports are filed', 'sub' => 'Reports by day of the week and hour of filing (local time).', 'type' => 'heatmap']; include APP_ROOT . '/includes/partials/chart_card.php'; ?>
        </div>
    </div>

    <p class="small text-secondary mt-4 mb-0"><i class="bi bi-info-circle"></i>
        Figures count reports made through this portal, not confirmed crimes, and depend on how many people use it in each area.
        Updated <span data-generated><?= e(date('d M Y, h:i A')) ?></span>.</p>
</div>

<script type="application/json" id="statsData"><?= json_encode($bundle, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>

<?php require APP_ROOT . '/includes/partials/footer.php'; ?>
