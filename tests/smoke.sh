#!/usr/bin/env bash
# End-to-end smoke test against a running instance with the demo data loaded.
#   BASE_URL=http://localhost:8080 bash tests/smoke.sh
set -euo pipefail

BASE="${BASE_URL:-http://localhost:8080}"
JAR="$(mktemp)"
trap 'rm -f "$JAR" /tmp/ocrs_page.html' EXIT
fail=0

check() { # name, url, expected status, expected text
    local code
    code=$(curl -s -o /tmp/ocrs_page.html -w '%{http_code}' -b "$JAR" -c "$JAR" "$2")
    if [[ "$code" != "$3" ]] || { [[ -n "${4:-}" ]] && ! grep -q "$4" /tmp/ocrs_page.html; }; then
        echo "FAIL  $1 ($2): HTTP $code"; fail=1
    else
        echo "ok    $1"
    fi
}
token() { grep -o 'name="_csrf" value="[a-f0-9]*"' /tmp/ocrs_page.html | head -1 | sed 's/.*value="\([a-f0-9]*\)"/\1/'; }

# Public pages
check "home page"          "$BASE/index.php"        200 "Report a crime online"
check "statistics page"    "$BASE/statistics.php"   200 "statsData"
check "report form"        "$BASE/report.php"       200 "File a report"
check "tracking page"      "$BASE/track.php"        200 "Track a report"
check "stats API"          "$BASE/api/stats.php?months=6&division=Dhaka" 200 '"summary"'
check "dashboard guarded"  "$BASE/dashboard/index.php" 302

# File a report and track it
check "report form again"  "$BASE/report.php"       200
CSRF=$(token)
LOC=$(curl -s -o /dev/null -w '%{redirect_url}' -b "$JAR" -c "$JAR" "$BASE/report.php" \
    --data-urlencode "_csrf=$CSRF" --data-urlencode "category=lost_item" \
    --data-urlencode "title=Lost wallet at Farmgate" \
    --data-urlencode "description=Black leather wallet with NID card lost near the foot over-bridge." \
    --data-urlencode "incident_date=$(date +%Y-%m-%d)" --data-urlencode "division=Dhaka" \
    --data-urlencode "location=Farmgate" --data-urlencode "reporter_name=Test Reporter" \
    --data-urlencode "reporter_gender=female" --data-urlencode "reporter_phone=01712345678")
REF=$(echo "$LOC" | grep -o 'OCR-[A-Z0-9]\{8\}' || true)
if [[ -z "$REF" ]]; then echo "FAIL  submit report (redirect: $LOC)"; fail=1; else echo "ok    submit report -> $REF"; fi
check "success page"       "$BASE/report.php?submitted=$REF" 200 "$REF"
check "track new report"   "$BASE/track.php?code=$REF"       200 "Report received"
check "unknown code"       "$BASE/track.php?code=OCR-ZZZZZZZZ" 200 "No report was found"

# Officer login and dashboard
check "login page"         "$BASE/login.php"        200 "Officer login"
CSRF=$(token)
curl -s -o /dev/null -b "$JAR" -c "$JAR" "$BASE/login.php" \
    --data-urlencode "_csrf=$CSRF" --data-urlencode "email=admin@ocrs.test" --data-urlencode "password=Admin@1234"
check "dashboard"          "$BASE/dashboard/index.php"   200 "Welcome back"
check "report list"        "$BASE/dashboard/reports.php?status=pending&division=Dhaka" 200 "report"
check "report detail"      "$BASE/dashboard/view.php?id=1" 200 "Update case"
check "officers (admin)"   "$BASE/dashboard/officers.php" 200 "Waiting for approval"
check "CSV export"         "$BASE/dashboard/export.php?category=cyber_crime" 200 "Reference"

# Security checks
code=$(curl -s -o /dev/null -w '%{http_code}' -b "$JAR" -c "$JAR" "$BASE/report.php" --data "category=other")
[[ "$code" == "419" ]] && echo "ok    POST without CSRF token rejected" || { echo "FAIL  POST without CSRF token returned $code"; fail=1; }
code=$(curl -s -o /dev/null -w '%{http_code}' "$BASE/includes/db.php")
[[ "$code" == "403" || "$code" == "404" ]] && echo "ok    includes/ not web-accessible" || { echo "FAIL  includes/ returned $code"; fail=1; }

exit $fail
