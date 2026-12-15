<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
$officer = require_login();

$months = (int) (query_param('months') ?: 12);
$division = in_array(query_param('division'), DIVISIONS, true) ? query_param('division') : null;
$bundle = stats_bundle($months, $division);

$recent = db_all('SELECT r.id, r.reference_code, r.title, r.category, r.division, r.status, r.created_at,
                         o.first_name AS officer_first, o.last_name AS officer_last
                  FROM reports r LEFT JOIN officers o ON o.id = r.assigned_officer_id
                  ORDER BY r.created_at DESC LIMIT 8');
$myOpen = (int) db_value("SELECT COUNT(*) FROM reports WHERE assigned_officer_id = ? AND status IN ('pending','in_progress')", [$officer['id']]);
$unassigned = (int) db_value("SELECT COUNT(*) FROM reports WHERE assigned_officer_id IS NULL AND status = 'pending'");

$pageTitle = 'Overview';
$activeNav = 'overview';
$pageScripts = ['https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js', 'js/charts.js'];
require APP_ROOT . '/includes/partials/dashboard_header.php';
?>

<div id="statsRoot" data-api="<?= e(url('api/stats.php')) ?>" data-division-stacked="status">

    <div class="welcome-row">
        <div>
            <h2 class="h4 mb-1">Welcome back, <?= e($officer['first_name']) ?></h2>
            <p class="text-secondary mb-0">
                You have <a href="<?= url('dashboard/reports.php', ['assigned' => 'me']) ?>"><strong><?= $myOpen ?></strong> open report<?= $myOpen === 1 ? '' : 's' ?></a> assigned to you,
                and <a href="<?= url('dashboard/reports.php', ['assigned' => 'none', 'status' => 'pending']) ?>"><strong><?= $unassigned ?></strong> pending report<?= $unassigned === 1 ? ' is' : 's are' ?></a> not yet assigned.
            </p>
        </div>
    </div>

    <?php include APP_ROOT . '/includes/partials/stats_filters.php'; ?>

    <div class="row g-3 mb-4">
        <?php foreach ([
            ['total', 'Total reports', 'bi-folder2', 'period'],
            ['pending', 'Pending', 'bi-hourglass-split', null],
            ['in_progress', 'In progress', 'bi-search', null],
            ['resolution_rate', 'Resolved', 'bi-check-circle', null],
            ['avg_days', 'Avg. days to resolve', 'bi-stopwatch', null],
        ] as [$key, $label, $icon, $note]): ?>
            <div class="col-6 col-md-4 col-xl">
                <div class="kpi">
                    <span class="kpi-label"><i class="bi <?= $icon ?>" aria-hidden="true"></i> <?= e($label) ?></span>
                    <span class="kpi-value" data-kpi="<?= $key ?>">—</span>
                    <?php if ($note): ?><span class="kpi-note" data-kpi-note="<?= $note ?>"></span><?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="row g-4">
        <div class="col-xl-8">
            <?php $chart = ['id' => 'chartCategoryMonthly', 'title' => 'Reports per month by category', 'sub' => 'Stacked counts of reports filed each month.', 'height' => 320]; include APP_ROOT . '/includes/partials/chart_card.php'; ?>
        </div>
        <div class="col-xl-4">
            <?php $chart = ['id' => 'chartResolution', 'title' => 'Average days to resolve', 'sub' => 'By category, resolved reports in the period.', 'height' => 320]; include APP_ROOT . '/includes/partials/chart_card.php'; ?>
        </div>
        <div class="col-xl-6">
            <?php $chart = ['id' => 'chartDivision', 'title' => 'Case status by division', 'sub' => 'All divisions; the division filter does not apply here.', 'height' => 320]; include APP_ROOT . '/includes/partials/chart_card.php'; ?>
        </div>
        <div class="col-xl-6">
            <?php $chart = ['id' => 'chartTrend', 'title' => 'Filed vs. resolved', 'sub' => 'Monthly totals; a widening gap means a growing backlog.', 'height' => 320]; include APP_ROOT . '/includes/partials/chart_card.php'; ?>
        </div>
        <div class="col-12">
            <?php $chart = ['id' => 'heatmap', 'title' => 'When reports come in', 'sub' => 'Day of the week by hour of filing; useful for planning duty rosters.', 'type' => 'heatmap']; include APP_ROOT . '/includes/partials/chart_card.php'; ?>
        </div>
    </div>
</div>

<div class="panel mt-4">
    <div class="panel-head">
        <h2 class="panel-title">Latest reports</h2>
        <a class="btn btn-sm btn-outline-primary" href="<?= url('dashboard/reports.php') ?>">View all</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 report-table">
            <thead><tr><th>Reference</th><th>Title</th><th>Category</th><th>Division</th><th>Status</th><th>Assigned to</th><th>Filed</th></tr></thead>
            <tbody>
            <?php foreach ($recent as $r): ?>
                <tr>
                    <td><a class="font-monospace fw-semibold" href="<?= url('dashboard/view.php', ['id' => $r['id']]) ?>"><?= e($r['reference_code']) ?></a></td>
                    <td class="text-truncate" style="max-width: 280px"><?= e($r['title']) ?></td>
                    <td><?= e(category_label($r['category'])) ?></td>
                    <td><?= e($r['division']) ?></td>
                    <td><?= status_badge($r['status']) ?></td>
                    <td><?= $r['officer_first'] ? e($r['officer_first'] . ' ' . $r['officer_last']) : '<span class="text-secondary">Unassigned</span>' ?></td>
                    <td class="text-nowrap" title="<?= e(format_datetime($r['created_at'])) ?>"><?= e(time_ago($r['created_at'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script type="application/json" id="statsData"><?= json_encode($bundle, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>

<?php require APP_ROOT . '/includes/partials/dashboard_footer.php'; ?>
