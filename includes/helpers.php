<?php
/**
 * Small helpers used across pages: escaping, URLs, redirects, flash messages,
 * form state and display formatting.
 */

function config(?string $key = null)
{
    global $APP_CONFIG;
    return $key === null ? $APP_CONFIG : ($APP_CONFIG[$key] ?? null);
}

/** Escape a value for HTML output. */
function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Base path of the application, worked out from the running script, so the app
 * works both at the web root (Docker) and in a sub-folder (XAMPP htdocs/ocrs).
 */
function base_path(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $file   = str_replace('\\', '/', realpath($_SERVER['SCRIPT_FILENAME'] ?? '') ?: '');
    $root   = str_replace('\\', '/', APP_ROOT);
    $rel    = ($file !== '' && strpos($file, $root) === 0) ? substr($file, strlen($root)) : '/' . basename($script);
    $base   = rtrim(substr($script, 0, max(0, strlen($script) - strlen($rel))), '/');
    return $base;
}

function url(string $path = '', array $query = []): string
{
    $u = base_path() . '/' . ltrim($path, '/');
    $query = array_filter($query, static fn($v) => $v !== null && $v !== '');
    return $query ? $u . '?' . http_build_query($query) : $u;
}

function asset(string $path): string
{
    $file = APP_ROOT . '/assets/' . $path;
    $v = is_file($file) ? filemtime($file) : 1;
    return url('assets/' . $path) . '?v=' . $v;
}

function redirect(string $path, array $query = []): void
{
    header('Location: ' . url($path, $query));
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $f = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $f;
}

/** Trimmed string from POST, or '' when missing. */
function input(string $key): string
{
    $v = $_POST[$key] ?? '';
    return is_string($v) ? trim($v) : '';
}

/** Trimmed string from GET, or '' when missing. */
function query_param(string $key): string
{
    $v = $_GET[$key] ?? '';
    return is_string($v) ? trim($v) : '';
}

function old(string $key, string $default = ''): string
{
    return e($_POST[$key] ?? $default);
}

function selected(bool $condition): string
{
    return $condition ? ' selected' : '';
}

function checked(bool $condition): string
{
    return $condition ? ' checked' : '';
}

function category_label(string $key): string
{
    return CATEGORIES[$key]['label'] ?? ucfirst(str_replace('_', ' ', $key));
}

function status_badge(string $status): string
{
    $s = STATUSES[$status] ?? ['label' => $status, 'icon' => 'bi-circle', 'class' => ''];
    return sprintf('<span class="status-badge %s"><i class="bi %s" aria-hidden="true"></i> %s</span>',
        e($s['class']), e($s['icon']), e($s['label']));
}

function format_date(?string $value, string $format = 'd M Y'): string
{
    return $value ? date($format, strtotime($value)) : '—';
}

function format_datetime(?string $value): string
{
    return format_date($value, 'd M Y, h:i A');
}

/** Human-readable relative time, e.g. "3 days ago". */
function time_ago(string $value): string
{
    $diff = time() - strtotime($value);
    $units = [31536000 => 'year', 2592000 => 'month', 604800 => 'week', 86400 => 'day', 3600 => 'hour', 60 => 'minute'];
    foreach ($units as $secs => $name) {
        if ($diff >= $secs) {
            $n = (int) floor($diff / $secs);
            return $n . ' ' . $name . ($n > 1 ? 's' : '') . ' ago';
        }
    }
    return 'just now';
}

/** Unique, hard-to-guess reference code such as OCR-7K2M9QXA. */
function generate_reference_code(): string
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // no 0/O/1/I to avoid confusion
    do {
        $code = 'OCR-';
        for ($i = 0; $i < 8; $i++) {
            $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
    } while (db_value('SELECT 1 FROM reports WHERE reference_code = ?', [$code]));
    return $code;
}

function valid_bd_phone(string $phone): bool
{
    return (bool) preg_match('/^(\+?880|0)1[3-9]\d{8}$/', preg_replace('/[\s-]/', '', $phone));
}

function json_response($data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
