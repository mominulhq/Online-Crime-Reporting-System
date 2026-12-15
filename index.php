<?php
require __DIR__ . '/includes/bootstrap.php';

$summary = stats_summary(12);
$pageTitle = null;
$activeNav = 'home';
require APP_ROOT . '/includes/partials/header.php';
?>

<section class="hero">
    <div class="container py-5">
        <div class="row align-items-center g-5">
            <div class="col-lg-7">
                <span class="hero-kicker"><i class="bi bi-shield-check"></i> Bangladesh &middot; Citizen services</span>
                <h1 class="hero-title">Report a crime online.<br>Follow it until it is solved.</h1>
                <p class="hero-lead">File a report about a crime, a missing person, a missing vehicle or a lost item in a few minutes,
                    without visiting a police station. You get a reference code to follow every step of the investigation.</p>
                <div class="d-flex flex-wrap gap-2 mt-4">
                    <a class="btn btn-accent btn-lg" href="<?= url('report.php') ?>"><i class="bi bi-pencil-square"></i> File a report</a>
                    <a class="btn btn-outline-light btn-lg" href="<?= url('track.php') ?>"><i class="bi bi-search"></i> Track a report</a>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="hero-card">
                    <div class="d-flex justify-content-between align-items-baseline mb-3">
                        <h2 class="h6 text-uppercase text-secondary mb-0">Last 12 months</h2>
                        <a class="small" href="<?= url('statistics.php') ?>">All statistics <i class="bi bi-arrow-right"></i></a>
                    </div>
                    <div class="row g-3">
                        <div class="col-6"><div class="mini-stat"><span class="mini-value"><?= number_format($summary['total']) ?></span><span class="mini-label">Reports filed</span></div></div>
                        <div class="col-6"><div class="mini-stat"><span class="mini-value"><?= e($summary['resolution_rate']) ?>%</span><span class="mini-label">Resolved</span></div></div>
                        <div class="col-6"><div class="mini-stat"><span class="mini-value"><?= $summary['avg_days'] !== null ? e($summary['avg_days']) : '—' ?></span><span class="mini-label">Average days to resolve</span></div></div>
                        <div class="col-6"><div class="mini-stat"><span class="mini-value"><?= number_format($summary['this_month']) ?></span><span class="mini-label">Filed this month</span></div></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="container py-5">
    <div class="section-head">
        <h2>How it works</h2>
        <p>Three steps from filing a report to getting an answer.</p>
    </div>
    <div class="row g-4">
        <?php foreach ([
            ['bi-pencil-square', '1. Describe what happened', 'Choose a category, tell us where and when it happened, and add any detail that can help. You may report anonymously.'],
            ['bi-upc-scan', '2. Keep your reference code', 'Every report gets a unique code such as OCR-7K2M9QXA. It is the only thing you need to follow your case.'],
            ['bi-clipboard-check', '3. Follow the investigation', 'Officers review the report, investigate and post updates. You see each status change and note on the tracking page.'],
        ] as [$icon, $title, $text]): ?>
            <div class="col-md-4">
                <div class="step-card h-100">
                    <div class="step-icon"><i class="bi <?= $icon ?>" aria-hidden="true"></i></div>
                    <h3 class="h5"><?= e($title) ?></h3>
                    <p class="mb-0"><?= e($text) ?></p>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="bg-soft py-5">
    <div class="container">
        <div class="section-head">
            <h2>What you can report</h2>
            <p>Pick the category that fits best; an officer can re-classify it later if needed.</p>
        </div>
        <div class="row g-3">
            <?php foreach (CATEGORIES as $key => $c): ?>
                <div class="col-sm-6 col-lg-4">
                    <a class="category-card" href="<?= url('report.php', ['category' => $key]) ?>">
                        <i class="bi <?= e($c['icon']) ?>" aria-hidden="true"></i>
                        <span>
                            <strong><?= e($c['label']) ?></strong>
                            <small><?= e($c['hint']) ?></small>
                        </span>
                        <i class="bi bi-chevron-right ms-auto" aria-hidden="true"></i>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="container py-5">
    <div class="row g-5 align-items-center">
        <div class="col-lg-6">
            <div class="section-head text-start mb-3">
                <h2>Why report online?</h2>
            </div>
            <p>Crime in Bangladesh takes many forms, from theft and extortion to fraud, drug trafficking and, increasingly, cyber crime.
                Many incidents are never reported because going to a station takes time. An online report reaches the police directly,
                is recorded with a time stamp, and can be followed without repeated visits.</p>
            <ul class="check-list">
                <li>Available 24 hours a day, from any phone or computer</li>
                <li>Anonymous reporting for sensitive cases</li>
                <li>Every status change and officer note is visible to you</li>
                <li>Aggregated, anonymised statistics are open to everyone</li>
            </ul>
        </div>
        <div class="col-lg-6">
            <div class="info-panel">
                <h3 class="h5"><i class="bi bi-exclamation-triangle"></i> Before you report</h3>
                <ul class="mb-0">
                    <li>If someone is in danger right now, call <strong>999</strong>.</li>
                    <li>For a General Diary (GD) or First Information Report (FIR) with legal effect, the police station may still ask you to visit in person.</li>
                    <li>False reports are an offence. Please give accurate information.</li>
                    <li>Do not include passwords, PINs or bank card numbers in the description.</li>
                </ul>
            </div>
        </div>
    </div>
</section>

<?php require APP_ROOT . '/includes/partials/footer.php'; ?>
