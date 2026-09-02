<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Controller;
use App\Database;
use App\Services\UploadService;

/**
 * Upload / manage student documents (attachments on a student profile).
 */
class StudentDocumentController extends Controller
{
    public function upload(array $params): void
    {
        $this->requireCsrf();
        $student = Database::fetch('SELECT * FROM students WHERE id = ? AND deleted_at IS NULL', [(int) $params['id']]);
        if (!$student) {
            abort(404, 'Student not found.');
        }
        $this->authorizeScope((int) $params['id']);

        $docName = trim((string) ($_POST['doc_name'] ?? ''));
        if ($docName === '') {
            flash('error', 'Please provide a document name.');
            back('students/' . (int) $params['id']);
        }

        try {
            $rel = UploadService::document('document', 'documents');
            if (!$rel) {
                flash('error', 'Please choose a file to upload.');
                back('students/' . (int) $params['id']);
            }
        } catch (\RuntimeException $e) {
            flash('error', $e->getMessage());
            back('students/' . (int) $params['id']);
        }

        Database::insert('student_documents', [
            'student_id'  => (int) $params['id'],
            'doc_name'    => $docName,
            'file_path'   => $rel,
            'doc_type'    => (string) ($_POST['doc_type'] ?? 'document') ?: 'document',
            'uploaded_by' => auth_id(),
        ]);

        // Notify the student
        $stuUserId = (int) ($student['user_id'] ?? 0);
        if ($stuUserId) {
            $this->notify($stuUserId, 'document', 'Document Uploaded', 'A document was uploaded to your record.', '/students/' . (int) $params['id']);
        }

        $this->audit('students.document_upload', 'Students', (int) $params['id'], 'Uploaded document "' . $docName . '"');
        flash('success', 'Document uploaded successfully.');
        back('students/' . (int) $params['id']);
    }

    public function destroy(array $params): void
    {
        $this->requireCsrf();
        $doc = Database::fetch('SELECT * FROM student_documents WHERE id = ?', [(int) $params['id']]);
        if (!$doc) {
            abort(404, 'Document not found.');
        }
        $this->authorizeScope((int) $doc['student_id']);

        UploadService::delete($doc['file_path']);
        Database::delete('student_documents', 'id = ?', [(int) $params['id']]);

        $this->audit('students.document_delete', 'Students', (int) $doc['student_id'], 'Deleted document "' . $doc['doc_name'] . '"');
        flash('success', 'Document deleted.');
        back('students/' . (int) $doc['student_id']);
    }

    private function authorizeScope(int $studentId): void
    {
        if (!is_admin() && !$this->studentInScope($studentId)) {
            abort(403, 'You can only manage documents for students assigned to you.');
        }
    }
}
