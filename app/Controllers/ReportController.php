<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Controller;
use App\Database;
use App\Models\Assessment;
use App\Models\Attendance;
use App\Models\Batch;
use App\Models\Curriculum;
use App\Models\Student;

class ReportController extends Controller
{
    public function index(): void
    {
        $this->view('reports/index', ['pageTitle' => 'Reports']);
    }

    /* =====================================================================
     * DATA COLLECTION (shared by export + view rendering)
     * ===================================================================== */

    private function studentsData(array $filters = []): array
    {
        $where = ['st.deleted_at IS NULL', Student::scopeSql()];
        $params = [];
        if (!empty($filters['status'])) {
            $where[] = 'st.training_status = :status';
            $params['status'] = $filters['status'];
        }
        if (!empty($filters['batch_id'])) {
            $where[] = 'st.batch_id = :batch';
            $params['batch'] = (int) $filters['batch_id'];
        }
        return Database::fetchAll(
            'SELECT st.*, b.name batch_name, m.full_name manager_name,
                    (SELECT COUNT(*) FROM attendance a WHERE a.student_id = st.id AND a.status IN ("present","late")) attendance_present,
                    (SELECT COUNT(*) FROM attendance a WHERE a.student_id = st.id) attendance_total,
                    (SELECT COUNT(*) FROM progress p WHERE p.student_id = st.id AND p.progress_status = "completed") topics_done,
                    (SELECT ROUND(AVG(ar.percentage)) FROM assessment_results ar WHERE ar.student_id = st.id) avg_score
             FROM students st
             LEFT JOIN batches b ON b.id = st.batch_id
             LEFT JOIN managers m ON m.id = st.primary_manager_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY st.id DESC LIMIT 1000',
            $params
        );
    }

    private function attendanceData(array $filters = []): array
    {
        $where = [Student::scopeSql()];
        $params = [];
        if (!empty($filters['batch_id'])) {
            $where[] = 'a.batch_id = :batch';
            $params['batch'] = (int) $filters['batch_id'];
        }
        if (!empty($filters['date_from'])) {
            $where[] = 'a.attendance_date >= :df';
            $params['df'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = 'a.attendance_date <= :dt';
            $params['dt'] = $filters['date_to'];
        }
        return Database::fetchAll(
            'SELECT a.*, st.student_id, st.first_name, st.last_name, b.name batch_name FROM attendance a
             JOIN students st ON st.id = a.student_id
             LEFT JOIN batches b ON b.id = a.batch_id
             WHERE ' . implode(' AND ', $where) . ' ORDER BY a.attendance_date DESC, a.id DESC LIMIT 1000',
            $params
        );
    }

    private function progressData(): array
    {
        return Database::fetchAll(
            'SELECT st.student_id, st.first_name, st.last_name, s.name subject_name, m.name module_name, t.name topic_name,
                    p.progress_status, p.score, p.progress_date
             FROM progress p
             JOIN students st ON st.id = p.student_id
             JOIN subjects s ON s.id = p.subject_id
             LEFT JOIN modules m ON m.id = p.module_id
             LEFT JOIN topics t ON t.id = p.topic_id
             WHERE ' . Student::scopeSql() . ' ORDER BY st.id, p.progress_date DESC LIMIT 1500'
        );
    }

    private function assessmentData(array $filters = []): array
    {
        $where = ['a.deleted_at IS NULL'];
        $params = [];
        if (!empty($filters['subject_id'])) {
            $where[] = 'a.subject_id = :subject';
            $params['subject'] = (int) $filters['subject_id'];
        }
        return Database::fetchAll(
            'SELECT a.id, a.title, a.assessment_type, a.max_score, a.pass_score, a.assessment_date, s.name subject_name,
                    COUNT(ar.id) result_count, ROUND(AVG(ar.percentage)) avg_pct,
                    SUM(ar.percentage >= a.pass_score) pass_count
             FROM assessments a
             JOIN subjects s ON s.id = a.subject_id
             LEFT JOIN assessment_results ar ON ar.assessment_id = a.id
                  AND ar.student_id IN (SELECT st.id FROM students st WHERE ' . Student::scopeSql() . ')
             WHERE ' . implode(' AND ', $where) . '
             GROUP BY a.id ORDER BY a.id DESC LIMIT 500',
            $params
        );
    }

    private function batchesData(): array
    {
        return Database::fetchAll(
            'SELECT b.*, COUNT(st.id) student_count,
                    (SELECT COUNT(*) FROM attendance a WHERE a.batch_id = b.id) attendance_count
             FROM batches b LEFT JOIN students st ON st.batch_id = b.id AND st.deleted_at IS NULL
             WHERE b.deleted_at IS NULL GROUP BY b.id ORDER BY b.id DESC'
        );
    }

    private function completionData(): array
    {
        return Database::fetchAll(
            'SELECT st.student_id, st.first_name, st.last_name, st.institution, st.course,
                    COUNT(p.id) progress_entries,
                    SUM(p.progress_status = "completed") topics_done,
                    ROUND(AVG(CASE WHEN p.score IS NOT NULL THEN p.score END)) avg_progress_score,
                    (SELECT ROUND(AVG(ar.percentage)) FROM assessment_results ar WHERE ar.student_id = st.id) avg_assessment,
                    st.training_status
             FROM students st
             LEFT JOIN progress p ON p.student_id = st.id
             WHERE st.deleted_at IS NULL AND ' . Student::scopeSql() . '
             GROUP BY st.id ORDER BY topics_done DESC LIMIT 500'
        );
    }

    /* =====================================================================
     * REPORT PAGES
     * ===================================================================== */

    public function students(): void
    {
        $filters = ['status' => $_GET['status'] ?? '', 'batch_id' => $_GET['batch_id'] ?? ''];
        $this->view('reports/students', [
            'pageTitle' => 'Student Report',
            'rows'      => $this->studentsData($filters),
            'filters'   => $filters,
            'batches'   => Batch::activeOptions(),
            'statuses'  => Student::STATUSES,
        ]);
    }

    public function attendance(): void
    {
        $filters = ['batch_id' => $_GET['batch_id'] ?? '', 'date_from' => $_GET['date_from'] ?? '', 'date_to' => $_GET['date_to'] ?? ''];
        $this->view('reports/attendance', [
            'pageTitle' => 'Attendance Report',
            'rows'      => $this->attendanceData($filters),
            'filters'   => $filters,
            'batches'   => Batch::activeOptions(),
        ]);
    }

    public function progress(): void
    {
        $rows = $this->progressData();
        $summary = ['not_started' => 0, 'in_progress' => 0, 'completed' => 0, 'needs_improvement' => 0];
        foreach ($rows as $r) {
            $summary[$r['progress_status']] = ($summary[$r['progress_status']] ?? 0) + 1;
        }
        $this->view('reports/progress', [
            'pageTitle' => 'Progress Report',
            'rows'      => $rows,
            'summary'   => $summary,
        ]);
    }

    public function assessments(): void
    {
        $filters = ['subject_id' => $_GET['subject_id'] ?? ''];
        $this->view('reports/assessments', [
            'pageTitle' => 'Assessment Report',
            'rows'      => $this->assessmentData($filters),
            'filters'   => $filters,
            'subjects'  => Curriculum::subjectOptions(),
        ]);
    }

    public function curriculum(): void
    {
        $this->view('reports/curriculum', [
            'pageTitle' => 'Curriculum Report',
            'subjects'  => Curriculum::subjects(true),
        ]);
    }

    public function batches(): void
    {
        $this->view('reports/batches', [
            'pageTitle' => 'Batch Report',
            'rows'      => $this->batchesData(),
        ]);
    }

    public function completion(): void
    {
        $rows = $this->completionData();
        $this->view('reports/completion', [
            'pageTitle' => 'Completion Report',
            'rows'      => $rows,
        ]);
    }

    /* =====================================================================
     * STUDENT PRINT (individual report, browser printable)
     * ===================================================================== */

    public function studentPrint(array $params): void
    {
        $student = Student::detail((int) $params['id']);
        if (!$student) {
            abort(404, 'Student not found.');
        }
        $sid = (int) $params['id'];
        if (!$this->studentInScope($sid)) {
            abort(403, 'You can only print reports for students assigned to you.');
        }
        $this->view('reports/student_print', [
            'student'         => $student,
            'metrics'         => Student::durationMetrics($student),
            'attendance'      => Student::attendanceSummary($sid),
            'progressSummary' => Student::progressSummary($sid),
            'assessmentSummary'=> Student::assessmentSummary($sid),
            'comments'        => Database::fetchAll('SELECT c.*, m.full_name manager_name FROM comments c LEFT JOIN managers m ON m.id = c.manager_id WHERE c.student_id = ? ORDER BY c.id DESC', [$sid]),
        ], null);
    }

    /* =====================================================================
     * EXPORT (CSV / PDF / XLSX)
     * ===================================================================== */

    public function export(array $params): never
    {
        $type = (string) ($params['type'] ?? 'students');
        $format = strtolower($_GET['format'] ?? 'csv');
        if (!in_array($format, ['csv', 'pdf', 'xlsx'], true)) {
            $format = 'csv';
        }

        switch ($type) {
            case 'students':
                $headers = ['Student ID', 'Name', 'Gender', 'Institution', 'Course', 'Department', 'Batch', 'Manager', 'Training Status', 'Attendance', 'Avg Score', 'Phone', 'Email'];
                $rows = array_map(fn($r) => [
                    $r['student_id'], trim($r['first_name'] . ' ' . $r['last_name']), $r['gender'],
                    $r['institution'], $r['course'], $r['department'], $r['batch_name'] ?? '', $r['manager_name'] ?? '',
                    $r['training_status'], ($r['attendance_total'] ? round((int) $r['attendance_present'] / (int) $r['attendance_total'] * 100) . '%' : '—'),
                    $r['avg_score'] !== null ? $r['avg_score'] . '%' : '—', $r['phone'], $r['email'],
                ], $this->studentsData($_GET));
                $this->pivot($format, 'students', $headers, $rows);
            case 'attendance':
                $headers = ['Date', 'Student', 'ID', 'Batch', 'Status', 'Time In', 'Time Out', 'Hours'];
                $rows = array_map(fn($r) => [
                    $r['attendance_date'], trim($r['first_name'] . ' ' . $r['last_name']), $r['student_id'],
                    $r['batch_name'] ?? '', $r['status'], substr((string) $r['time_in'], 0, 5), substr((string) $r['time_out'], 0, 5), $r['total_hours'],
                ], $this->attendanceData($_GET));
                $this->pivot($format, 'attendance', $headers, $rows);
            case 'progress':
                $headers = ['Student', 'ID', 'Subject', 'Module', 'Topic', 'Status', 'Score', 'Date'];
                $rows = array_map(fn($r) => [
                    trim($r['first_name'] . ' ' . $r['last_name']), $r['student_id'], $r['subject_name'],
                    $r['module_name'] ?? '', $r['topic_name'] ?? '', $r['progress_status'],
                    $r['score'] !== null ? $r['score'] . '%' : '—', $r['progress_date'],
                ], $this->progressData());
                $this->pivot($format, 'progress', $headers, $rows);
            case 'assessments':
                $headers = ['Title', 'Type', 'Subject', 'Max', 'Pass', 'Date', 'Results', 'Avg %', 'Passed'];
                $rows = array_map(fn($r) => [
                    $r['title'], $r['assessment_type'], $r['subject_name'], $r['max_score'], $r['pass_score'],
                    $r['assessment_date'], $r['result_count'], $r['avg_pct'] !== null ? $r['avg_pct'] . '%' : '—', $r['pass_count'] ?? 0,
                ], $this->assessmentData($_GET));
                $this->pivot($format, 'assessments', $headers, $rows);
            case 'batches':
                $headers = ['Batch', 'Status', 'Start', 'End', 'Weeks', 'Students'];
                $rows = array_map(fn($r) => [
                    $r['name'], $r['status'], $r['start_date'], $r['end_date'], $r['weeks_count'], $r['student_count'],
                ], $this->batchesData());
                $this->pivot($format, 'batches', $headers, $rows);
            case 'completion':
                $headers = ['Student', 'ID', 'Institution', 'Course', 'Topics Done', 'Avg Progress', 'Avg Assessment', 'Status'];
                $rows = array_map(fn($r) => [
                    trim($r['first_name'] . ' ' . $r['last_name']), $r['student_id'], $r['institution'], $r['course'],
                    $r['topics_done'] ?? 0, $r['avg_progress_score'] !== null ? $r['avg_progress_score'] . '%' : '—',
                    $r['avg_assessment'] !== null ? $r['avg_assessment'] . '%' : '—', $r['training_status'],
                ], $this->completionData());
                $this->pivot($format, 'completion', $headers, $rows);
            case 'curriculum':
                $headers = ['Subject', 'Code', 'Modules', 'Topics', 'Active'];
                $rows = array_map(fn($r) => [
                    $r['name'], $r['code'], $r['module_count'], $r['topic_count'], $r['is_active'] ? 'Yes' : 'No',
                ], Curriculum::subjects(true));
                $this->pivot($format, 'curriculum', $headers, $rows);
            default:
                abort(404, 'Unknown report.');
        }
    }

    private function pivot(string $format, string $type, array $headers, array $rows): never
    {
        // Spreadsheets run text such as "=SUM(" as a formula, and names come from the public.
        // Phone numbers and negative numbers are left alone.
        if ($format !== 'pdf') {
            $rows = array_map(fn($row) => array_map(
                fn($v) => is_string($v) && preg_match('/^(?:[=@\t\r]|[+\-](?![\d\s().\-]+$))/', $v) ? "'" . $v : $v,
                $row
            ), $rows);
        }
        $filename = 'siwesms_' . $type . '_' . date('Y-m-d');
        if ($format === 'csv') {
            $this->csv($filename, $headers, $rows);
        }
        if ($format === 'pdf') {
            $this->pdfDocument($filename, $type, $headers, $rows);
        }
        $this->xlsx($filename, $headers, $rows);
    }

    private function csv(string $filename, array $headers, array $rows): never
    {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
        $handle = fopen('php://output', 'w');
        fputcsv($handle, $headers);
        foreach ($rows as $row) {
            fputcsv($handle, array_map(fn($v) => (string) $v, $row));
        }
        fclose($handle);
        exit;
    }

    /**
     * xlsx export using PhpSpreadsheet.
     */
    private function xlsx(string $filename, array $headers, array $rows): never
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray($headers, null, 'A1');
        $sheet->getStyle('A1:' . $sheet->getHighestDataColumn() . '1')->getFont()->setBold(true);
        foreach (range('A', $sheet->getHighestDataColumn()) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        $sheet->fromArray($rows, null, 'A2');
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '.xlsx"');
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save('php://output');
        exit;
    }

    private function pdfDocument(string $filename, string $type, array $headers, array $rows): never
    {
        $html = $this->pdfTableHtml($type, $headers, $rows);
        $dompdf = new \Dompdf\Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '.pdf"');
        echo $dompdf->output();
        exit;
    }

    private function pdfTableHtml(string $type, array $headers, array $rows): string
    {
        $company = (string) ($this->setting('app.name', 'S&I IT Partners') ?: 'S&I IT Partners');
        $cols = count($headers);
        $body = '';
        foreach ($rows as $row) {
            $body .= '<tr>' . implode('', array_map(fn($v) => '<td>' . htmlspecialchars((string) $v, ENT_QUOTES) . '</td>', $row)) . '</tr>';
        }
        $head = implode('', array_map(fn($h) => '<th>' . htmlspecialchars($h, ENT_QUOTES) . '</th>', $headers));
        return '<html><head><meta charset="utf-8"><style>
            body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #0B1F33; }
            h1 { font-size: 16px; color: #027DC3; margin: 0 0 2px 0; }
            .sub { font-size: 10px; color: #64748B; margin-bottom: 14px; }
            table { width: 100%; border-collapse: collapse; }
            th { background: #027DC3; color: #fff; padding: 6px; text-align: left; }
            td { padding: 5px 6px; border-bottom: 1px solid #E2E8F0; }
            tr:nth-child(even) td { background: #F8FAFC; }
        </style></head><body>
        <h1>' . htmlspecialchars($company, ENT_QUOTES) . '</h1>
        <div class="sub">' . htmlspecialchars(ucwords($type), ENT_QUOTES) . ' Report — ' . htmlspecialchars(date('Y-m-d H:i'), ENT_QUOTES) . '</div>
        <table><thead><tr>' . $head . '</tr></thead><tbody>' . ($body ?: '<tr><td colspan="' . $cols . '">No records</td></tr>') . '</tbody></table>
        </body></html>';
    }
}