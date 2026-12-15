<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require APP_ROOT . '/includes/report_filters.php';
$officer = require_login();

[$where, $params, $f] = report_filters($officer);

$perPage = (int) config('reports_per_page');
$total = (int) db_value("SELECT COUNT(*) FROM reports r WHERE $where", $params);
$pages = max(1, (int) ceil($total / $perPage));
$page = min($pages, max(1, (int) (query_param('page') ?: 1)));
$offset = ($page - 1) * $perPage;

$sorts = ['newest' => 'r.created_at DESC', 'oldest' => 'r.created_at ASC', 'updated' => 'r.updated_at DESC'];
$sort = array_key_exists(query_param('sort'), $sorts) ? query_param('sort') : 'newest';

$rows = db_all("SELECT r.id, r.reference_code, r.title, r.category, r.division, r.location, r.status, r.created_at,
                       r.is_anonymous, r.reporter_name, o.first_name AS officer_first, o.last_name AS officer_last
                FROM reports r LEFT JOIN officers o ON o.id = r.assigned_officer_id
                WHERE $where ORDER BY {$sorts[$sort]} LIMIT $perPage OFFSET $offset", $params);

$query = array_filter($f + ['sort' => $sort !== 'newest' ? $sort : '']);
$pageTitle = $f['assigned'] === 'me' ? 'Assigned to me' : 'Reports';
$activeNav = $f['assigned'] === 'me' ? 'mine' : 'reports';
require APP_ROOT . '/includes/partials/dashboard_header.php';
?>

<form class="panel filter-panel" method="get" action="<?= url('dashboard/reports.php') ?>">
    <div class="row g-2 align-items-end">
        <div class="col-lg-3">
            <label class="form-label small" for="q">Search</label>
            <input class="form-control form-control-sm" id="q" name="q" value="<?= e($f['q']) ?>" placeholder="Reference, title, place, name, phone">
        </div>
        <div class="col-6 col-lg-2">
            <label class="form-label small" for="category">Category</label>
            <select class="form-select form-select-sm" id="category" name="category">
                <option value="">All</option>
                <?php foreach (CATEGORIES as $k => $c): ?><option value="<?= e($k) ?>"<?= selected($f['category'] === $k) ?>><?= e($c['label']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-lg-2">
            <label class="form-label small" for="status">Status</label>
            <select class="form-select form-select-sm" id="status" name="status">
                <option value="">All</option>
                <?php foreach (STATUSES as $k => $s): ?><option value="<?= e($k) ?>"<?= selected($f['status'] === $k) ?>><?= e($s['label']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-lg-1">
            <label class="form-label small" for="division">Division</label>
            <select class="form-select form-select-sm" id="division" name="division">
                <option value="">All</option>
                <?php foreach (DIVISIONS as $d): ?><option<?= selected($f['division'] === $d) ?>><?= e($d) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-lg-1">
            <label class="form-label small" for="from">From</label>
            <input type="date" class="form-control form-control-sm" id="from" name="from" value="<?= e($f['from']) ?>">
        </div>
        <div class="col-6 col-lg-1">
            <label class="form-label small" for="to">To</label>
            <input type="date" class="form-control form-control-sm" id="to" name="to" value="<?= e($f['to']) ?>">
        </div>
        <div class="col-6 col-lg-2 d-flex gap-2">
            <?php if ($f['assigned']): ?><input type="hidden" name="assigned" value="<?= e($f['assigned']) ?>"><?php endif; ?>
            <button class="btn btn-sm btn-primary flex-grow-1" type="submit"><i class="bi bi-funnel"></i> Filter</button>
            <a class="btn btn-sm btn-outline-secondary" href="<?= url('dashboard/reports.php', $f['assigned'] ? ['assigned' => $f['assigned']] : []) ?>" title="Clear filters" aria-label="Clear filters"><i class="bi bi-x-lg"></i></a>
        </div>
    </div>
</form>

<div class="panel mt-3">
    <div class="panel-head flex-wrap gap-2">
        <h2 class="panel-title"><?= number_format($total) ?> report<?= $total === 1 ? '' : 's' ?></h2>
        <div class="d-flex gap-2 ms-auto">
            <div class="dropdown">
                <button class="btn btn-sm btn-light dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                    Sort: <?= e(['newest' => 'Newest', 'oldest' => 'Oldest', 'updated' => 'Recently updated'][$sort]) ?>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <?php foreach (['newest' => 'Newest', 'oldest' => 'Oldest', 'updated' => 'Recently updated'] as $k => $label): ?>
                        <li><a class="dropdown-item<?= $sort === $k ? ' active' : '' ?>" href="<?= url('dashboard/reports.php', array_merge($query, ['sort' => $k === 'newest' ? '' : $k])) ?>"><?= e($label) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <a class="btn btn-sm btn-outline-success" href="<?= url('dashboard/export.php', $query) ?>"><i class="bi bi-filetype-csv"></i> Export CSV</a>
        </div>
    </div>

    <?php if (!$rows): ?>
        <div class="empty-state"><i class="bi bi-inbox" aria-hidden="true"></i><p>No reports match these filters.</p></div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 report-table">
                <thead><tr><th>Reference</th><th>Title</th><th>Category</th><th>Location</th><th>Reporter</th><th>Status</th><th>Assigned to</th><th>Filed</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td><a class="font-monospace fw-semibold stretched-link-row" href="<?= url('dashboard/view.php', ['id' => $r['id']]) ?>"><?= e($r['reference_code']) ?></a></td>
                        <td class="text-truncate" style="max-width: 260px"><?= e($r['title']) ?></td>
                        <td class="text-nowrap"><i class="bi <?= e(CATEGORIES[$r['category']]['icon'] ?? 'bi-dot') ?> text-secondary" aria-hidden="true"></i> <?= e(category_label($r['category'])) ?></td>
                        <td class="text-truncate" style="max-width: 200px"><?= e($r['location']) ?>, <?= e($r['division']) ?></td>
                        <td><?= $r['is_anonymous'] ? '<span class="text-secondary"><i class="bi bi-incognito"></i> Anonymous</span>' : e($r['reporter_name']) ?></td>
                        <td><?= status_badge($r['status']) ?></td>
                        <td><?= $r['officer_first'] ? e($r['officer_first'] . ' ' . $r['officer_last']) : '<span class="text-secondary">—</span>' ?></td>
                        <td class="text-nowrap"><?= format_date($r['created_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($pages > 1): ?>
            <nav class="d-flex justify-content-between align-items-center p-3" aria-label="Pages">
                <span class="small text-secondary">Showing <?= $offset + 1 ?>–<?= min($offset + $perPage, $total) ?> of <?= number_format($total) ?></span>
                <ul class="pagination pagination-sm mb-0">
                    <?php
                    $window = array_unique(array_filter([1, $page - 2, $page - 1, $page, $page + 1, $page + 2, $pages], static fn($p) => $p >= 1 && $p <= $pages));
                    sort($window);
                    $prev = 0;
                    foreach ($window as $p):
                        if ($p - $prev > 1): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif; ?>
                        <li class="page-item<?= $p === $page ? ' active' : '' ?>"><a class="page-link" href="<?= url('dashboard/reports.php', array_merge($query, ['page' => $p])) ?>"><?= $p ?></a></li>
                    <?php $prev = $p; endforeach; ?>
                </ul>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require APP_ROOT . '/includes/partials/dashboard_footer.php'; ?>
