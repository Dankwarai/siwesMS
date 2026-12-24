<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Controller;
use App\Database;
use App\Models\Batch;
use App\Models\Manager;
use App\Models\Instructor;
use App\Models\Setting;
use App\Models\StudentApplication;
use App\Services\UploadService;
use App\Services\Validator;

class StudentApplicationController extends Controller
{
    /* ==================== PUBLIC ROUTES ==================== */

    /**
     * Show public registration form.
     */
    public function showForm(): void
    {
        $batches = Batch::activeOptions();
        $this->view('students/application_form', [
            'pageTitle' => 'Register for SIWES',
            'batches'   => $batches,
        ], null); // null layout = public page
    }

    /**
     * Handle public registration submission.
     */
    public function submit(): void
    {
        $this->requireCsrf();

        // Simple rate limiting by IP (5 requests per minute)
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $recent = (int) Database::scalar(
            'SELECT COUNT(*) FROM student_applications WHERE created_at > DATE_SUB(NOW(), INTERVAL 1 MINUTE) AND ip_address = ?',
            [$ip]
        );
        if ($recent >= 5) {
            flash('error', 'Too many submissions. Please wait a moment and try again.');
            back('register');
        }

        $data = $this->validated();

        // Honeypot check
        if (!empty($_POST['website'])) {
            // Bot detected - silently succeed but don't save
            redirect('register/thanks');
        }

        try {
            $appId = StudentApplication::create($data);
            // Store IP for rate limiting
            Database::update('student_applications', ['ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'], 'id = ?', [$appId]);
        } catch (\PDOException $e) {
            flash('error', 'Unable to submit application. Please try again.');
            back('register');
        }

        $app = StudentApplication::find($appId);
        if ($app) {
            $this->notifyAdmins($app);
        }

        redirect('register/thanks');
    }

    /**
     * Show thank you page after submission.
     */
    public function thanks(): void
    {
        $this->view('students/application_thanks', [
            'pageTitle' => 'Application Submitted',
        ], null);
    }

    /* ==================== ADMIN ROUTES ==================== */

    /**
     * List applications for admin.
     */
    public function index(): void
    {
        $filters = [
            'search'     => trim((string) ($_GET['search'] ?? '')),
            'status'     => $_GET['status'] ?? '',
            'batch_id'   => $_GET['batch_id'] ?? '',
            'date_from'  => $_GET['date_from'] ?? '',
            'date_to'    => $_GET['date_to'] ?? '',
            'page'       => (int) ($_GET['page'] ?? 1),
        ];

        $pagination = StudentApplication::listForAdmin(15, $filters);

        $this->view('admin/applications/index', [
            'pageTitle'  => 'Student Applications',
            'pagination' => $pagination,
            'filters'    => $filters,
            'batches'    => Batch::activeOptions(),
            'statuses'   => StudentApplication::STATUSES,
        ]);
    }

    /**
     * Show application detail (admin).
     */
    public function show(array $params): void
    {
        $app = StudentApplication::find((int) $params['id']);
        if (!$app) {
            abort(404, 'Application not found.');
        }

        $this->view('admin/applications/show', [
            'pageTitle' => 'Application #' . $app['reference_code'],
            'app'       => $app,
        ]);
    }

    /**
     * Approve application (AJAX).
     */
    public function approve(array $params): void
    {
        $this->requireCsrf();

        $appId = (int) $params['id'];
        $batchId = ($_POST['batch_id'] ?? '') !== '' ? (int) $_POST['batch_id'] : null;
        $managerId = ($_POST['manager_id'] ?? '') !== '' ? (int) $_POST['manager_id'] : null;
        $instructorId = ($_POST['instructor_id'] ?? '') !== '' ? (int) $_POST['instructor_id'] : null;
        $adminNotes = trim((string) ($_POST['admin_notes'] ?? ''));

        if (!$batchId) {
            $this->json(['success' => false, 'error' => 'Please select a batch.']);
        }

        $result = StudentApplication::approve(
            $appId,
            auth_id(),
            $batchId,
            $managerId,
            $instructorId,
            $adminNotes
        );

        if ($result['success']) {
            // Shown once after the page reloads, so the login is never lost if the email fails
            flash('credentials', 'Student approved. Login credentials — username: ' . $result['username']
                . ' | password: ' . $result['password'] . ' (must be changed on first login). '
                . ($result['emailed'] ? 'They were also emailed to the student.' : 'The email could not be sent, so give these to the student.'));
        }
        unset($result['username'], $result['password'], $result['emailed']);

        $this->json($result);
    }

    /**
     * Reject application (AJAX).
     */
    public function reject(array $params): void
    {
        $this->requireCsrf();

        $appId = (int) $params['id'];
        $reason = trim((string) ($_POST['reason'] ?? ''));

        if ($reason === '') {
            $this->json(['success' => false, 'error' => 'Rejection reason is required.']);
        }

        $success = StudentApplication::reject($appId, auth_id(), $reason);

        $this->json(['success' => $success]);
    }

    /* ==================== HELPERS ==================== */

    /**
     * Validate registration form data.
     */
    private function validated(): array
    {
        $v = Validator::make($_POST)
            ->maxLength(60, 'first_name', 'middle_name', 'last_name', 'matric_no')
            ->maxLength(30, 'phone', 'level', 'emergency_phone')
            ->maxLength(120, 'email', 'department', 'emergency_contact')
            ->maxLength(150, 'institution', 'course')
            ->maxLength(255, 'address')
            ->required('first_name', 'last_name', 'email', 'phone', 'institution', 'course', 'matric_no', 'siwes_start_date', 'siwes_end_date')
            ->email('email')
            ->phone('phone')
            ->date('date_of_birth')
            ->date('siwes_start_date')
            ->date('siwes_end_date')
            ->numeric('duration_months', 1, 12)
            ->enum('gender', ['male', 'female', 'other']);

        if ($v->fails()) {
            $_SESSION['old_input'] = $_POST;
            flash('error', array_values($v->errors())[0]);
            back('register');
        }

        // Check duplicates
        $dup = StudentApplication::hasDuplicate(
            trim((string) $_POST['email']),
            trim((string) $_POST['matric_no'])
        );
        if ($dup) {
            $_SESSION['old_input'] = $_POST;
            flash('error', match ($dup) {
                'account' => 'An account with this email already exists. Sign in, or apply with a different email.',
                'email'   => 'An application with this email already exists.',
                default   => 'An application with this matriculation number already exists.',
            });
            back('register');
        }

        // End date after start date
        $start = trim((string) ($_POST['siwes_start_date'] ?? ''));
        $end   = trim((string) ($_POST['siwes_end_date'] ?? ''));
        if ($start !== '' && $end !== '' && $end <= $start) {
            $_SESSION['old_input'] = $_POST;
            flash('error', 'SIWES end date must be after the start date.');
            back('register');
        }

        $pick = fn(string $k) => ($_POST[$k] ?? '') !== '' ? (int) $_POST[$k] : null;

        $data = [
            'first_name'           => trim((string) $_POST['first_name']),
            'middle_name'          => trim((string) ($_POST['middle_name'] ?? '')),
            'last_name'            => trim((string) $_POST['last_name']),
            'gender'               => ($_POST['gender'] ?? '') ?: null,
            'date_of_birth'        => ($_POST['date_of_birth'] ?? '') ?: null,
            'phone'                => trim((string) $_POST['phone']),
            'email'                => trim((string) $_POST['email']),
            'address'              => trim((string) ($_POST['address'] ?? '')),
            'institution'          => trim((string) $_POST['institution']),
            'department'           => trim((string) ($_POST['department'] ?? '')),
            'course'               => trim((string) $_POST['course']),
            'level'                => trim((string) ($_POST['level'] ?? '')),
            'matric_no'            => trim((string) $_POST['matric_no']),
            'siwes_start_date'     => $_POST['siwes_start_date'] ?? null,
            'siwes_end_date'       => $_POST['siwes_end_date'] ?? null,
            'duration_months'      => (int) ($_POST['duration_months'] ?? 3),
            'preferred_batch_id'   => $pick('preferred_batch_id'),
            'emergency_contact'    => trim((string) ($_POST['emergency_contact'] ?? '')),
            'emergency_phone'      => trim((string) ($_POST['emergency_phone'] ?? '')),
            'notes'                => trim((string) ($_POST['notes'] ?? '')),
        ];

        // Handle photo upload
        try {
            $photo = UploadService::image('photo', 'applications');
            if ($photo) {
                $data['photo'] = $photo;
            }
        } catch (\RuntimeException $e) {
            flash('error', $e->getMessage());
            back('register');
        }

        return $data;
    }

    /**
     * Tell admins inside the system that an application is waiting. Applicants never wait for an email.
     */
    private function notifyAdmins(array $app): void
    {
        $admins = Database::fetchAll(
            'SELECT DISTINCT u.id FROM users u
             JOIN user_roles ur ON ur.user_id = u.id
             JOIN roles r ON r.id = ur.role_id
             WHERE r.slug IN ("super_admin","admin") AND u.status = "active" AND u.deleted_at IS NULL'
        );
        foreach ($admins as $admin) {
            $this->notify(
                (int) $admin['id'],
                'new_application',
                'New Application: ' . $app['reference_code'],
                $app['first_name'] . ' ' . $app['last_name'] . ' applied and is waiting for review.',
                BASE_URL . '/admin/applications/' . $app['id']
            );
        }
    }
}
