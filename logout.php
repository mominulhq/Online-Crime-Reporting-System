<?php
require __DIR__ . '/includes/bootstrap.php';

// Sign-out is a POST with a CSRF token, so another site cannot log an officer out.
if (is_post()) {
    csrf_verify();
    logout();
    session_start();
    flash('success', 'You have been signed out.');
}
redirect('login.php');
