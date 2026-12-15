<?php
require __DIR__ . '/includes/bootstrap.php';

if (current_officer()) {
    redirect('dashboard/index.php');
}

$errors = [];
$done = false;

if (is_post()) {
    csrf_verify();
    $d = [
        'first_name'  => input('first_name'),
        'last_name'   => input('last_name'),
        'email'       => mb_strtolower(input('email')),
        'phone'       => preg_replace('/[\s-]/', '', input('phone')),
        'badge_no'    => strtoupper(input('badge_no')),
        'station'     => input('station'),
        'division'    => input('division'),
        'gender'      => input('gender'),
        'blood_group' => input('blood_group'),
    ];
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['password_confirm'] ?? '');

    if (mb_strlen($d['first_name']) < 2) $errors['first_name'] = 'Enter your first name.';
    if (mb_strlen($d['last_name']) < 2)  $errors['last_name'] = 'Enter your last name.';
    if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Enter a valid email address.';
    elseif (db_value('SELECT 1 FROM officers WHERE email = ?', [$d['email']])) $errors['email'] = 'An account with this email already exists.';
    if (!valid_bd_phone($d['phone']))    $errors['phone'] = 'Enter a Bangladeshi mobile number.';
    if (!preg_match('/^[A-Z0-9-]{4,20}$/', $d['badge_no'])) $errors['badge_no'] = 'Enter your badge or BP number (4 to 20 letters and digits).';
    elseif (db_value('SELECT 1 FROM officers WHERE badge_no = ?', [$d['badge_no']])) $errors['badge_no'] = 'This badge number is already registered.';
    if (mb_strlen($d['station']) < 3)    $errors['station'] = 'Enter your police station or unit.';
    if (!in_array($d['division'], DIVISIONS, true)) $errors['division'] = 'Choose a division.';
    if (!isset(GENDERS[$d['gender']]))   $errors['gender'] = 'Choose a gender.';
    if ($d['blood_group'] !== '' && !in_array($d['blood_group'], BLOOD_GROUPS, true)) $errors['blood_group'] = 'Choose a blood group.';
    if (strlen($password) < 8 || !preg_match('/\d/', $password) || !preg_match('/[A-Za-z]/', $password)) {
        $errors['password'] = 'Use at least 8 characters with letters and numbers.';
    } elseif ($password !== $confirm) {
        $errors['password_confirm'] = 'The passwords do not match.';
    }

    if (!$errors) {
        db_query('INSERT INTO officers (first_name, last_name, email, phone, badge_no, station, division, gender, blood_group, password_hash, role, is_active)
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'officer\', 0)', [
            $d['first_name'], $d['last_name'], $d['email'], $d['phone'], $d['badge_no'], $d['station'], $d['division'],
            $d['gender'], $d['blood_group'] ?: null, password_hash($password, PASSWORD_DEFAULT),
        ]);
        $done = true;
    }
}

$pageTitle = 'Officer Registration';
require APP_ROOT . '/includes/partials/header.php';
$err = static fn(string $k): string => isset($errors[$k]) ? '<div class="invalid-feedback d-block">' . e($errors[$k]) . '</div>' : '';
$inv = static fn(string $k): string => isset($errors[$k]) ? ' is-invalid' : '';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="auth-card">
                <?php if ($done): ?>
                    <div class="text-center py-4">
                        <div class="success-icon"><i class="bi bi-person-check" aria-hidden="true"></i></div>
                        <h1 class="h3">Request received</h1>
                        <p class="text-secondary">An administrator will verify your details and activate your account. You can sign in once it is approved.</p>
                        <a class="btn btn-primary" href="<?= url('login.php') ?>">Go to login</a>
                    </div>
                <?php else: ?>
                    <h1 class="h3 mb-1">Request an officer account</h1>
                    <p class="text-secondary">Accounts are activated by an administrator after verification.</p>

                    <form method="post" action="<?= url('register.php') ?>" class="row g-3" novalidate>
                        <?= csrf_field() ?>
                        <div class="col-md-6">
                            <label class="form-label" for="first_name">First name</label>
                            <input class="form-control<?= $inv('first_name') ?>" id="first_name" name="first_name" autocomplete="given-name" value="<?= old('first_name') ?>" required>
                            <?= $err('first_name') ?>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="last_name">Last name</label>
                            <input class="form-control<?= $inv('last_name') ?>" id="last_name" name="last_name" autocomplete="family-name" value="<?= old('last_name') ?>" required>
                            <?= $err('last_name') ?>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="email">Official email</label>
                            <input type="email" class="form-control<?= $inv('email') ?>" id="email" name="email" autocomplete="email" value="<?= old('email') ?>" required>
                            <?= $err('email') ?>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="phone">Mobile number</label>
                            <input class="form-control<?= $inv('phone') ?>" id="phone" name="phone" inputmode="tel" autocomplete="tel" value="<?= old('phone') ?>" required>
                            <?= $err('phone') ?>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="badge_no">Badge / BP number</label>
                            <input class="form-control text-uppercase<?= $inv('badge_no') ?>" id="badge_no" name="badge_no" value="<?= old('badge_no') ?>" required>
                            <?= $err('badge_no') ?>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="station">Station / unit</label>
                            <input class="form-control<?= $inv('station') ?>" id="station" name="station" value="<?= old('station') ?>" required>
                            <?= $err('station') ?>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="division">Division</label>
                            <select class="form-select<?= $inv('division') ?>" id="division" name="division" required>
                                <option value="">Choose…</option>
                                <?php foreach (DIVISIONS as $dv): ?><option<?= selected(($_POST['division'] ?? '') === $dv) ?>><?= e($dv) ?></option><?php endforeach; ?>
                            </select>
                            <?= $err('division') ?>
                        </div>
                        <div class="col-md-6">
                            <span class="form-label d-block">Gender</span>
                            <?php foreach (GENDERS as $k => $label): ?>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="gender" id="rg-<?= e($k) ?>" value="<?= e($k) ?>"<?= checked(($_POST['gender'] ?? '') === $k) ?>>
                                    <label class="form-check-label" for="rg-<?= e($k) ?>"><?= e($label) ?></label>
                                </div>
                            <?php endforeach; ?>
                            <?= $err('gender') ?>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="blood_group">Blood group <span class="text-secondary small">(optional)</span></label>
                            <select class="form-select<?= $inv('blood_group') ?>" id="blood_group" name="blood_group">
                                <option value="">Choose…</option>
                                <?php foreach (BLOOD_GROUPS as $bg): ?><option<?= selected(($_POST['blood_group'] ?? '') === $bg) ?>><?= e($bg) ?></option><?php endforeach; ?>
                            </select>
                            <?= $err('blood_group') ?>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="password">Password</label>
                            <input type="password" class="form-control<?= $inv('password') ?>" id="password" name="password" autocomplete="new-password" required>
                            <div class="form-text">At least 8 characters with letters and numbers.</div>
                            <?= $err('password') ?>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="password_confirm">Confirm password</label>
                            <input type="password" class="form-control<?= $inv('password_confirm') ?>" id="password_confirm" name="password_confirm" autocomplete="new-password" required>
                            <?= $err('password_confirm') ?>
                        </div>
                        <div class="col-12 d-flex flex-wrap gap-2 align-items-center mt-4">
                            <button class="btn btn-primary" type="submit"><i class="bi bi-person-plus"></i> Submit request</button>
                            <span class="small ms-auto">Already approved? <a href="<?= url('login.php') ?>">Sign in</a></span>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require APP_ROOT . '/includes/partials/footer.php'; ?>
