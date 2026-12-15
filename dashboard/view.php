<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
$officer = require_login();

$id = (int) query_param('id');
$report = db_one('SELECT r.*, o.first_name AS officer_first, o.last_name AS officer_last, o.badge_no AS officer_badge
                  FROM reports r LEFT JOIN officers o ON o.id = r.assigned_officer_id WHERE r.id = ?', [$id]);
if (!$report) {
    http_response_code(404);
    flash('warning', 'That report does not exist.');
    redirect('dashboard/reports.php');
}

$errors = [];
if (is_post()) {
    csrf_verify();
    $status = input('status');
    $note = input('note');
    $isPublic = isset($_POST['is_public']) ? 1 : 0;
    $assign = input('assigned_officer_id');
    $assignId = $assign === '' ? null : (int) $assign;
    $category = input('category');

    if (!isset(STATUSES[$status])) $errors[] = 'Choose a valid status.';
    if (!isset(CATEGORIES[$category])) $errors[] = 'Choose a valid category.';
    if ($assignId !== null && !db_value('SELECT 1 FROM officers WHERE id = ? AND is_active = 1', [$assignId])) $errors[] = 'Choose an active officer.';
    if (in_array($status, ['resolved', 'rejected'], true) && $note === '' && $status !== $report['status']) {
        $errors[] = 'Add a note explaining the outcome when closing a report.';
    }
    $changed = $status !== $report['status'] || $assignId !== ($report['assigned_officer_id'] !== null ? (int) $report['assigned_officer_id'] : null)
        || $category !== $report['category'] || $note !== '';
    if (!$changed) $errors[] = 'Nothing to update: change the status, the assignment or the category, or add a note.';

    if (!$errors) {
        $closedAt = in_array($status, ['resolved', 'rejected'], true)
            ? ($report['closed_at'] && in_array($report['status'], ['resolved', 'rejected'], true) ? $report['closed_at'] : date('Y-m-d H:i:s'))
            : null;

        db()->beginTransaction();
        db_query('UPDATE reports SET status = ?, assigned_officer_id = ?, category = ?, closed_at = ? WHERE id = ?',
            [$status, $assignId, $category, $closedAt, $id]);

        $auto = [];
        if ($assignId !== ($report['assigned_officer_id'] !== null ? (int) $report['assigned_officer_id'] : null)) {
            $who = $assignId ? db_one('SELECT first_name, last_name FROM officers WHERE id = ?', [$assignId]) : null;
            $auto[] = $who ? 'Assigned to ' . $who['first_name'] . ' ' . $who['last_name'] . '.' : 'Assignment removed.';
        }
        if ($category !== $report['category']) {
            $auto[] = 'Category changed from ' . category_label($report['category']) . ' to ' . category_label($category) . '.';
        }
        // Internal changes (assignment, category) are logged as private entries; the officer's note follows its own visibility.
        if ($auto) {
            db_query('INSERT INTO report_updates (report_id, officer_id, status, note, is_public) VALUES (?, ?, ?, ?, 0)',
                [$id, $officer['id'], $status, implode(' ', $auto)]);
        }
        if ($note !== '' || $status !== $report['status']) {
            db_query('INSERT INTO report_updates (report_id, officer_id, status, note, is_public) VALUES (?, ?, ?, ?, ?)',
                [$id, $officer['id'], $status, $note !== '' ? $note : null, $isPublic]);
        }
        db()->commit();

        flash('success', 'Report ' . $report['reference_code'] . ' updated.');
        redirect('dashboard/view.php', ['id' => $id]);
    }
}

$updates = db_all('SELECT u.*, o.first_name, o.last_name FROM report_updates u
                   LEFT JOIN officers o ON o.id = u.officer_id WHERE u.report_id = ? ORDER BY u.created_at DESC, u.id DESC', [$id]);
$officers = db_all("SELECT id, first_name, last_name, badge_no, division FROM officers WHERE is_active = 1
                    ORDER BY (division = ?) DESC, first_name", [$report['division']]);
$similar = db_all("SELECT id, reference_code, title, status, created_at FROM reports
                   WHERE id <> ? AND category = ? AND division = ? AND created_at >= DATE_SUB(?, INTERVAL 30 DAY) AND created_at <= DATE_ADD(?, INTERVAL 30 DAY)
                   ORDER BY ABS(TIMESTAMPDIFF(HOUR, created_at, ?)) LIMIT 5",
    [$id, $report['category'], $report['division'], $report['created_at'], $report['created_at'], $report['created_at']]);

$pageTitle = 'Report ' . $report['reference_code'];
$activeNav = 'reports';
require APP_ROOT . '/includes/partials/dashboard_header.php';
$openDays = (int) floor((strtotime($report['closed_at'] ?? 'now') - strtotime($report['created_at'])) / 86400);
?>

<a class="small d-inline-block mb-3" href="<?= url('dashboard/reports.php') ?>"><i class="bi bi-arrow-left"></i> All reports</a>

<?php if ($errors): ?>
    <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-xl-8">
        <div class="panel">
            <div class="panel-body">
                <div class="d-flex flex-wrap gap-2 justify-content-between align-items-start">
                    <div>
                        <div class="small text-secondary"><i class="bi <?= e(CATEGORIES[$report['category']]['icon'] ?? 'bi-dot') ?>"></i> <?= e(category_label($report['category'])) ?></div>
                        <h2 class="h4 mt-1 mb-1"><?= e($report['title']) ?></h2>
                        <div class="small text-secondary">Filed <?= format_datetime($report['created_at']) ?> · <?= $report['closed_at'] ? 'closed after' : 'open for' ?> <?= $openDays ?> day<?= $openDays === 1 ? '' : 's' ?></div>
                    </div>
                    <?= status_badge($report['status']) ?>
                </div>
                <hr>
                <h3 class="h6 text-uppercase text-secondary">Description</h3>
                <p class="report-description"><?= nl2br(e($report['description'])) ?></p>
                <dl class="row detail-list mb-0">
                    <dt class="col-sm-3">Incident date</dt><dd class="col-sm-9"><?= format_date($report['incident_date']) ?></dd>
                    <dt class="col-sm-3">Location</dt><dd class="col-sm-9"><?= e($report['location']) ?>, <?= e($report['division']) ?> Division</dd>
                    <dt class="col-sm-3">Assigned to</dt><dd class="col-sm-9"><?= $report['officer_first'] ? e($report['officer_first'] . ' ' . $report['officer_last'] . ' (' . $report['officer_badge'] . ')') : 'Not assigned' ?></dd>
                </dl>
            </div>
        </div>

        <div class="panel mt-4">
            <div class="panel-head"><h2 class="panel-title">Timeline</h2></div>
            <div class="panel-body">
                <ul class="timeline">
                    <?php foreach ($updates as $u): ?>
                        <li class="timeline-item<?= $u['is_public'] ? '' : ' is-private' ?>">
                            <div class="timeline-head">
                                <?= status_badge($u['status']) ?>
                                <span class="small"><?= $u['first_name'] ? e($u['first_name'] . ' ' . $u['last_name']) : 'System' ?></span>
                                <?php if (!$u['is_public']): ?><span class="badge text-bg-light border"><i class="bi bi-eye-slash"></i> Internal</span><?php endif; ?>
                                <time class="small text-secondary ms-auto" datetime="<?= e($u['created_at']) ?>"><?= format_datetime($u['created_at']) ?></time>
                            </div>
                            <?php if ($u['note']): ?><p class="mb-0 mt-2"><?= nl2br(e($u['note'])) ?></p><?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <form class="panel" method="post" action="<?= url('dashboard/view.php', ['id' => $id]) ?>">
            <?= csrf_field() ?>
            <div class="panel-head"><h2 class="panel-title">Update case</h2></div>
            <div class="panel-body">
                <div class="mb-3">
                    <label class="form-label" for="status">Status</label>
                    <select class="form-select" id="status" name="status">
                        <?php foreach (STATUSES as $k => $s): ?><option value="<?= e($k) ?>"<?= selected(($_POST['status'] ?? $report['status']) === $k) ?>><?= e($s['label']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="assigned_officer_id">Assigned officer</label>
                    <select class="form-select" id="assigned_officer_id" name="assigned_officer_id">
                        <option value="">Not assigned</option>
                        <option value="<?= (int) $officer['id'] ?>"<?= selected((int) $report['assigned_officer_id'] === (int) $officer['id']) ?>>Me (<?= e($officer['first_name'] . ' ' . $officer['last_name']) ?>)</option>
                        <?php foreach ($officers as $o): if ((int) $o['id'] === (int) $officer['id']) continue; ?>
                            <option value="<?= (int) $o['id'] ?>"<?= selected((int) $report['assigned_officer_id'] === (int) $o['id']) ?>><?= e($o['first_name'] . ' ' . $o['last_name'] . ' · ' . $o['division']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="category">Category</label>
                    <select class="form-select" id="category" name="category">
                        <?php foreach (CATEGORIES as $k => $c): ?><option value="<?= e($k) ?>"<?= selected($report['category'] === $k) ?>><?= e($c['label']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label" for="note">Note</label>
                    <textarea class="form-control" id="note" name="note" rows="4" placeholder="What was done, next steps, outcome…"><?= old('note') ?></textarea>
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" id="is_public" name="is_public" value="1"<?= checked(!is_post() || isset($_POST['is_public'])) ?>>
                    <label class="form-check-label" for="is_public">Show this note to the reporter</label>
                </div>
                <div class="d-grid"><button class="btn btn-primary" type="submit"><i class="bi bi-save"></i> Save update</button></div>
            </div>
        </form>

        <div class="panel mt-4">
            <div class="panel-head"><h2 class="panel-title">Reporter</h2></div>
            <div class="panel-body">
                <?php if ($report['is_anonymous']): ?>
                    <p class="mb-0 text-secondary"><i class="bi bi-incognito"></i> This report was filed anonymously.</p>
                <?php else: ?>
                    <dl class="row detail-list mb-0">
                        <dt class="col-4">Name</dt><dd class="col-8"><?= e($report['reporter_name']) ?></dd>
                        <dt class="col-4">Gender</dt><dd class="col-8"><?= e(GENDERS[$report['reporter_gender']] ?? '—') ?></dd>
                        <dt class="col-4">Phone</dt><dd class="col-8"><a href="tel:<?= e($report['reporter_phone']) ?>"><?= e($report['reporter_phone']) ?></a></dd>
                        <dt class="col-4">Email</dt><dd class="col-8"><?= $report['reporter_email'] ? '<a href="mailto:' . e($report['reporter_email']) . '">' . e($report['reporter_email']) . '</a>' : '—' ?></dd>
                        <dt class="col-4">NID</dt><dd class="col-8"><?= e($report['reporter_nid'] ?: '—') ?></dd>
                    </dl>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($similar): ?>
            <div class="panel mt-4">
                <div class="panel-head"><h2 class="panel-title">Similar reports nearby</h2></div>
                <div class="list-group list-group-flush">
                    <?php foreach ($similar as $s): ?>
                        <a class="list-group-item list-group-item-action" href="<?= url('dashboard/view.php', ['id' => $s['id']]) ?>">
                            <div class="d-flex justify-content-between gap-2"><span class="font-monospace small"><?= e($s['reference_code']) ?></span><?= status_badge($s['status']) ?></div>
                            <div class="small text-truncate"><?= e($s['title']) ?></div>
                        </a>
                    <?php endforeach; ?>
                </div>
                <div class="panel-foot small text-secondary">Same category and division within 30 days. May point to a pattern.</div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require APP_ROOT . '/includes/partials/dashboard_footer.php'; ?>
