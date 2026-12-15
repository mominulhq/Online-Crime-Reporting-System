<?php
/** CSV export of the report list with the same filters as dashboard/reports.php. */
require dirname(__DIR__) . '/includes/bootstrap.php';
require APP_ROOT . '/includes/report_filters.php';
$officer = require_login();

[$where, $params] = report_filters($officer);

$stmt = db_query("SELECT r.reference_code, r.created_at, r.category, r.title, r.description, r.incident_date, r.division, r.location,
                         r.is_anonymous, r.reporter_name, r.reporter_phone, r.reporter_email, r.status, r.closed_at,
                         CONCAT(o.first_name, ' ', o.last_name) AS assigned_to
                  FROM reports r LEFT JOIN officers o ON o.id = r.assigned_officer_id
                  WHERE $where ORDER BY r.created_at DESC", $params);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="reports-' . date('Y-m-d') . '.csv"');
header('Cache-Control: no-store');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so spreadsheet programs read Bangla text correctly
fputcsv($out, ['Reference', 'Filed at', 'Category', 'Title', 'Description', 'Incident date', 'Division', 'Location',
    'Anonymous', 'Reporter', 'Phone', 'Email', 'Status', 'Closed at', 'Assigned to']);

// Neutralise values a spreadsheet would run as a formula.
$safe = static fn($v) => is_string($v) && $v !== '' && strpbrk($v[0], "=+-@\t\r") !== false ? "'" . $v : $v;

while ($r = $stmt->fetch()) {
    fputcsv($out, array_map($safe, [
        $r['reference_code'], $r['created_at'], category_label($r['category']), $r['title'], $r['description'],
        $r['incident_date'], $r['division'], $r['location'], $r['is_anonymous'] ? 'Yes' : 'No',
        $r['reporter_name'], $r['reporter_phone'], $r['reporter_email'],
        STATUSES[$r['status']]['label'] ?? $r['status'], $r['closed_at'], $r['assigned_to'],
    ]));
}
fclose($out);
