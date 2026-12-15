<?php
/**
 * Aggregate statistics behind the public statistics page, the officer dashboard
 * and api/stats.php. Only counts and averages leave this file, never personal data.
 */

/**
 * WHERE clause shared by every statistic: a look-back window in months and an
 * optional division. Returns [sql, params].
 */
function stats_scope(int $months, ?string $division): array
{
    $sql = 'created_at >= DATE_SUB(DATE_FORMAT(CURDATE(), \'%Y-%m-01\'), INTERVAL ? MONTH)';
    $params = [max(0, $months - 1)];
    if ($division !== null && in_array($division, DIVISIONS, true)) {
        $sql .= ' AND division = ?';
        $params[] = $division;
    }
    return [$sql, $params];
}

function stats_summary(int $months = 12, ?string $division = null): array
{
    [$w, $p] = stats_scope($months, $division);
    $row = db_one("SELECT COUNT(*) AS total,
            SUM(status = 'pending') AS pending,
            SUM(status = 'in_progress') AS in_progress,
            SUM(status = 'resolved') AS resolved,
            SUM(status = 'rejected') AS rejected,
            AVG(CASE WHEN status = 'resolved' THEN TIMESTAMPDIFF(HOUR, created_at, closed_at) / 24 END) AS avg_days
        FROM reports WHERE $w", $p);

    $div = ($division !== null && in_array($division, DIVISIONS, true)) ? ' AND division = ?' : '';
    $dp = $div ? [$division] : [];
    $thisMonth = (int) db_value("SELECT COUNT(*) FROM reports WHERE created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')$div", $dp);
    // Same number of days into the previous month, so the comparison is fair mid-month.
    $lastMonth = (int) db_value("SELECT COUNT(*) FROM reports
        WHERE created_at >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL 1 MONTH)
          AND created_at <  DATE_SUB(NOW(), INTERVAL 1 MONTH)$div", $dp);

    $total = (int) $row['total'];
    return [
        'total'            => $total,
        'pending'          => (int) $row['pending'],
        'in_progress'      => (int) $row['in_progress'],
        'resolved'         => (int) $row['resolved'],
        'rejected'         => (int) $row['rejected'],
        'resolution_rate'  => $total > 0 ? round(100 * (int) $row['resolved'] / $total, 1) : 0.0,
        'avg_days'         => $row['avg_days'] !== null ? round((float) $row['avg_days'], 1) : null,
        'this_month'       => $thisMonth,
        'last_month_to_date' => $lastMonth,
    ];
}

/** Reports filed and reports resolved per calendar month, oldest first, with empty months kept. */
function stats_monthly(int $months = 12, ?string $division = null): array
{
    [$w, $p] = stats_scope($months, $division);
    $filed = db_all("SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, category, COUNT(*) AS n
        FROM reports WHERE $w GROUP BY ym, category", $p);

    [$w2, $p2] = stats_scope($months, $division);
    $w2 = str_replace('created_at', 'closed_at', $w2);
    $resolved = db_all("SELECT DATE_FORMAT(closed_at, '%Y-%m') AS ym, COUNT(*) AS n
        FROM reports WHERE status = 'resolved' AND $w2 GROUP BY ym", $p2);

    $labels = [];
    $start = new DateTime('first day of this month');
    $start->modify('-' . ($months - 1) . ' months');
    for ($i = 0; $i < $months; $i++) {
        $labels[] = $start->format('Y-m');
        $start->modify('+1 month');
    }

    $byCat = [];
    foreach (array_keys(CATEGORIES) as $c) {
        $byCat[$c] = array_fill_keys($labels, 0);
    }
    $total = array_fill_keys($labels, 0);
    foreach ($filed as $r) {
        if (isset($total[$r['ym']], $byCat[$r['category']])) {
            $byCat[$r['category']][$r['ym']] = (int) $r['n'];
            $total[$r['ym']] += (int) $r['n'];
        }
    }
    $res = array_fill_keys($labels, 0);
    foreach ($resolved as $r) {
        if (isset($res[$r['ym']])) {
            $res[$r['ym']] = (int) $r['n'];
        }
    }

    return [
        // The current month is still running; its label says so, and the charts draw it dashed.
        'labels'      => array_map(static fn($ym) => date('M Y', strtotime($ym . '-01')) . ($ym === date('Y-m') ? ' (so far)' : ''), $labels),
        'filed'       => array_values($total),
        'resolved'    => array_values($res),
        'by_category' => array_map(static fn($c, $series) => [
            'key' => $c, 'label' => CATEGORIES[$c]['label'], 'data' => array_values($series),
        ], array_keys($byCat), $byCat),
    ];
}

function stats_by_category(int $months = 12, ?string $division = null): array
{
    [$w, $p] = stats_scope($months, $division);
    $rows = db_all("SELECT category, COUNT(*) AS n,
            AVG(CASE WHEN status = 'resolved' THEN TIMESTAMPDIFF(HOUR, created_at, closed_at) / 24 END) AS avg_days,
            SUM(status = 'resolved') AS resolved
        FROM reports WHERE $w GROUP BY category", $p);
    $map = [];
    foreach ($rows as $r) {
        $map[$r['category']] = $r;
    }
    $out = [];
    foreach (CATEGORIES as $key => $c) {
        $r = $map[$key] ?? ['n' => 0, 'avg_days' => null, 'resolved' => 0];
        $out[] = [
            'key'      => $key,
            'label'    => $c['label'],
            'count'    => (int) $r['n'],
            'resolved' => (int) $r['resolved'],
            'avg_days' => $r['avg_days'] !== null ? round((float) $r['avg_days'], 1) : null,
        ];
    }
    usort($out, static fn($a, $b) => $b['count'] <=> $a['count']);
    return $out;
}

/** Count per division with the status breakdown, largest first. */
function stats_by_division(int $months = 12): array
{
    [$w, $p] = stats_scope($months, null);
    $rows = db_all("SELECT division, status, COUNT(*) AS n FROM reports WHERE $w GROUP BY division, status", $p);
    $out = [];
    foreach (DIVISIONS as $d) {
        $out[$d] = ['division' => $d, 'total' => 0] + array_fill_keys(array_keys(STATUSES), 0);
    }
    foreach ($rows as $r) {
        if (isset($out[$r['division']]) && isset(STATUSES[$r['status']])) {
            $out[$r['division']][$r['status']] = (int) $r['n'];
            $out[$r['division']]['total'] += (int) $r['n'];
        }
    }
    $out = array_values($out);
    usort($out, static fn($a, $b) => $b['total'] <=> $a['total']);
    return $out;
}

/** 7 x 24 grid of report counts by weekday (Mon..Sun) and hour of filing. */
function stats_heatmap(int $months = 12, ?string $division = null): array
{
    [$w, $p] = stats_scope($months, $division);
    $rows = db_all("SELECT WEEKDAY(created_at) AS d, HOUR(created_at) AS h, COUNT(*) AS n
        FROM reports WHERE $w GROUP BY d, h", $p);
    $grid = array_fill(0, 7, array_fill(0, 24, 0));
    foreach ($rows as $r) {
        $grid[(int) $r['d']][(int) $r['h']] = (int) $r['n'];
    }
    return ['days' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'], 'grid' => $grid];
}

function stats_bundle(int $months, ?string $division, bool $includeDivisions = true): array
{
    $months = in_array($months, [3, 6, 12, 24], true) ? $months : 12;
    return [
        'months'      => $months,
        'division'    => $division,
        'summary'     => stats_summary($months, $division),
        'monthly'     => stats_monthly($months, $division),
        'categories'  => stats_by_category($months, $division),
        'divisions'   => $includeDivisions ? stats_by_division($months) : [],
        'heatmap'     => stats_heatmap($months, $division),
        'generated_at'=> date(DATE_ATOM),
    ];
}
