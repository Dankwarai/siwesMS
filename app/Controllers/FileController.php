<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Controller;

/**
 * Serves stored uploads from outside the web root (storage/uploads).
 */
class FileController extends Controller
{
    public function serve(array $params): never
    {
        $path = (string) ($params['splat'] ?? '');
        if ($path === '' || str_contains($path, '..') || str_starts_with($path, '/')) {
            abort(404, 'File not found.');
        }

        $full = UPLOAD_PATH . '/' . ltrim($path, '/');
        if (!is_file($full) || !is_readable($full)) {
            abort(404, 'File not found.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($full) ?: 'application/octet-stream';

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . (string) filesize($full));
        header('Cache-Control: public, max-age=86400');
        header('X-Content-Type-Options: nosniff');

        readfile($full);
        exit;
    }
}
