<?php
require __DIR__ . '/includes/bootstrap.php';

if (current_officer()) {
    redirect('dashboard/index.php');
}

$error = null;
$next = query_param('next');
// Only allow returning to a page of this application.
$safeNext = (strpos($next, base_path() . '/dashboard/') === 0) ? $next : null;

if (is_post()) {
    csrf_verify();
    $error = attempt_login(input('email'), (string) ($_POST['password'] ?? ''));
    if ($error === null) {
        if ($safeNext) {
            header('Location: ' . $safeNext);
            exit;
        }
        redirect('dashboard/index.php');
    }
}

$pageTitle = 'Officer Login';
require APP_ROOT . '/includes/partials/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5">
            <div class="auth-card">
                <div class="text-center mb-4">
                    <img src="<?= asset('img/logo.svg') ?>" alt="" width="56" height="56">
                    <h1 class="h3 mt-3 mb-1">Officer login</h1>
                    <p class="text-secondary mb-0">Sign in to review and manage reports.</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger py-2"><i class="bi bi-exclamation-circle"></i> <?= e($error) ?></div>
                <?php endif; ?>

                <form method="post" action="<?= url('login.php', ['next' => $safeNext]) ?>" novalidate>
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label" for="email">Email</label>
                        <input type="email" class="form-control" id="email" name="email" autocomplete="username" required autofocus value="<?= old('email') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Password</label>
                        <input type="password" class="form-control" id="password" name="password" autocomplete="current-password" required>
                    </div>
                    <div class="d-grid">
                        <button class="btn btn-primary btn-lg" type="submit"><i class="bi bi-box-arrow-in-right"></i> Sign in</button>
                    </div>
                </form>

                <p class="text-center small mt-4 mb-0">New officer? <a href="<?= url('register.php') ?>">Request an account</a></p>
            </div>
        </div>
    </div>
</div>

<?php require APP_ROOT . '/includes/partials/footer.php'; ?>
