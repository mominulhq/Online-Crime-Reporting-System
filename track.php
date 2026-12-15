<?php
require __DIR__ . '/includes/bootstrap.php';

$code = strtoupper(query_param('code'));
$report = null;
$updates = [];
$notFound = false;

if ($code !== '') {
    if (!preg_match('/^OCR-[A-Z0-9]{8}$/', $code)) {
        $notFound = true;
    } else {
        // Only non-personal fields are shown on the public tracking page.
        $report = db_one('SELECT id, reference_code, category, title, division, location, incident_date, status, created_at, updated_at, closed_at
                          FROM reports WHERE reference_code = ?', [$code]);
        $notFound = $report === null;
        if ($report) {
            $updates = db_all('SELECT status, note, created_at FROM report_updates
                               WHERE report_id = ? AND is_public = 1 ORDER BY created_at, id', [$report['id']]);
        }
    }
}

$steps = ['pending' => 'Received', 'in_progress' => 'Under investigation', 'resolved' => 'Closed'];
$stepIndex = $report ? ['pending' => 0, 'in_progress' => 1, 'resolved' => 3, 'rejected' => 3][$report['status']] ?? 0 : 0;

$pageTitle = 'Track a Report';
$activeNav = 'track';
require APP_ROOT . '/includes/partials/header.php';
?>

<section class="page-head">
    <div class="container">
        <h1>Track a report</h1>
        <p>Enter the reference code you received when you filed your report.</p>
    </div>
</section>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <form class="track-form" method="get" action="<?= url('track.php') ?>" role="search">
                <label class="visually-hidden" for="code">Reference code</label>
                <div class="input-group input-group-lg">
                    <span class="input-group-text"><i class="bi bi-upc-scan"></i></span>
                    <input class="form-control text-uppercase" id="code" name="code" placeholder="OCR-XXXXXXXX"
                           value="<?= e($code) ?>" pattern="[Oo][Cc][Rr]-[A-Za-z0-9]{8}" required autocomplete="off">
                    <button class="btn btn-primary" type="submit">Track</button>
                </div>
            </form>

            <?php if ($notFound): ?>
                <div class="alert alert-warning mt-4"><i class="bi bi-question-circle"></i>
                    No report was found with the code <strong><?= e($code) ?></strong>. Check the code and try again.</div>
            <?php endif; ?>

            <?php if ($report): ?>
                <div class="track-card mt-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                        <div>
                            <div class="small text-secondary">Reference</div>
                            <div class="fs-5 fw-semibold font-monospace"><?= e($report['reference_code']) ?></div>
                        </div>
                        <?= status_badge($report['status']) ?>
                    </div>

                    <ol class="progress-steps mt-4" aria-label="Progress">
                        <?php $i = 0; foreach ($steps as $key => $label):
                            $state = $i < $stepIndex ? 'done' : ($i === $stepIndex ? 'current' : '');
                            if ($i === 2 && $report['status'] === 'rejected') { $label = 'Closed (rejected)'; }
                            if ($i === 2 && $report['status'] === 'resolved') { $label = 'Resolved'; } ?>
                            <li class="<?= $state ?>"<?= $state === 'current' ? ' aria-current="step"' : '' ?>><span><?= e($label) ?></span></li>
                        <?php $i++; endforeach; ?>
                    </ol>

                    <dl class="row detail-list mt-4 mb-0">
                        <dt class="col-sm-4">Title</dt><dd class="col-sm-8"><?= e($report['title']) ?></dd>
                        <dt class="col-sm-4">Category</dt><dd class="col-sm-8"><?= e(category_label($report['category'])) ?></dd>
                        <dt class="col-sm-4">Location</dt><dd class="col-sm-8"><?= e($report['location']) ?>, <?= e($report['division']) ?></dd>
                        <dt class="col-sm-4">Incident date</dt><dd class="col-sm-8"><?= format_date($report['incident_date']) ?></dd>
                        <dt class="col-sm-4">Filed</dt><dd class="col-sm-8"><?= format_datetime($report['created_at']) ?></dd>
                        <dt class="col-sm-4">Last update</dt><dd class="col-sm-8"><?= e(time_ago($report['updated_at'])) ?></dd>
                    </dl>
                </div>

                <h2 class="h5 mt-5 mb-3">Timeline</h2>
                <ul class="timeline">
                    <?php foreach (array_reverse($updates) as $u): ?>
                        <li class="timeline-item">
                            <div class="timeline-head">
                                <?= status_badge($u['status']) ?>
                                <time class="small text-secondary" datetime="<?= e($u['created_at']) ?>"><?= format_datetime($u['created_at']) ?></time>
                            </div>
                            <?php if ($u['note']): ?><p class="mb-0 mt-2"><?= nl2br(e($u['note'])) ?></p><?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php elseif (!$notFound): ?>
                <div class="info-panel mt-4">
                    <h2 class="h6"><i class="bi bi-info-circle"></i> Where is my reference code?</h2>
                    <p class="mb-0">It was shown on screen right after you submitted your report and starts with <code>OCR-</code>.
                        If you have lost it, contact the police station of the division where you reported the incident.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require APP_ROOT . '/includes/partials/footer.php'; ?>
