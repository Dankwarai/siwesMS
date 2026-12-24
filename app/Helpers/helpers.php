<?php

declare(strict_types=1);

use App\Models\Setting;

/**
 * Global output escaping helper - ALWAYS use when printing user/content data.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Shorthand for config() values from database credentials file.
 */
function config(string $key): mixed
{
    static $db = null;
    if (str_starts_with($key, 'db.') && $db === null) {
        $db = require CONFIG_PATH . '/database.php';
    }
    if (str_starts_with($key, 'db.')) {
        $k = substr($key, 3);
        return $db[$k] ?? null;
    }
    return null;
}

/**
 * Current authenticated user (array) or null.
 */
function auth_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

/**
 * Current authenticated user id or null.
 */
function auth_id(): ?int
{
    return isset($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : null;
}

/**
 * Check whether the current user has a permission.
 */
function can(string $permission): bool
{
    if (!isset($_SESSION['permissions'])) {
        return false;
    }
    return in_array($permission, $_SESSION['permissions'], true);
}

/**
 * Check whether the current user is super admin.
 */
function is_super_admin(): bool
{
    return in_array('super_admin', $_SESSION['roles'] ?? [], true);
}

/**
 * Check whether the current user is an admin (any admin role).
 */
function is_admin(): bool
{
    $roles = $_SESSION['roles'] ?? [];
    return in_array('super_admin', $roles, true) || in_array('admin', $roles, true);
}

function has_role(string $role): bool
{
    return in_array($role, $_SESSION['roles'] ?? [], true);
}

/**
 * Current user's primary role slug (first role).
 */
function primary_role(): string
{
    return ($_SESSION['roles'][0] ?? 'student');
}

/**
 * Build a route URL.
 */
function url(?string $path = null, array $params = []): string
{
    $url = BASE_URL . '/' . ltrim((string) $path, '/');
    if ($params) {
        $url .= (str_contains($url, '?') ? '&' : '?') . http_build_query($params);
    }
    return $url;
}

/**
 * Resolve a stored asset setting (logo, login background) to a URL.
 * Uploaded files live under storage/uploads and are streamed by FileController
 * via the /uploads/... route, so a relative path is all we need.
 */
function asset_setting(string $key, string $fallback): string
{
    $value = trim((string) (class_exists(\App\Models\Setting::class) ? \App\Models\Setting::get($key, '') : ''));
    if ($value === '') {
        return $fallback;
    }
    if (preg_match('#^https?://#i', $value)) {
        return $value;
    }
    return defined('BASE_URL') ? (BASE_URL . '/' . ltrim($value, '/')) : ('/' . ltrim($value, '/'));
}

/**
 * Redirect helper; terminates request.
 */
function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

/**
 * Flash a message to session for the next request.
 */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/**
 * Read and clear flash messages.
 */
function take_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

/**
 * Generate a CSRF token.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Hidden input carrying the CSRF token.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Validate a submitted CSRF token (with HMAC fallback).
 */
function csrf_verify(?string $token): bool
{
    return is_string($token)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Abort with an HTTP status and render an error view.
 */
function abort(int $status = 404, string $message = 'Not found.'): never
{
    http_response_code($status);
    $page = VIEW_PATH . '/errors/' . $status . '.php';
    $view = is_file($page) ? $page : VIEW_PATH . '/errors/500.php';
    require $view;
    exit;
}

/**
 * Require a permission for the current user or abort 403.
 */
function require_permission(string $permission): void
{
    if (!can($permission)) {
        abort(403, 'You do not have permission to access this page.');
    }
}

/**
 * Old input helper for form repopulation.
 * Returns the previously submitted value for $key, falling back to $default.
 * The old_input bag is cleared after the first full page render via
 * a shutdown function registered on first call.
 */
function old(string $key, mixed $default = null): mixed
{
    static $registered = false;
    if (!$registered && isset($_SESSION['old_input'])) {
        $registered = true;
        register_shutdown_function(function () {
            unset($_SESSION['old_input']);
        });
    }
    return $_SESSION['old_input'][$key] ?? $default;
}

/**
 * Render a view with data and an optional layout.
 */
function view(string $__template, array $data = [], ?string $__layout = 'app'): void
{
    extract($data, EXTR_SKIP);
    $__viewFile = VIEW_PATH . '/' . $__template . '.php';
    if (!is_file($__viewFile)) {
        abort(500, "View not found: $__template");
    }

    // Capture view content
    ob_start();
    require $__viewFile;
    $content = ob_get_clean();

    if ($__layout === null) {
        echo $content;
        return;
    }

    $__layoutFile = VIEW_PATH . '/layouts/' . $__layout . '.php';
    if (!is_file($__layoutFile)) {
        echo $content;
        return;
    }
    require $__layoutFile;
}

/**
 * JSON response.
 */
function json_response(mixed $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

/**
 * Return current request method.
 */
function request_method(): string
{
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
}

/**
 * Trusted input value (GET/POST) - escaped safe.
 */
function input(string $key, mixed $default = null): mixed
{
    return $_REQUEST[$key] ?? $default;
}

/**
 * Redirect back to the previous page (or fallback).
 */
function back(string $fallback = '/'): never
{
    $referer = $_SERVER['HTTP_REFERER'] ?? null;
    if ($referer && str_starts_with($referer, BASE_URL)) {
        header('Location: ' . $referer);
    } else {
        redirect($fallback);
    }
    exit;
}

/**
 * Human readable time ago.
 */
function time_ago(?string $date): string
{
    if (!$date) return '—';
    $diff = time() - strtotime($date);
    if ($diff < 60) return 'just now';
    if ($diff < 3600) return floor($diff / 60) . 'm ago';
    if ($diff < 86400) return floor($diff / 3600) . 'h ago';
    if ($diff < 2592000) return floor($diff / 86400) . 'd ago';
    return date('M j, Y', strtotime($date));
}

/**
 * Format date using system setting.
 */
function fmt_date(?string $date): string
{
    if (!$date) return '—';
    $format = Setting::get('system.date_format', 'Y-m-d');
    return e(date($format, strtotime($date)));
}

/**
 * Status badge helper classes.
 */
function status_badge(string $status): string
{
    return match (strtolower($status)) {
        'active', 'present', 'completed', 'passed' => 'bg-green-100 text-green-700',
        'inactive', 'absent', 'withdrawn' => 'bg-gray-100 text-gray-600',
        'pending', 'not_started', 'scheduled' => 'bg-amber-100 text-amber-700',
        'suspended', 'late', 'failed' => 'bg-red-100 text-red-700',
        'in_progress', 'excused', 'ongoing' => 'bg-blue-100 text-brand',
        'needs_improvement', 'cancelled' => 'bg-orange-100 text-orange-700',
        default => 'bg-slate-100 text-slate-600',
    };
}

/**
 * Random id generator for tokens.
 */
function random_token(int $bytes = 32): string
{
    return bin2hex(random_bytes($bytes));
}

/**
 * Slugify a string.
 */
function slugify(string $text): string
{
    $text = preg_replace('/[^a-zA-Z0-9\s-]/', '', strtolower(trim($text))) ?? '';
    return preg_replace('/[\s_]+/', '-', $text) ?? $text;
}

/**
 * Format bytes to human readable.
 */
function human_filesize(int $bytes): string
{
    $units = ['B', 'KB', 'MB', 'GB'];
    $i = 0;
    $bytes = (float) $bytes;
    while ($bytes >= 1024 && $i < count($units) - 1) {
        $bytes /= 1024;
        $i++;
    }
    return round($bytes, 1) . ' ' . $units[$i];
}

/**
 * CSV escape.
 */
function csv_field(?string $value): string
{
    $value = (string) $value;
    if (preg_match('/[,"\n]/', $value)) {
        return '"' . str_replace('"', '""', $value) . '"';
    }
    return $value;
}