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
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Upload failed with error code ' . $file['error']);
        }
        if ($file['size'] > self::MAX_SIZE) {
            throw new \RuntimeException('File is too large. Maximum allowed is 5MB.');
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

        $name = date('Ymd') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $dest = $dir . '/' . $name;

        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            throw new \RuntimeException('Unable to store the uploaded file.');
        }

        return 'uploads/' . $subdir . '/' . $name;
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