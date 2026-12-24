<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Controller;
use App\Database;

/**
 * Serves stored uploads from outside the web root (storage/uploads).
 * Every file is matched to the record that uses it. Files no record uses are not served.
 */
class FileController extends Controller
{
    public function serve(array $params): never
    {
        $path = (string) ($params['splat'] ?? '');
        if ($path === '' || str_contains($path, '..') || str_starts_with($path, '/')) {
            abort(404, 'File not found.');
        }

        $full = UPLOAD_PATH . '/' . $path;
        if (!is_file($full) || !is_readable($full)) {
            abort(404, 'File not found.');
        }
        if (!$this->canOpen($path)) {
            abort(403, 'You do not have access to this file.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($full) ?: 'application/octet-stream';

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . (string) filesize($full));
        header('Cache-Control: private, no-store');
        header('X-Content-Type-Options: nosniff');

        readfile($full);
        exit;
    }

    /**
     * Student files: the student, their assigned staff and admins.
     * Applicant photos: staff who can view applications.
     * Chat files: people in that conversation.
     * Branding and staff photos: anyone signed in.
     */
    private function canOpen(string $path): bool
    {
        if (is_admin()) {
            return true;
        }
        $stored = 'uploads/' . $path;

        $students = Database::fetchAll(
            'SELECT id, user_id FROM students WHERE deleted_at IS NULL AND (photo = ?
                OR id IN (SELECT student_id FROM student_documents WHERE file_path = ?)
                OR user_id IN (SELECT id FROM users WHERE avatar = ?))',
            [$stored, $stored, $stored]
        );
        foreach ($students as $student) {
            if ((int) $student['user_id'] === auth_id() || $this->studentInScope((int) $student['id'])) {
                return true;
            }
        }

        if (can('students.applications.view')
            && Database::scalar('SELECT 1 FROM student_applications WHERE photo = ? LIMIT 1', [$stored])) {
            return true;
        }

        // Student avatars are also shown to the people they chat with.
        if (Database::scalar(
            'SELECT 1 FROM conversation_participants me
             WHERE me.user_id = ? AND (me.left_at IS NULL OR me.left_at > NOW())
               AND (me.conversation_id IN (SELECT conversation_id FROM messages WHERE file_path = ? AND deleted_at IS NULL)
                    OR me.conversation_id IN (SELECT cp.conversation_id FROM conversation_participants cp
                                              JOIN users u ON u.id = cp.user_id WHERE u.avatar = ?))
             LIMIT 1',
            [auth_id(), $stored, $stored]
        )) {
            return true;
        }

        return (bool) Database::scalar(
            'SELECT 1 FROM settings WHERE setting_value = ?
             UNION SELECT 1 FROM managers WHERE photo = ? AND deleted_at IS NULL
             UNION SELECT 1 FROM instructors WHERE photo = ? AND deleted_at IS NULL
             UNION SELECT 1 FROM users u WHERE u.avatar = ?
                   AND (u.id = ? OR NOT EXISTS (SELECT 1 FROM students s WHERE s.user_id = u.id))
             LIMIT 1',
            [$stored, $stored, $stored, $stored, auth_id()]
        );
    }
}
