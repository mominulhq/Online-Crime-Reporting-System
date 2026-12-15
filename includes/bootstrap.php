<?php
/**
 * Loaded first by every page: configuration, session, security headers and helpers.
 */

declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));

$APP_CONFIG = require APP_ROOT . '/config/config.php';

date_default_timezone_set($APP_CONFIG['timezone']);
error_reporting(E_ALL);
ini_set('display_errors', $APP_CONFIG['debug'] ? '1' : '0');

require APP_ROOT . '/includes/constants.php';
require APP_ROOT . '/includes/helpers.php';
require APP_ROOT . '/includes/db.php';
require APP_ROOT . '/includes/csrf.php';
require APP_ROOT . '/includes/auth.php';
require APP_ROOT . '/includes/stats.php';

if (PHP_SAPI !== 'cli') {
    session_name('ocrs_session');
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();

    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
}
