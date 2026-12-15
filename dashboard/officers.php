<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
$officer = require_admin();

if (is_post()) {
    csrf_verify();
    $targetId = (int) input('officer_id');
    $action = input('action');
    $target = db_one('SELECT * FROM officers WHERE id = ?', [$targetId]);

    if (!$target) {
        flash('danger', 'Officer not found.');
    } elseif ($targetId === (int) $officer['id']) {
        flash('warning', 'You cannot change your own account here.');
    } else {
        $name = $target['first_name'] . ' ' . $target['last_name'];
        switch ($action) {
            case 'approve':
                db_query('UPDATE officers SET is_active = 1 WHERE id = ?', [$targetId]);
                flash('success', "$name can now sign in.");
                break;
            case 'deactivate':
                db_query('UPDATE officers SET is_active = 0 WHERE id = ?', [$targetId]);
                flash('success', "$name has been deactivated.");
                break;
            case 'make_admin':
            case 'make_officer':
                db_query('UPDATE officers SET role = ? WHERE id = ?', [$action === 'make_admin' ? 'admin' : 'officer', $targetId]);
                flash('success', "$name is now " . ($action === 'make_admin' ? 'an administrator' : 'an officer') . '.');
                break;
            default:
                flash('danger', 'Unknown action.');
        }
    }
    redirect('dashboard/officers.php');
}

$rows = db_all("SELECT o.*,
        (SELECT COUNT(*) FROM reports r WHERE r.assigned_officer_id = o.id AND r.status IN ('pending','in_progress')) AS open_cases,
        (SELECT COUNT(*) FROM reports r WHERE r.assigned_officer_id = o.id AND r.status = 'resolved') AS resolved_cases
    FROM officers o ORDER BY o.is_active ASC, o.role ASC, o.first_name");
$waiting = array_filter($rows, static fn($r) => !(int) $r['is_active']);

$pageTitle = 'Officers';
$activeNav = 'officers';
require APP_ROOT . '/includes/partials/dashboard_header.php';

$action = static function (array $r, string $act, string $label, string $class, string $icon): string {
    return '<form method="post" class="d-inline">' . csrf_field()
        . '<input type="hidden" name="officer_id" value="' . (int) $r['id'] . '">'
        . '<input type="hidden" name="action" value="' . e($act) . '">'
        . '<button class="btn btn-sm ' . e($class) . '" type="submit"><i class="bi ' . e($icon) . '"></i> ' . e($label) . '</button></form>';
};
?>

<?php if ($waiting): ?>
    <div class="alert alert-warning d-flex align-items-center gap-2"><i class="bi bi-person-exclamation fs-5"></i>
        <?= count($waiting) ?> account request<?= count($waiting) === 1 ? ' is' : 's are' ?> waiting for approval.</div>
<?php endif; ?>

<div class="panel">
    <div class="table-responsive">
        <table class="table align-middle mb-0 report-table">
            <thead><tr><th>Name</th><th>Badge</th><th>Station</th><th>Contact</th><th>Role</th><th class="text-end">Open</th><th class="text-end">Resolved</th><th>Last login</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): $self = (int) $r['id'] === (int) $officer['id']; ?>
                <tr class="<?= (int) $r['is_active'] ? '' : 'table-warning' ?>">
                    <td><strong><?= e($r['first_name'] . ' ' . $r['last_name']) ?></strong><?= $self ? ' <span class="badge text-bg-light border">You</span>' : '' ?>
                        <?php if (!(int) $r['is_active']): ?><br><span class="small text-warning-emphasis"><i class="bi bi-hourglass"></i> Waiting for approval</span><?php endif; ?></td>
                    <td class="font-monospace"><?= e($r['badge_no']) ?></td>
                    <td><?= e($r['station']) ?><br><span class="small text-secondary"><?= e($r['division']) ?></span></td>
                    <td class="small"><?= e($r['email']) ?><br><?= e($r['phone']) ?></td>
                    <td><?= e(ROLES[$r['role']] ?? $r['role']) ?></td>
                    <td class="text-end"><?= (int) $r['open_cases'] ?></td>
                    <td class="text-end"><?= (int) $r['resolved_cases'] ?></td>
                    <td class="small text-nowrap"><?= $r['last_login_at'] ? e(time_ago($r['last_login_at'])) : '—' ?></td>
                    <td class="text-end text-nowrap">
                        <?php if (!$self): ?>
                            <?php if (!(int) $r['is_active']): ?>
                                <?= $action($r, 'approve', 'Approve', 'btn-success', 'bi-check-lg') ?>
                            <?php else: ?>
                                <?= $r['role'] === 'admin'
                                    ? $action($r, 'make_officer', 'Make officer', 'btn-light', 'bi-person')
                                    : $action($r, 'make_admin', 'Make admin', 'btn-light', 'bi-shield-lock') ?>
                                <?= $action($r, 'deactivate', 'Deactivate', 'btn-outline-danger', 'bi-slash-circle') ?>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require APP_ROOT . '/includes/partials/dashboard_footer.php'; ?>
