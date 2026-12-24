<?php

/**
 * Router for PHP's built-in development server:
 *   php -S localhost:8000 -t public router.php
 * Without it the server answers 404 for uploaded files instead of asking the app.
 */

declare(strict_types=1);

$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
if (str_contains($path, '..')) {
    http_response_code(400);
    exit;
}
if (is_file(__DIR__ . '/public' . $path)) {
    return false;
}
require __DIR__ . '/public/index.php';
