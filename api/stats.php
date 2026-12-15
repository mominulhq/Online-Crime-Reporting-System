<?php
/**
 * GET api/stats.php?months=12&division=Dhaka
 *
 * Aggregated, anonymised statistics as JSON: counts and averages only, never
 * names, contact details or report text. Used by the statistics page and the dashboard.
 */
require dirname(__DIR__) . '/includes/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_response(['error' => 'Method not allowed'], 405);
}

$months = (int) (query_param('months') ?: 12);
$division = query_param('division');
$division = in_array($division, DIVISIONS, true) ? $division : null;

json_response(stats_bundle($months, $division));
