<?php
require __DIR__ . '/includes/bootstrap.php';

$errors = [];

if (is_post()) {
    csrf_verify();

    $data = [
        'category'      => input('category'),
        'title'         => input('title'),
        'description'   => input('description'),
        'incident_date' => input('incident_date'),
        'division'      => input('division'),
        'location'      => input('location'),
        'is_anonymous'  => isset($_POST['is_anonymous']) ? 1 : 0,
        'reporter_name'   => input('reporter_name'),
        'reporter_gender' => input('reporter_gender'),
        'reporter_phone'  => preg_replace('/[\s-]/', '', input('reporter_phone')),
        'reporter_email'  => mb_strtolower(input('reporter_email')),
        'reporter_nid'    => input('reporter_nid'),
    ];

    if (!isset(CATEGORIES[$data['category']]))            $errors['category'] = 'Choose a category.';
    if (mb_strlen($data['title']) < 5 || mb_strlen($data['title']) > 150) $errors['title'] = 'Give a short title (5 to 150 characters).';
    if (mb_strlen($data['description']) < 20)             $errors['description'] = 'Describe what happened in at least 20 characters.';
    $d = DateTime::createFromFormat('!Y-m-d', $data['incident_date']);
    if (!$d || $d->format('Y-m-d') !== $data['incident_date'] || $d > new DateTime('today')) {
        $errors['incident_date'] = 'Enter a valid date that is not in the future.';
    }
    if (!in_array($data['division'], DIVISIONS, true))   $errors['division'] = 'Choose a division.';
    if (mb_strlen($data['location']) < 3)                 $errors['location'] = 'Enter the area, thana or address.';

    if ($data['is_anonymous']) {
        foreach (['reporter_name', 'reporter_gender', 'reporter_phone', 'reporter_email', 'reporter_nid'] as $k) {
            $data[$k] = null;
        }
    } else {
        if (mb_strlen($data['reporter_name']) < 3)        $errors['reporter_name'] = 'Enter your full name.';
        if (!isset(GENDERS[$data['reporter_gender']]))    $errors['reporter_gender'] = 'Choose a gender.';
        if (!valid_bd_phone($data['reporter_phone']))     $errors['reporter_phone'] = 'Enter a Bangladeshi mobile number, e.g. 01712345678.';
        if ($data['reporter_email'] !== '' && !filter_var($data['reporter_email'], FILTER_VALIDATE_EMAIL)) {
            $errors['reporter_email'] = 'Enter a valid email address or leave it empty.';
        }
        if ($data['reporter_nid'] !== '' && !preg_match('/^(\d{10}|\d{13}|\d{17})$/', $data['reporter_nid'])) {
            $errors['reporter_nid'] = 'A national ID has 10, 13 or 17 digits.';
        }
        $data['reporter_email'] = $data['reporter_email'] ?: null;
        $data['reporter_nid'] = $data['reporter_nid'] ?: null;
    }

    if (!$errors) {
        $code = generate_reference_code();
        db()->beginTransaction();
        db_query('INSERT INTO reports (reference_code, category, title, description, incident_date, division, location,
                    is_anonymous, reporter_name, reporter_gender, reporter_phone, reporter_email, reporter_nid)
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
            $code, $data['category'], $data['title'], $data['description'], $data['incident_date'], $data['division'],
            $data['location'], $data['is_anonymous'], $data['reporter_name'], $data['reporter_gender'],
            $data['reporter_phone'], $data['reporter_email'], $data['reporter_nid'],
        ]);
        $id = (int) db()->lastInsertId();
        db_query("INSERT INTO report_updates (report_id, status, note) VALUES (?, 'pending', 'Report received. It will be reviewed by an officer.')", [$id]);
        db()->commit();

        $_SESSION['last_reference'] = $code;
        redirect('report.php', ['submitted' => $code]);
    }
}

$submitted = query_param('submitted');
$showSuccess = $submitted !== '' && ($_SESSION['last_reference'] ?? '') === $submitted;
$preselect = is_string($_POST['category'] ?? null) ? $_POST['category'] : query_param('category');

$pageTitle = 'File a Report';
$activeNav = 'report';
$pageScripts = ['js/report-form.js'];
require APP_ROOT . '/includes/partials/header.php';

/** Validation message for one field. */
$fieldError = static function (string $key) use ($errors): string {
    return isset($errors[$key]) ? '<div class="invalid-feedback d-block">' . e($errors[$key]) . '</div>' : '';
};
$invalid = static fn(string $key): string => isset($errors[$key]) ? ' is-invalid' : '';
?>

<section class="page-head">
    <div class="container">
        <h1>File a report</h1>
        <p>Your report goes straight to the officers of the division you select. Fields marked <span class="req">*</span> are required.</p>
    </div>
</section>

<div class="container py-4">
<?php if ($showSuccess): ?>
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="success-card text-center">
                <div class="success-icon"><i class="bi bi-check2-circle" aria-hidden="true"></i></div>
                <h2>Your report has been received</h2>
                <p class="text-secondary">Keep this reference code. You need it to follow your report.</p>
                <div class="reference-box">
                    <code id="refCode"><?= e($submitted) ?></code>
                    <button class="btn btn-sm btn-outline-primary" type="button" data-copy="#refCode"><i class="bi bi-clipboard"></i> Copy</button>
                </div>
                <div class="d-flex flex-wrap justify-content-center gap-2 mt-4">
                    <a class="btn btn-primary" href="<?= url('track.php', ['code' => $submitted]) ?>"><i class="bi bi-search"></i> Track this report</a>
                    <a class="btn btn-outline-secondary" href="<?= url('report.php') ?>">File another report</a>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
    <?php if ($errors): ?>
        <div class="alert alert-danger"><i class="bi bi-exclamation-octagon"></i> Please correct the highlighted fields.</div>
    <?php endif; ?>

    <form method="post" action="<?= url('report.php') ?>" class="row g-4" novalidate>
        <?= csrf_field() ?>
        <div class="col-lg-8">
            <div class="form-card">
                <h2 class="form-card-title"><i class="bi bi-1-circle"></i> What happened</h2>

                <fieldset class="mb-3">
                    <legend class="form-label">Category <span class="req">*</span></legend>
                    <div class="category-picker">
                        <?php foreach (CATEGORIES as $key => $c): ?>
                            <input type="radio" class="btn-check" name="category" id="cat-<?= e($key) ?>" value="<?= e($key) ?>"
                                   autocomplete="off" required<?= checked($preselect === $key) ?>>
                            <label class="category-option" for="cat-<?= e($key) ?>">
                                <i class="bi <?= e($c['icon']) ?>" aria-hidden="true"></i><?= e($c['label']) ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <?= $fieldError('category') ?>
                </fieldset>

                <div class="mb-3">
                    <label class="form-label" for="title">Short title <span class="req">*</span></label>
                    <input class="form-control<?= $invalid('title') ?>" id="title" name="title" maxlength="150" required
                           placeholder="e.g. Mobile phone snatched near Farmgate bus stop" value="<?= old('title') ?>">
                    <?= $fieldError('title') ?>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="description">Description <span class="req">*</span></label>
                    <textarea class="form-control<?= $invalid('description') ?>" id="description" name="description" rows="6" required
                              placeholder="What happened, who was involved, descriptions of people or vehicles, anything that can help."><?= old('description') ?></textarea>
                    <div class="form-text"><span id="descCount">0</span> characters (minimum 20)</div>
                    <?= $fieldError('description') ?>
                </div>

                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label" for="incident_date">Date of incident <span class="req">*</span></label>
                        <input type="date" class="form-control<?= $invalid('incident_date') ?>" id="incident_date" name="incident_date"
                               max="<?= date('Y-m-d') ?>" required value="<?= old('incident_date', date('Y-m-d')) ?>">
                        <?= $fieldError('incident_date') ?>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="division">Division <span class="req">*</span></label>
                        <select class="form-select<?= $invalid('division') ?>" id="division" name="division" required>
                            <option value="">Choose…</option>
                            <?php foreach (DIVISIONS as $d): ?>
                                <option<?= selected(($_POST['division'] ?? '') === $d) ?>><?= e($d) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= $fieldError('division') ?>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="location">Area / thana <span class="req">*</span></label>
                        <input class="form-control<?= $invalid('location') ?>" id="location" name="location" required
                               placeholder="e.g. Mirpur 10, Dhaka" value="<?= old('location') ?>">
                        <?= $fieldError('location') ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="form-card">
                <h2 class="form-card-title"><i class="bi bi-2-circle"></i> About you</h2>
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" role="switch" id="is_anonymous" name="is_anonymous"
                           value="1"<?= checked(isset($_POST['is_anonymous'])) ?>>
                    <label class="form-check-label" for="is_anonymous">Report anonymously</label>
                    <div class="form-text">Officers will not be able to contact you. Keep your reference code safe.</div>
                </div>

                <div id="reporterFields">
                    <div class="mb-3">
                        <label class="form-label" for="reporter_name">Full name <span class="req">*</span></label>
                        <input class="form-control<?= $invalid('reporter_name') ?>" id="reporter_name" name="reporter_name" autocomplete="name" value="<?= old('reporter_name') ?>">
                        <?= $fieldError('reporter_name') ?>
                    </div>
                    <div class="mb-3">
                        <span class="form-label d-block">Gender <span class="req">*</span></span>
                        <?php foreach (GENDERS as $k => $label): ?>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="reporter_gender" id="g-<?= e($k) ?>" value="<?= e($k) ?>"<?= checked(($_POST['reporter_gender'] ?? '') === $k) ?>>
                                <label class="form-check-label" for="g-<?= e($k) ?>"><?= e($label) ?></label>
                            </div>
                        <?php endforeach; ?>
                        <?= $fieldError('reporter_gender') ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="reporter_phone">Mobile number <span class="req">*</span></label>
                        <input class="form-control<?= $invalid('reporter_phone') ?>" id="reporter_phone" name="reporter_phone" inputmode="tel" autocomplete="tel"
                               placeholder="01712345678" value="<?= old('reporter_phone') ?>">
                        <?= $fieldError('reporter_phone') ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="reporter_email">Email <span class="text-secondary small">(optional)</span></label>
                        <input type="email" class="form-control<?= $invalid('reporter_email') ?>" id="reporter_email" name="reporter_email" autocomplete="email" value="<?= old('reporter_email') ?>">
                        <?= $fieldError('reporter_email') ?>
                    </div>
                    <div class="mb-1">
                        <label class="form-label" for="reporter_nid">National ID <span class="text-secondary small">(optional)</span></label>
                        <input class="form-control<?= $invalid('reporter_nid') ?>" id="reporter_nid" name="reporter_nid" inputmode="numeric" value="<?= old('reporter_nid') ?>">
                        <?= $fieldError('reporter_nid') ?>
                    </div>
                </div>
            </div>

            <div class="d-grid mt-3">
                <button class="btn btn-accent btn-lg" type="submit"><i class="bi bi-send"></i> Submit report</button>
            </div>
            <p class="small text-secondary mt-2 mb-0">By submitting you confirm that the information is true to the best of your knowledge.</p>
        </div>
    </form>
<?php endif; ?>
</div>

<?php require APP_ROOT . '/includes/partials/footer.php'; ?>
