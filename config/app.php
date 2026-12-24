<?php
/**
 * S&I IT Partners - SIWES Training Management System
 * Application bootstrap configuration.
 */

declare(strict_types=1);

// ---- Base paths ---------------------------------------------------------
define('APP_ROOT', dirname(__DIR__));
define('APP_PATH', APP_ROOT . '/app');
define('CONFIG_PATH', APP_ROOT . '/config');
define('STORAGE_PATH', APP_ROOT . '/storage');
define('UPLOAD_PATH', STORAGE_PATH . '/uploads');
define('BACKUP_PATH', STORAGE_PATH . '/backups');
define('LOG_PATH', STORAGE_PATH . '/logs');
define('VIEW_PATH', APP_PATH . '/Views');
define('ROUTE_PATH', APP_ROOT . '/routes');
define('PUBLIC_PATH', APP_ROOT . '/public');
define('DB_PATH', APP_ROOT . '/database');

// ---- Environment (dev / prod) ------------------------------------------
define('APP_ENV', getenv('APP_ENV') ?: 'dev');
define('APP_DEBUG', getenv('APP_DEBUG') ?: (APP_ENV === 'dev'));

// ---- URL base (auto-detected; override if installed in a subfolder) ----
$scheme   = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host     = $_SERVER['HTTP_HOST'] ?? 'localhost';
$docRoot  = str_replace('\\', '/', rtrim($_SERVER['DOCUMENT_ROOT'] ?? '', '/'));
$selfDir  = str_replace('\\', '/', rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/'));
$basePath = $selfDir !== '' && $selfDir !== '/' ? $selfDir : '';
// Set APP_URL in production. Otherwise links in emails follow the Host header, which a visitor can forge.
define('BASE_URL', rtrim((string) getenv('APP_URL'), '/') ?: $scheme . '://' . $host . $basePath);

// ---- Timezone / locale --------------------------------------------------
date_default_timezone_set('Africa/Lagos');

// ---- Composer autoload ---------------------------------------------------
$autoload = APP_ROOT . '/vendor/autoload.php';
if (file_exists($autoload)) {
    require_once $autoload;
}

$dir = APP_PATH . '/Helpers';
foreach (glob($dir . '/*.php') ?: [] as $file) {
    require_once $file;
}

// ---- Error reporting ------------------------------------------------------
if (APP_DEBUG) {
    // Displayed library deprecations would corrupt PDF and image downloads.
    error_reporting(E_ALL & ~E_DEPRECATED);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', LOG_PATH . '/php-error.log');
}

// ---- Sessions -------------------------------------------------------------
$secureCookie = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'secure'   => $secureCookie,
        'samesite' => 'Lax',
    ]);
    session_name('SIWESMS_SESSID');
    session_start();
}