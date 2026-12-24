<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Controller;
use App\Database;
use App\Models\Batch;
use App\Models\Instructor;
use App\Models\Manager;
use App\Models\Setting;
use App\Models\Student;
use App\Models\User;
use App\Services\UploadService;
use App\Services\Validator;
use App\Services\Mailer;

class StudentController extends Controller
{
    public function index(): void
    {
        $filters = [
            'search'     => trim((string) ($_GET['search'] ?? '')),
            'status'     => $_GET['status'] ?? '',
            'batch_id'   => $_GET['batch_id'] ?? '',
            'manager_id' => $_GET['manager_id'] ?? '',
            'page'       => (int) ($_GET['page'] ?? 1),
        ];

        $isManager    = has_role('manager') && !is_admin();
        $isInstructor = has_role('instructor') && !is_admin();

        $pagination = $isManager
            ? Student::listForManager($this->managerId(), 15, $filters)
            : ($isInstructor
                ? Student::listForInstructor($this->instructorId(), 15, $filters)
                : Student::listForAdmin(15, $filters));

        $this->view('students/index', [
            'pageTitle'  => 'Students',
            'pagination' => $pagination,
            'filters'    => $filters,
            'batches'    => Batch::activeOptions(),
            'managers'   => Manager::activeOptions(),
            'statuses'   => Student::STATUSES,
            'myOnly'     => $isManager || $isInstructor,
        ]);
    }

    private function managerId(): int
    {
        $m = Database::fetch('SELECT id FROM managers WHERE user_id = ?', [auth_id()]);
        return $m ? (int) $m['id'] : 0;
    }

    private function instructorId(): int
    {
        $i = Database::fetch('SELECT id FROM instructors WHERE user_id = ?', [auth_id()]);
        return $i ? (int) $i['id'] : 0;
    }

    public function create(): void
    {
        $this->view('students/form', [
            'pageTitle'   => 'Register Student',
            'student'     => null,
            'batches'     => Batch::activeOptions(),
            'managers'    => Manager::activeOptions(),
            'instructors' => Instructor::listForAdmin(500),
            'statuses'    => Student::STATUSES,
        ]);
    }

    public function store(): void
    {
        $this->requireCsrf();
        $data = $this->validated();

        $roleSlug = 'student'; // Students are always assigned the student role

        $maxId = (int) Database::scalar('SELECT COALESCE(MAX(id), 0) FROM students') + 1;
        $data['student_id'] = 'SIW-' . date('Y') . '-' . str_pad((string) $maxId, 4, '0', STR_PAD_LEFT);

        try {
            $id = Database::insert('students', $data);
        } catch (\PDOException $e) {
            flash('error', 'Unable to save student. Please check for duplicates and try again.');
            back('students/create');
        }

        if (!empty($data['batch_id'])) {
            Database::insert('batch_students', ['batch_id' => (int) $data['batch_id'], 'student_id' => $id]);
        }

        $this->createLinkedLogin($data, $data['student_id'], $id, $roleSlug);
        $this->audit('students.create', 'Students', $id, 'Registered student ' . $data['student_id'] . " as $roleSlug");
        flash('success', 'Student successfully registered.');
        redirect('students/' . $id);
    }

    public function edit(array $params): void
    {
        $student = Student::detail((int) $params['id']);
        if (!$student) {
            abort(404, 'Student not found.');
        }
        $this->denyUnassigned((int) $params['id']);
        $this->view('students/form', [
            'pageTitle'   => 'Edit Student',
            'student'     => $student,
            'batches'     => Batch::activeOptions(),
            'managers'    => Manager::activeOptions(),
            'instructors' => Instructor::listForAdmin(500),
            'statuses'    => Student::STATUSES,
        ]);
    }

    public function update(array $params): void
    {
        $this->requireCsrf();
        $student = Student::find((int) $params['id']);
        if (!$student) {
            abort(404, 'Student not found.');
        }

        $this->denyUnassigned((int) $params['id']);
        $data = $this->validated((int) $params['id']);

        try {
            Database::update('students', $data, 'id = ?', [(int) $params['id']]);
            if (!empty($data['batch_id'])) {
                $exists = Database::fetch('SELECT id FROM batch_students WHERE batch_id = ? AND student_id = ?', [$data['batch_id'], (int) $params['id']]);
                if (!$exists) {
                    Database::insert('batch_students', ['batch_id' => (int) $data['batch_id'], 'student_id' => (int) $params['id']]);
                }
            }
        } catch (\PDOException $e) {
            flash('error', 'Unable to update student. Check for duplicates.');
            back('students/' . $params['id'] . '/edit');
        }

        // Students saved without an email get their login once one is added
        if (empty($student['user_id'])) {
            $this->createLinkedLogin($data, $student['student_id'], (int) $params['id']);
        }

        $this->audit('students.update', 'Students', (int) $params['id'], 'Updated student ' . $student['student_id']);
        flash('success', 'Student profile updated successfully.');
        redirect('students/' . $params['id']);
    }

    public function destroy(array $params): void
    {
        $this->requireCsrf();
        $student = Student::find((int) $params['id']);
        if (!$student) {
            abort(404, 'Student not found.');
        }
        $this->denyUnassigned((int) $params['id']);
        Student::softDelete((int) $params['id']);
        if ($student['user_id']) {
            Database::update('users', ['status' => 'inactive'], 'id = ?', [(int) $student['user_id']]);
        }
        $this->audit('students.delete', 'Students', (int) $params['id'], 'Deleted student ' . $student['student_id']);
        flash('success', 'Student deleted successfully.');
        redirect('students');
    }

    public function show(array $params): void
    {
        $student = Student::detail((int) $params['id']);
        if (!$student) {
            abort(404, 'Student not found.');
        }

        if ((has_role('manager') || has_role('instructor')) && !is_admin()) {
            $mine = Database::fetch(
                'SELECT id FROM students WHERE id = ?
                 AND (primary_manager_id = (SELECT id FROM managers WHERE user_id = ?)
                      OR secondary_instructor_id IN (SELECT id FROM instructors WHERE user_id = ?))',
                [(int) $params['id'], auth_id(), auth_id()]
            );
            if (!$mine) {
                abort(403, 'You can only view students assigned to you.');
            }
        }

        $sid = (int) $params['id'];
        $attendanceRows = Database::fetchAll(
            'SELECT a.*, b.name batch_name FROM attendance a LEFT JOIN batches b ON b.id = a.batch_id WHERE a.student_id = ? ORDER BY a.attendance_date DESC LIMIT 25',
            [$sid]
        );
        $progressRows = Database::fetchAll(
            'SELECT p.*, s.name subject_name, m.name module_name, t.name topic_name FROM progress p
             JOIN subjects s ON s.id = p.subject_id
             LEFT JOIN modules m ON m.id = p.module_id
             LEFT JOIN topics t ON t.id = p.topic_id
             WHERE p.student_id = ? ORDER BY p.subject_id, p.week DESC LIMIT 40',
            [$sid]
        );
        $assessmentRows = Database::fetchAll(
            'SELECT ar.*, a.title, a.assessment_type, s.name subject_name FROM assessment_results ar
             JOIN assessments a ON a.id = ar.assessment_id
             JOIN subjects s ON s.id = a.subject_id
             WHERE ar.student_id = ? ORDER BY ar.id DESC',
            [$sid]
        );
        $comments = Database::fetchAll(
            'SELECT c.*, m.full_name manager_name FROM comments c LEFT JOIN managers m ON m.id = c.manager_id WHERE c.student_id = ? ORDER BY c.id DESC',
            [$sid]
        );
        $timetable = [];
        if ($student['batch_id']) {
            $timetable = Database::fetchAll(
                'SELECT tt.*, s.name subject FROM timetables tt JOIN subjects s ON s.id = tt.subject_id
                 WHERE tt.batch_id = ? ORDER BY tt.week, FIELD(tt.day,"Monday","Tuesday","Wednesday","Thursday","Friday") LIMIT 20',
                [(int) $student['batch_id']]
            );
        }

        $this->view('students/show', [
            'pageTitle'        => Student::fullName($student),
            'student'          => $student,
            'metrics'          => Student::durationMetrics($student),
            'attendance'       => Student::attendanceSummary($sid),
            'attendanceRows'   => $attendanceRows,
            'progressSummary'  => Student::progressSummary($sid),
            'progressRows'     => $progressRows,
            'assessmentSummary'=> Student::assessmentSummary($sid),
            'assessmentRows'   => $assessmentRows,
            'comments'         => $comments,
            'timetable'        => $timetable,
            'timeline'         => $this->timeline($sid),
        ]);
    }

    public function assignForm(array $params): void
    {
        $student = Student::detail((int) $params['id']);
        if (!$student) {
            abort(404, 'Student not found.');
        }
        $this->view('students/assign', [
            'pageTitle' => 'Assign Manager',
            'student'   => $student,
            'managers'  => Database::fetchAll('SELECT * FROM managers WHERE status = "active" AND deleted_at IS NULL ORDER BY full_name'),
            'instructors' => Database::fetchAll('SELECT * FROM instructors WHERE status = "active" AND deleted_at IS NULL ORDER BY full_name'),
            'batches'   => Batch::activeOptions(),
        ]);
    }

    public function assignManager(array $params): void
    {
        $this->requireCsrf();
        $student = Student::find((int) $params['id']);
        if (!$student) {
            abort(404, 'Student not found.');
        }

        $managerId = ($_POST['primary_manager_id'] ?? '') !== '' ? (int) $_POST['primary_manager_id'] : null;
        $instructorId = ($_POST['secondary_instructor_id'] ?? '') !== '' ? (int) $_POST['secondary_instructor_id'] : null;
        $batchId = ($_POST['batch_id'] ?? '') !== '' ? (int) $_POST['batch_id'] : null;

        $warnings = [];
        if ($managerId) {
            $mgr = Database::fetch('SELECT * FROM managers WHERE id = ?', [$managerId]);
            $load = Manager::assignedStudentCount($managerId);
            if ($mgr && $load >= (int) $mgr['max_students']) {
                $warnings[] = 'Manager is at maximum student capacity (' . (int) $mgr['max_students'] . ').';
            }
            $managerUserId = $mgr['user_id'] ?? null;
            if ($managerUserId) {
                $this->notify((int) $managerUserId, 'student_assigned', 'New Student Assigned', 'A new student has been assigned to you.', '/students');
            }
        }

        $update = ['primary_manager_id' => $managerId, 'secondary_instructor_id' => $instructorId];
        if ($batchId !== null) {
            $update['batch_id'] = $batchId;
            $exists = Database::fetch('SELECT id FROM batch_students WHERE batch_id = ? AND student_id = ?', [$batchId, (int) $params['id']]);
            if (!$exists) {
                Database::insert('batch_students', ['batch_id' => $batchId, 'student_id' => (int) $params['id']]);
            }
        }
        Database::update('students', $update, 'id = ?', [(int) $params['id']]);

        $this->audit('students.assign', 'Students', (int) $params['id'], 'Assigned manager/instructor to ' . $student['student_id']);

        if ($warnings) {
            flash('error', implode(' ', $warnings));
        } else {
            flash('success', 'Student assignment updated successfully.');
        }
        redirect('students/' . $params['id']);
    }

    public function bulkAssignForm(): void
    {
        $this->view('students/bulk_assign', [
            'pageTitle' => 'Bulk Assign Students',
            'students'  => Database::fetchAll('SELECT id, student_id, first_name, last_name, primary_manager_id, batch_id FROM students WHERE deleted_at IS NULL ORDER BY id DESC LIMIT 200'),
            'managers'  => Database::fetchAll('SELECT id, full_name, max_students FROM managers WHERE status = "active" AND deleted_at IS NULL ORDER BY full_name'),
            'batches'   => Batch::activeOptions(),
        ]);
    }

    public function bulkAssign(): void
    {
        $this->requireCsrf();
        $ids = array_map('intval', (array) ($_POST['student_ids'] ?? []));
        $managerId = ($_POST['primary_manager_id'] ?? '') !== '' ? (int) $_POST['primary_manager_id'] : null;
        $batchId = ($_POST['batch_id'] ?? '') !== '' ? (int) $_POST['batch_id'] : null;

        if (!$ids || (!$managerId && !$batchId)) {
            flash('error', 'Select at least one student and a manager or batch.');
            back('students/assign/bulk');
        }

        $count = 0;
        foreach ($ids as $sid) {
            $update = [];
            if ($managerId) {
                $update['primary_manager_id'] = $managerId;
            }
            if ($batchId) {
                $update['batch_id'] = $batchId;
                $exists = Database::fetch('SELECT id FROM batch_students WHERE batch_id = ? AND student_id = ?', [$batchId, $sid]);
                if (!$exists) {
                    Database::insert('batch_students', ['batch_id' => $batchId, 'student_id' => $sid]);
                }
            }
            if ($update) {
                Database::update('students', $update, 'id = ?', [$sid]);
                $count++;
            }
        }

        $this->audit('students.bulk_assign', 'Students', (int) $managerId, "Bulk assigned $count students");
        flash('success', "$count student(s) assigned successfully.");
        redirect('students');
    }

    public function importForm(): void
    {
        $this->view('students/import', [
            'pageTitle' => 'Import Students',
            'batches'   => Batch::activeOptions(),
        ]);
    }

    public function import(): void
    {
        $this->requireCsrf();
        $file = $_FILES['file'] ?? null;
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            flash('error', 'Please choose a CSV or Excel file to import.');
            back('students/import');
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            flash('error', 'File upload failed.');
            back('students/import');
        }
        if ($file['size'] > 5 * 1024 * 1024) {
            flash('error', 'File is too large. Maximum allowed is 5MB.');
            back('students/import');
        }

        try {
            $result = \App\Services\StudentImporter::runFromFile($file['tmp_name'], (string) $file['name']);
        } catch (\RuntimeException $e) {
            flash('error', $e->getMessage());
            back('students/import');
        }

        if (!empty($result['errors'])) {
            $_SESSION['import_errors'] = $result['errors'];
        }

        $this->audit('students.import', 'Students', null, "Imported {$result['imported']} student(s), skipped {$result['skipped']}.");
        flash('success', "Import complete: {$result['imported']} imported, {$result['skipped']} skipped.");
        redirect('students');
    }

    /* ===================================================================== */

    /**
     * Managers and instructors may only change students assigned to them.
     */
    private function denyUnassigned(int $studentId): void
    {
        if ((has_role('manager') || has_role('instructor')) && !$this->studentInScope($studentId)) {
            abort(403, 'You can only change students assigned to you.');
        }
    }

    private function createLinkedLogin(array $data, string $studentId, int $studentPk, string $roleSlug = 'student'): void
    {
        // users.email is required and unique, so a login needs an email address
        if (empty($data['email'])) {
            return;
        }

        // Reuse a login with this email only if it is a student account nobody else uses.
        // Deleting a student deactivates the linked login, so never link a staff account.
        $existing = User::findByEmail($data['email']);
        if ($existing) {
            if (!User::isFreeStudentLogin((int) $existing['id'], $studentPk)) {
                flash('warning', 'This email already belongs to another account, so no student login was created. Use a different email.');
                return;
            }
            Database::update('students', ['user_id' => (int) $existing['id']], 'id = ?', [$studentPk]);
            if (User::isActive((int) $existing['id'])) {
                return;
            }
            // Login of a deleted student who has come back
            $initialPassword = \App\Services\AuthService::temporaryPassword();
            User::reactivate((int) $existing['id'], trim($data['first_name'] . ' ' . $data['last_name']), $initialPassword);
            flash('credentials', 'Student login reactivated. Login credentials — username: ' . $existing['username'] . ' | password: ' . $initialPassword . ' (must be changed on first login)');
            return;
        }

        // Determine username: prefer matric_no, fall back to name-based slug
        $matricNo = trim((string) ($data['matric_no'] ?? ''));
        if ($matricNo !== '') {
            // Use matric number as username (lowercase, spaces replaced with dashes)
            $usernameBase = strtolower(preg_replace('/\s+/', '-', $matricNo));
        } else {
            $base = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $data['first_name'] . '.' . $data['last_name']));
            $usernameBase = substr($base, 0, 24) . '-' . substr($studentId, -3);
        }

        // Avoid username collisions
        $candidate = $usernameBase;
        $suffix = 1;
        while (Database::fetch('SELECT id FROM users WHERE username = ?', [$candidate])) {
            $candidate = $usernameBase . '-' . ($suffix++);
        }

        $initialPassword = \App\Services\AuthService::temporaryPassword();

        $uid = Database::insert('users', [
            'name'                 => trim($data['first_name'] . ' ' . $data['last_name']),
            'username'             => $candidate,
            'email'                => $data['email'] ?? '',
            'password_hash'        => password_hash($initialPassword, PASSWORD_DEFAULT),
            'status'               => 'active',
            'must_change_password' => 1,
        ]);
        $roleId = (int) Database::scalar('SELECT id FROM roles WHERE slug = ?', [$roleSlug]);
        if ($roleId) {
            Database::insert('user_roles', ['user_id' => $uid, 'role_id' => $roleId]);
        }
        Database::update('students', ['user_id' => $uid], 'id = ?', [$studentPk]);

        // Send welcome email if email provided
        if (!empty($data['email'])) {
            $appName = (string) Setting::get('app.name', 'S&I IT Partners');
            Mailer::send(
                $data['email'],
                'Your ' . $appName . ' student account',
                '<p>Hello ' . e(trim($data['first_name'] . ' ' . $data['last_name'])) . ',</p>'
                    . '<p>An account has been created for you on ' . e($appName) . '.</p>'
                    . '<p>Username (Matric No.): <strong>' . e($candidate) . '</strong><br>'
                    . 'Temporary password: <strong>' . e($initialPassword) . '</strong></p>'
                    . '<p>Please log in and change your password immediately.</p>',
                "Username: $candidate" . PHP_EOL . "Initial password: $initialPassword" . PHP_EOL . 'Please change it on first login.'
            );
        }

        flash('credentials', 'Student login created. Login credentials — username: ' . $candidate . ' | password: ' . $initialPassword . ' (must be changed on first login)');
    }

    private function validated(?int $studentId = null): array
    {
        $v = Validator::make($_POST)
            ->required('first_name', 'last_name', 'batch_id', 'primary_manager_id')
            ->email('email')
            ->phone('phone')
            ->date('date_of_birth')
            ->date('siwes_start_date')
            ->date('siwes_end_date')
            ->numeric('duration_months', 1, 12)
            ->enum('gender', ['male', 'female', 'other'])
            ->enum('training_status', Student::STATUSES);

        if ($v->fails()) {
            $_SESSION['old_input'] = $_POST;
            flash('error', array_values($v->errors())[0]);
            back('students/create');
        }

        // Warn if email is missing — no login account will be created for this student
        if ($studentId === null && trim((string) ($_POST['email'] ?? '')) === '') {
            flash('warning', 'No email provided — a login account will NOT be created for this student.');
        }

        // End date must be after start date
        $start = trim((string) ($_POST['siwes_start_date'] ?? ''));
        $end   = trim((string) ($_POST['siwes_end_date'] ?? ''));
        if ($start !== '' && $end !== '' && $end <= $start) {
            $_SESSION['old_input'] = $_POST;
            flash('error', 'SIWES end date must be after the start date.');
            back('students/create');
        }

        // matric_no uniqueness (skip check when empty)
        $matricNo = trim((string) ($_POST['matric_no'] ?? ''));
        if ($matricNo !== '') {
            $existing = Database::fetch(
                'SELECT id FROM students WHERE matric_no = ? AND deleted_at IS NULL AND id <> ?',
                [$matricNo, $studentId ?? 0]
            );
            if ($existing) {
                $_SESSION['old_input'] = $_POST;
                flash('error', 'A student with matriculation number "' . htmlspecialchars($matricNo, ENT_QUOTES) . '" already exists.');
                back('students/create');
            }
        }

        $pick = fn(string $k) => ($_POST[$k] ?? '') !== '' ? (int) $_POST[$k] : null;

        $data = [
            'first_name'       => trim((string) $_POST['first_name']),
            'middle_name'      => trim((string) ($_POST['middle_name'] ?? '')),
            'last_name'        => trim((string) $_POST['last_name']),
            'gender'           => ($_POST['gender'] ?? '') ?: null,
            'date_of_birth'    => ($_POST['date_of_birth'] ?? '') ?: null,
            'phone'            => trim((string) ($_POST['phone'] ?? '')),
            'email'            => trim((string) ($_POST['email'] ?? '')),
            'address'          => trim((string) ($_POST['address'] ?? '')),
            'institution'      => trim((string) ($_POST['institution'] ?? '')),
            'department'       => trim((string) ($_POST['department'] ?? '')),
            'course'           => trim((string) ($_POST['course'] ?? '')),
            'level'            => trim((string) ($_POST['level'] ?? '')),
            'matric_no'        => trim((string) ($_POST['matric_no'] ?? '')),
            'siwes_start_date' => $start !== '' ? $start : null,
            'siwes_end_date'   => $end !== '' ? $end : null,
            'duration_months'  => (int) ($_POST['duration_months'] ?? 3),
            'batch_id'         => $pick('batch_id'),
            'primary_manager_id'   => $pick('primary_manager_id'),
            'secondary_instructor_id' => $pick('secondary_instructor_id'),
            'training_status'  => $_POST['training_status'] ?? 'pending',
            'emergency_contact' => trim((string) ($_POST['emergency_contact'] ?? '')),
            'emergency_phone'  => trim((string) ($_POST['emergency_phone'] ?? '')),
            'notes'            => trim((string) ($_POST['notes'] ?? '')),
        ];

        try {
            $photo = UploadService::image('photo', 'students');
            if ($photo) {
                $data['photo'] = $photo;
            }
        } catch (\RuntimeException $e) {
            flash('error', $e->getMessage());
        }

        return $data;
    }

    private function timeline(int $studentId): array
    {
        $items = [];

        $created = Database::fetch('SELECT created_at FROM students WHERE id = ?', [$studentId]);
        if ($created) {
            $items[] = ['date' => $created['created_at'], 'icon' => 'fa-user-plus', 'color' => 'bg-brand', 'text' => 'Student registered in the system.'];
        }
        foreach (Database::fetchAll('SELECT created_at, status FROM attendance WHERE student_id = ? ORDER BY attendance_date DESC LIMIT 5', [$studentId]) as $a) {
            $items[] = ['date' => $a['created_at'], 'icon' => 'fa-clipboard-check', 'color' => 'bg-green-500', 'text' => 'Attendance marked (' . ucfirst($a['status']) . ').'];
        }
        foreach (Database::fetchAll('SELECT created_at FROM progress WHERE student_id = ? ORDER BY created_at DESC LIMIT 5', [$studentId]) as $p) {
            $items[] = ['date' => $p['created_at'], 'icon' => 'fa-chart-line', 'color' => 'bg-blue-500', 'text' => 'Progress updated.'];
        }
        foreach (Database::fetchAll('SELECT created_at FROM assessment_results WHERE student_id = ? ORDER BY created_at DESC LIMIT 5', [$studentId]) as $r) {
            $items[] = ['date' => $r['created_at'], 'icon' => 'fa-file-pen', 'color' => 'bg-violet-500', 'text' => 'Assessment result recorded.'];
        }
        foreach (Database::fetchAll('SELECT created_at FROM comments WHERE student_id = ? ORDER BY created_at DESC LIMIT 5', [$studentId]) as $c) {
            $items[] = ['date' => $c['created_at'], 'icon' => 'fa-comments', 'color' => 'bg-amber-500', 'text' => 'New comment added.'];
        }

        usort($items, fn($a, $b) => strcmp($b['date'], $a['date']));
        return $items;
    }
}