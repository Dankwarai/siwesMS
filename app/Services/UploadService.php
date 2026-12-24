<?php

declare(strict_types=1);

namespace App\Services;

/**
 * File upload helper with strict validation.
 */
class UploadService
{
    public const MAX_SIZE = 5 * 1024 * 1024; // 5MB

    private const IMAGE_MIME = ['image/png', 'image/jpeg', 'image/gif', 'image/webp', 'image/bmp'];

    /**
     * Validated profile/photo upload. Returns relative storage path or null.
     */
    public static function image(string $field, string $subdir = 'students'): ?string
    {
        $file = $_FILES[$field] ?? null;
        if (!$file) {
            return null;
        }
        return self::imageEntry($file, $subdir);
    }

    /**
     * Validated image upload from an already-extracted $_FILES entry.
     * Used where one <form> carries several file inputs (settings page).
     */
    public static function imageEntry(array $file, string $subdir = 'branding'): ?string
    {
        if (!isset($file['error']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Upload failed with error code ' . $file['error']);
        }
        if ($file['size'] > self::MAX_SIZE) {
            throw new \RuntimeException('File is too large. Maximum allowed is ' . self::maxSizeLabel() . '.');
        }

        // Use finfo for true MIME detection (not client header)
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        if (!in_array($mime, self::IMAGE_MIME, true)) {
            throw new \RuntimeException('Invalid file type. Only PNG, JPG, GIF, WebP and BMP images are allowed.');
        }

        // Verify it is a real image
        if (@getimagesize($file['tmp_name']) === false) {
            throw new \RuntimeException('The uploaded file is not a valid image.');
        }

        $ext = match ($mime) {
            'image/png'  => 'png',
            'image/gif'  => 'gif',
            'image/webp' => 'webp',
            'image/bmp'  => 'bmp',
            default      => 'jpg',
        };

        $dir = UPLOAD_PATH . '/' . $subdir;
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        if (!is_writable($dir)) {
            throw new \RuntimeException('Upload storage is not writable. Ask your host to give the web server write access to storage/uploads.');
        }

        $name = date('Ymd') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $dest = $dir . '/' . $name;

        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            throw new \RuntimeException('Unable to store the uploaded file.');
        }

        return 'uploads/' . $subdir . '/' . $name;
    }

    /**
     * Human-readable maximum upload size, e.g. "5MB".
     */
    public static function maxSizeLabel(): string
    {
        return (int) round(self::MAX_SIZE / 1024 / 1024) . 'MB';
    }

    /**
     * Generic document upload (assessment attachments, student documents).
     */
    public static function document(string $field, string $subdir = 'documents'): ?string
    {
        $file = $_FILES[$field] ?? null;
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Upload failed.');
        }
        if ($file['size'] > self::MAX_SIZE) {
            throw new \RuntimeException('File is too large. Maximum allowed is 5MB.');
        }

        $allowed = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'text/plain', 'text/csv'];
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        if (!in_array($mime, $allowed, true)) {
            throw new \RuntimeException('File type not allowed. Upload PDF, Word, Excel, CSV or text.');
        }

        $dir = UPLOAD_PATH . '/' . $subdir;
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $orig = pathinfo($file['name'], PATHINFO_EXTENSION);
        $ext = in_array(strtolower($orig), ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt'], true) ? strtolower($orig) : 'bin';
        $name = date('Ymd') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $dest = $dir . '/' . $name;

        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            throw new \RuntimeException('Unable to store the uploaded file.');
        }

        return 'uploads/' . $subdir . '/' . $name;
    }

    /**
     * Image or document, for chat attachments.
     */
    public static function file(string $field, string $subdir): ?string
    {
        $tmp = (string) ($_FILES[$field]['tmp_name'] ?? '');
        $mime = $tmp !== '' ? (string) (new \finfo(FILEINFO_MIME_TYPE))->file($tmp) : '';
        return in_array($mime, self::IMAGE_MIME, true) ? self::image($field, $subdir) : self::document($field, $subdir);
    }

    public static function delete(?string $relativePath): void
    {
        if (!$relativePath) return;
        $full = UPLOAD_PATH . '/' . str_replace('uploads/', '', $relativePath);
        if (is_file($full)) {
            @unlink($full);
        }
    }

    public static function url(?string $relativePath): ?string
    {
        if (!$relativePath) return null;
        return BASE_URL . '/' . ltrim($relativePath, '/');
    }
}