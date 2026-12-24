<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Controller;
use App\Database;
use App\Models\Certificate;

class CertificateController extends Controller
{
    public function index(): void
    {
        $rows = Database::fetchAll(
            'SELECT c.*, st.student_id, st.first_name, st.last_name, st.course, st.institution, st.siwes_start_date, st.siwes_end_date
             FROM certificates c
             JOIN students st ON st.id = c.student_id
             WHERE st.deleted_at IS NULL ORDER BY c.id DESC'
        );
        $this->view('certificates/index', [
            'pageTitle'     => 'Certificates',
            'certificates'  => $rows,
        ]);
    }

    public function issueForm(): void
    {
        $students = Database::fetchAll(
            'SELECT s.* FROM students s LEFT JOIN certificates c ON s.id=c.student_id
             WHERE s.deleted_at IS NULL AND c.id IS NULL ORDER BY s.first_name, s.last_name'
        );
        foreach ($students as &$row) {
            $row['blocked'] = Certificate::eligibilityError($row, date('Y-m-d'));
        }
        unset($row);
        $this->view('certificates/issue', ['pageTitle' => 'Issue Certificate', 'students' => $students]);
    }

    public function issue(): void
    {
        $this->requireCsrf();
        try {
            $id = Certificate::issue((int)($_POST['student_id'] ?? 0), $_POST['issue_date'] ?? '', auth_id());
        } catch (\DomainException $error) {
            flash('error', $error->getMessage());
            redirect('certificates/issue');
        } catch (\Throwable $error) {
            error_log('[Certificate issue] ' . $error->getMessage());
            flash('error', 'Certificate could not be saved. Check the template and storage permissions.');
            redirect('certificates/issue');
        }
        $this->audit('certificates.issue', 'Certificates', $id, 'Issued certificate');
        flash('success', 'Certificate issued. The PDF and PNG are ready.');
        redirect('certificates');
    }

    public function pdf(array $params): never
    {
        $this->download((int)$params['id']);
    }

    public function personal(array $params): never
    {
        $this->download((int)$params['id'], auth_id());
    }

    private function download(int $id, ?int $owner = null): never
    {
        $record = Certificate::issued($id, $owner);
        if (!$record) {
            abort(404, 'Certificate not found.');
        }
        $format = ($_GET['format'] ?? '') === 'png' ? 'png' : 'pdf';
        $data = Certificate::contents($record, $format);
        $number = preg_replace('/[^A-Za-z0-9_-]/', '-', $record['certificate_number']);
        header('Cache-Control: private, no-store');
        header('Content-Type: ' . ($format === 'pdf' ? 'application/pdf' : 'image/png'));
        header('Content-Disposition: attachment; filename="' . $number . '.' . $format . '"');
        echo $data;
        exit;
    }
}
