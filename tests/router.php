<?php
/**
 * Router for PHP's built-in server (development and CI only):
 *   php -S localhost:8080 tests/router.php
 * Mirrors the .htaccess rules: internal folders are not served.
 */
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if (preg_match('#^/(includes|config|database|docker|tests|docs)(/|$)#', $path)) {
    http_response_code(403);
    echo 'Forbidden';
    return true;
}

$file = dirname(__DIR__) . $path;
if ($path === '/' || $path === '') {
    $_SERVER['SCRIPT_NAME'] = '/index.php';
    $_SERVER['SCRIPT_FILENAME'] = dirname(__DIR__) . '/index.php';
    require dirname(__DIR__) . '/index.php';
    return true;
}
if (is_file($file) && substr($file, -4) === '.php') {
    $_SERVER['SCRIPT_NAME'] = $path;
    $_SERVER['SCRIPT_FILENAME'] = $file;
    chdir(dirname($file));
    require $file;
    return true;
}
return false; // static files are served by the built-in server
