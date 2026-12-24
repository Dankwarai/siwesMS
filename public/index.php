<?php
/**
 * S&I IT Partners - SIWES Training Management System
 * Front controller.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';

use App\Router;

// ---- Security headers ---------------------------------------------------
$secureRequest = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; img-src 'self' data: blob:; font-src 'self' data: https://fonts.gstatic.com https://cdnjs.cloudflare.com; connect-src 'self'");
if ($secureRequest) {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    // Prevent session cookie from leaking should one already have been set
}

// Maintenance mode check
// Signed-in staff keep working, and sign-in stays open so an admin can turn the mode off.
if ((string) \App\Models\Setting::get('system.maintenance_mode', '0') === '1'
    && !(is_admin() || has_role('manager') || has_role('instructor'))
    && !preg_match('#/(login|logout)/?$#', (string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH))) {
    http_response_code(503);
    require VIEW_PATH . '/errors/503.php';
    exit;
}

$router = require ROUTE_PATH . '/web.php';

try {
    $router->dispatch($_SERVER['REQUEST_URI'] ?? '/');
} catch (\Throwable $e) {
    if (APP_DEBUG) {
        $message = get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine();
        $trace = $e->getTraceAsString();
    } else {
        $message = 'An unexpected error occurred.';
        $trace = null;
        error_log('[SIWESMS] ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    }

    http_response_code(500);
    require VIEW_PATH . '/errors/500.php';
}