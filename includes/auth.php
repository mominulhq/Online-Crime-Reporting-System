<?php
/**
 * Officer authentication: hashed passwords, session fixation protection,
 * a simple lock after repeated failures, and role checks.
 */

function current_officer(): ?array
{
    static $officer = false;
    if ($officer !== false) {
        return $officer;
    }
    $id = $_SESSION['officer_id'] ?? null;
    $officer = $id ? db_one('SELECT * FROM officers WHERE id = ? AND is_active = 1', [$id]) : null;
    if ($id && !$officer) {
        unset($_SESSION['officer_id']); // account removed or deactivated
    }
    return $officer;
}

function is_admin(): bool
{
    $o = current_officer();
    return $o !== null && $o['role'] === 'admin';
}

function require_login(): array
{
    $o = current_officer();
    if (!$o) {
        flash('warning', 'Please sign in to continue.');
        redirect('login.php', ['next' => $_SERVER['REQUEST_URI'] ?? '']);
    }
    return $o;
}

function require_admin(): array
{
    $o = require_login();
    if ($o['role'] !== 'admin') {
        http_response_code(403);
        exit('<h1>Forbidden</h1><p>This page is for administrators only.</p>');
    }
    return $o;
}

function login_locked_seconds(): int
{
    $until = $_SESSION['_login_lock_until'] ?? 0;
    return max(0, $until - time());
}

/**
 * Try to sign in. Returns null on success or an error message.
 */
function attempt_login(string $email, string $password): ?string
{
    if (($wait = login_locked_seconds()) > 0) {
        return 'Too many failed attempts. Try again in ' . ceil($wait / 60) . ' minute(s).';
    }

    $officer = db_one('SELECT * FROM officers WHERE email = ?', [mb_strtolower($email)]);

    if (!$officer || !password_verify($password, $officer['password_hash'])) {
        $_SESSION['_login_failures'] = ($_SESSION['_login_failures'] ?? 0) + 1;
        if ($_SESSION['_login_failures'] >= config('login_max_attempts')) {
            $_SESSION['_login_lock_until'] = time() + config('login_lock_seconds');
            $_SESSION['_login_failures'] = 0;
        }
        return 'The email or password is incorrect.';
    }

    if (!(int) $officer['is_active']) {
        return 'Your account is waiting for approval by an administrator.';
    }

    if (password_needs_rehash($officer['password_hash'], PASSWORD_DEFAULT)) {
        db_query('UPDATE officers SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $officer['id']]);
    }

    session_regenerate_id(true);
    $_SESSION['officer_id'] = (int) $officer['id'];
    unset($_SESSION['_login_failures'], $_SESSION['_login_lock_until']);
    db_query('UPDATE officers SET last_login_at = NOW() WHERE id = ?', [$officer['id']]);
    return null;
}

function logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
