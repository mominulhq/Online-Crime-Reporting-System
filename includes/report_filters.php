<?php
/**
 * Filters for the dashboard report list and its CSV export, read from the query string.
 * Returns [where-sql, params, active filters].
 */
function report_filters(array $officer): array
{
    $f = [
        'q'        => query_param('q'),
        'category' => query_param('category'),
        'status'   => query_param('status'),
        'division' => query_param('division'),
        'from'     => query_param('from'),
        'to'       => query_param('to'),
        'assigned' => query_param('assigned'),
    ];
    $where = ['1 = 1'];
    $params = [];

    if ($f['q'] !== '') {
        $where[] = '(r.reference_code LIKE ? OR r.title LIKE ? OR r.location LIKE ? OR r.reporter_name LIKE ? OR r.reporter_phone LIKE ?)';
        $like = '%' . addcslashes($f['q'], '%_\\') . '%';
        array_push($params, $like, $like, $like, $like, $like);
    }
    if (isset(CATEGORIES[$f['category']])) { $where[] = 'r.category = ?'; $params[] = $f['category']; } else { $f['category'] = ''; }
    if (isset(STATUSES[$f['status']]))     { $where[] = 'r.status = ?';   $params[] = $f['status']; }   else { $f['status'] = ''; }
    if (in_array($f['division'], DIVISIONS, true)) { $where[] = 'r.division = ?'; $params[] = $f['division']; } else { $f['division'] = ''; }
    foreach (['from' => '>=', 'to' => '<'] as $k => $op) {
        $d = DateTime::createFromFormat('!Y-m-d', $f[$k]);
        if ($d && $d->format('Y-m-d') === $f[$k]) {
            if ($k === 'to') { $d->modify('+1 day'); }
            $where[] = "r.created_at $op ?";
            $params[] = $d->format('Y-m-d');
        } else {
            $f[$k] = '';
        }
    }
    if ($f['assigned'] === 'me') {
        $where[] = 'r.assigned_officer_id = ?';
        $params[] = $officer['id'];
    } elseif ($f['assigned'] === 'none') {
        $where[] = 'r.assigned_officer_id IS NULL';
    } else {
        $f['assigned'] = '';
    }

    return [implode(' AND ', $where), $params, $f];
}
