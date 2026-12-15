<?php
/**
 * Officer dashboard layout (top). Requires a signed-in officer in $officer.
 * @var array $officer
 * @var string|null $pageTitle
 * @var string|null $activeNav
 */
$activeNav = $activeNav ?? '';
$pendingCount = (int) db_value("SELECT COUNT(*) FROM reports WHERE status = 'pending'");
$approvals = is_admin() ? (int) db_value('SELECT COUNT(*) FROM officers WHERE is_active = 0') : 0;
$items = [
    'overview' => ['dashboard/index.php', 'bi-grid-1x2', 'Overview', null],
    'reports'  => ['dashboard/reports.php', 'bi-folder2-open', 'Reports', $pendingCount],
    'mine'     => ['dashboard/reports.php?assigned=me', 'bi-person-check', 'Assigned to me', null],
];
if (is_admin()) {
    $items['officers'] = ['dashboard/officers.php', 'bi-people', 'Officers', $approvals];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?= e(($pageTitle ?? 'Dashboard') . ' · Officer Dashboard') ?></title>
    <link rel="icon" href="<?= asset('img/favicon.svg') ?>" type="image/svg+xml">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= asset('css/app.css') ?>" rel="stylesheet">
    <link href="<?= asset('css/dashboard.css') ?>" rel="stylesheet">
</head>
<body class="dashboard-body">
<a class="visually-hidden-focusable skip-link" href="#main">Skip to content</a>

<div class="dash-shell">
    <aside class="dash-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="dashSidebar" aria-label="Dashboard navigation">
        <div class="offcanvas-header d-lg-none">
            <span class="text-white fw-semibold">Menu</span>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#dashSidebar" aria-label="Close"></button>
        </div>
        <a class="dash-brand" href="<?= url('dashboard/index.php') ?>">
            <img src="<?= asset('img/logo.svg') ?>" alt="" width="32" height="32">
            <span>OCRS <small>Officer Portal</small></span>
        </a>
        <nav class="dash-nav">
            <?php foreach ($items as $key => [$href, $icon, $label, $badge]): ?>
                <a class="dash-link<?= $activeNav === $key ? ' active' : '' ?>" href="<?= url($href) ?>"
                   <?= $activeNav === $key ? 'aria-current="page"' : '' ?>>
                    <i class="bi <?= e($icon) ?>" aria-hidden="true"></i>
                    <span><?= e($label) ?></span>
                    <?php if ($badge): ?><span class="dash-badge" title="<?= e($key === 'officers' ? 'Waiting for approval' : 'Pending reports') ?>"><?= (int) $badge ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
            <div class="dash-nav-sep"></div>
            <a class="dash-link" href="<?= url('statistics.php') ?>"><i class="bi bi-bar-chart-line" aria-hidden="true"></i><span>Public statistics</span></a>
            <a class="dash-link" href="<?= url('index.php') ?>"><i class="bi bi-house" aria-hidden="true"></i><span>Public site</span></a>
        </nav>
        <div class="dash-user">
            <div class="dash-avatar" aria-hidden="true"><?= e(mb_substr($officer['first_name'], 0, 1) . mb_substr($officer['last_name'], 0, 1)) ?></div>
            <div class="flex-grow-1 min-w-0">
                <div class="fw-semibold text-truncate"><?= e($officer['first_name'] . ' ' . $officer['last_name']) ?></div>
                <div class="small text-truncate"><?= e(ROLES[$officer['role']] ?? $officer['role']) ?> · <?= e($officer['badge_no']) ?></div>
            </div>
            <form method="post" action="<?= url('logout.php') ?>">
                <?= csrf_field() ?>
                <button class="btn btn-sm btn-link text-white-50 p-0" title="Sign out" aria-label="Sign out"><i class="bi bi-box-arrow-right fs-5"></i></button>
            </form>
        </div>
    </aside>

    <div class="dash-main">
        <header class="dash-topbar">
            <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#dashSidebar" aria-controls="dashSidebar" aria-label="Open menu">
                <i class="bi bi-list"></i>
            </button>
            <h1 class="dash-title"><?= e($pageTitle ?? 'Dashboard') ?></h1>
            <span class="ms-auto small text-secondary d-none d-md-inline"><i class="bi bi-calendar3"></i> <?= date('l, d F Y') ?></span>
        </header>
        <main id="main" class="dash-content">
            <?php foreach (take_flashes() as $f): ?>
                <div class="alert alert-<?= e($f['type']) ?> alert-dismissible fade show" role="alert">
                    <?= e($f['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endforeach; ?>
