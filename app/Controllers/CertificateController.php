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
             ORDER BY c.id DESC LIMIT 200'
        );
        $this->view('certificates/index', [
            'pageTitle'     => 'Certificates',
            'certificates'  => $rows,
        ]);
    }

    public function issueForm(): void
    {
        $students = Database::fetchAll(
            'SELECT id, student_id, first_name, last_name, course, training_status FROM students WHERE deleted_at IS NULL ORDER BY first_name LIMIT 500'
        );
        $this->view('certificates/issue', [
            'pageTitle' => 'Issue Certificate',
            'students'  => $students,
        ]);
    }

    public function issue(): void
    {
        $this->requireCsrf();
        $studentId = (int) ($_POST['student_id'] ?? 0);
        $issueDate = $_POST['issue_date'] ?? date('Y-m-d');

        $student = Database::fetch('SELECT * FROM students WHERE id = ? AND deleted_at IS NULL', [$studentId]);
        if (!$student) {
            flash('error', 'Please select a valid student.');
            back('certificates/issue');
        }

        $existing = Database::fetch('SELECT id FROM certificates WHERE student_id = ?', [$studentId]);
        if ($existing) {
            flash('error', 'This student already has a certificate.');
            back('certificates/issue');
        }

        $certId = (int) Database::insert('certificates', [
            'student_id'        => $studentId,
            'certificate_number' => Certificate::nextNumber(),
            'issue_date'        => $issueDate,
            'issued_by'         => auth_id(),
        ]);
        $this->audit('certificates.issue', 'Certificates', $certId, 'Issued certificate for ' . $student['student_id']);
        flash('success', 'Certificate issued successfully.');
        redirect('certificates');
    }

    public function pdf(array $params): never
    {
        $cert = Database::fetch(
            'SELECT c.*, st.student_id, st.first_name, st.middle_name, st.last_name, st.course, st.institution,
                    st.siwes_start_date, st.siwes_end_date, st.duration_months
             FROM certificates c JOIN students st ON st.id = c.student_id
             WHERE c.id = ?',
            [(int) $params['id']]
        );
        if (!$cert) {
            abort(404, 'Certificate not found.');
        }

        $company = [
            'name'    => (string) ($this->setting('app.name', 'S&I IT Partners') ?: 'S&I IT Partners'),
            'address' => (string) ($this->setting('app.address', '') ?: ''),
            'phone'   => (string) ($this->setting('app.phone', '') ?: ''),
            'email'   => (string) ($this->setting('app.email', '') ?: ''),
        ];

        $html = $this->renderCertificate($cert, $company);

        $dompdf = new \Dompdf\Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . $cert['certificate_number'] . '.pdf"');
        echo $dompdf->output();
        exit;
    }

    private function renderCertificate(array $cert, array $company): string
    {
        $name = trim(($cert['first_name'] ?? '') . ' ' . ($cert['middle_name'] ?? '') . ' ' . ($cert['last_name'] ?? ''));
        $start = $cert['siwes_start_date'] ? date('jS F Y', strtotime($cert['siwes_start_date'])) : '—';
        $end = $cert['siwes_end_date'] ? date('jS F Y', strtotime($cert['siwes_end_date'])) : '—';

        $logo = PUBLIC_PATH . '/assets/images/logo.jpg';
        $logoData = is_file($logo) ? 'data:image/jpeg;base64,' . base64_encode((string) file_get_contents($logo)) : '';

        return '
<!DOCTYPE html><html><head><meta charset="utf-8">
<style>
@page { margin: 28px 34px; }
body { font-family: "DejaVu Sans", sans-serif; color: #0B1F33; }
.border { border: 3px double #027DC3; border-radius: 14px; padding: 36px 40px; }
.head { display: flex; align-items: center; justify-content: space-between; width: 100%; }
.logo { height: 64px; }
.center { text-align: center; }
.title { font-size: 30px; font-weight: bold; color: #027DC3; letter-spacing: 1px; }
.sub { font-size: 12px; color: #64748B; margin-top: 2px; }
.cert { font-size: 26px; font-weight: bold; margin-top: 28px; color: #0B1F33; font-style: italic; }
.preamble { font-size: 14px; color: #475569; line-height: 1.8; margin-top: 26px; }
.name { font-size: 38px; font-weight: bold; color: #027DC3; margin-top: 8px; border-bottom: 2px solid #76C5EE; display: inline-block; padding: 0 30px 8px 30px; }
.details { font-size: 14px; color: #475569; line-height: 2; margin-top: 26px; }
.foot { display: flex; justify-content: space-between; margin-top: 56px; font-size: 12px; color: #64748B; }
.stamp { text-align: center; }
.stamp .line { border-top: 1px solid #94A3B8; width: 220px; margin: 34px auto 0 auto; padding-top: 6px; }
.num { font-size: 12px; color: #027DC3; text-align: center; margin-top: 22px; }
</style></head><body>
<div class="border">
  <div class="head">
    <div>' . ($logoData ? '<img class="logo" src="' . $logoData . '">' : '<strong>' . e($company['name']) . '</strong>') . '</div>
    <div class="center"><div class="title">' . e($company['name']) . '</div><div class="sub">' . e($company['address']) . ($company['phone'] ? '<br>' . e($company['phone']) : '') . '</div></div>
    <div class="sub" style="text-align:right">SIWES Training<br>Program</div>
  </div>
  <div class="center"><div class="cert">Certificate of Completion</div></div>
  <p class="preamble center">This is to certify that</p>
  <div class="center name">' . e($name) . '</div>
  <p class="preamble center">successfully completed the Industrial Training (SIWES) program at<br>' . e($company['name']) . '</p>
  <div class="details center">
    Training Period: <strong>' . e($start) . ' — ' . e($end) . '</strong><br>
    Course / Department: <strong>' . e($cert['course'] ?? 'IT') . '</strong> &nbsp;•&nbsp; Institution: <strong>' . e($cert['institution'] ?? '—') . '</strong>
  </div>
  <div class="foot">
    <div class="stamp"><div class="line">Program Coordinator</div></div>
    <div class="stamp"><div class="line">Managing Director</div></div>
  </div>
  <div class="num">Certificate No: ' . e($cert['certificate_number']) . ' &nbsp;•&nbsp; Issued on ' . e(date('jS F Y', strtotime($cert['issue_date']))) . '</div>
</div>
</body></html>';
    }
}