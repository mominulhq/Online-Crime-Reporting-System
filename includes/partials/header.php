<?php
/**
 * Public page header. Set $pageTitle and $activeNav before including.
 * @var string|null $pageTitle
 * @var string|null $activeNav
 */
$pageTitle = $pageTitle ?? null;
$activeNav = $activeNav ?? '';
$nav = [
    'home'   => ['index.php', 'Home'],
    'report' => ['report.php', 'File a Report'],
    'track'  => ['track.php', 'Track Report'],
    'stats'  => ['statistics.php', 'Crime Statistics'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Report crimes, missing persons, missing vehicles and lost items online, track the investigation, and explore crime statistics across Bangladesh.">
    <title><?= e($pageTitle ? $pageTitle . ' · ' . config('app_name') : config('app_name')) ?></title>
    <link rel="icon" href="<?= asset('img/favicon.svg') ?>" type="image/svg+xml">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= asset('css/app.css') ?>" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100">
<a class="visually-hidden-focusable skip-link" href="#main">Skip to content</a>

<div class="emergency-bar">
    <div class="container d-flex flex-wrap gap-3 justify-content-between align-items-center">
        <span><i class="bi bi-telephone-fill" aria-hidden="true"></i> In an emergency call <strong>999</strong> (National Emergency Service)</span>
        <span class="d-none d-md-inline">This portal is for non-emergency reports and follow-up.</span>
    </div>
</div>

<nav class="navbar navbar-expand-lg site-nav sticky-top" aria-label="Main navigation">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="<?= url('index.php') ?>">
            <img src="<?= asset('img/logo.svg') ?>" alt="" width="34" height="34">
            <span class="brand-text">Online Crime <span>Reporting</span></span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">
                <?php foreach ($nav as $key => [$href, $label]): ?>
                    <li class="nav-item">
                        <a class="nav-link<?= $activeNav === $key ? ' active' : '' ?>"
                           <?= $activeNav === $key ? 'aria-current="page"' : '' ?>
                           href="<?= url($href) ?>"><?= e($label) ?></a>
                    </li>
                <?php endforeach; ?>
                <li class="nav-item ms-lg-2">
                    <?php if (current_officer()): ?>
                        <a class="btn btn-sm btn-outline-light" href="<?= url('dashboard/index.php') ?>"><i class="bi bi-speedometer2"></i> Dashboard</a>
                    <?php else: ?>
                        <a class="btn btn-sm btn-outline-light" href="<?= url('login.php') ?>"><i class="bi bi-person-badge"></i> Officer Login</a>
                    <?php endif; ?>
                </li>
            </ul>
        </div>
    </div>
</nav>

<main id="main" class="flex-grow-1">
<?php foreach (take_flashes() as $f): ?>
    <div class="container mt-3">
        <div class="alert alert-<?= e($f['type']) ?> alert-dismissible fade show" role="alert">
            <?= e($f['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    </div>
<?php endforeach; ?>
