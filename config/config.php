<?php
/**
 * Application configuration.
 *
 * Every value can be overridden with an environment variable, so the same file
 * works on XAMPP (defaults below) and in Docker (values set in docker-compose.yml).
 * Never commit real production credentials to this file.
 */

$env = static function (string $key, $default) {
    $value = getenv($key);
    return ($value === false || $value === '') ? $default : $value;
};

return [
    'app_name' => $env('APP_NAME', 'Online Crime Reporting System'),
    'timezone' => $env('APP_TIMEZONE', 'Asia/Dhaka'),
    'debug'    => filter_var($env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN),

    'db' => [
        'host'     => $env('DB_HOST', '127.0.0.1'),
        'port'     => (int) $env('DB_PORT', 3306),
        'name'     => $env('DB_NAME', 'ocrs'),
        'user'     => $env('DB_USER', 'root'),
        'password' => $env('DB_PASSWORD', ''),
    ],

    // Failed logins allowed per session before a temporary lock.
    'login_max_attempts'   => 5,
    'login_lock_seconds'   => 300,
    'reports_per_page'     => 15,
];
