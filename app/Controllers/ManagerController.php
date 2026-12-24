<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Controller;
use App\Database;
use App\Models\Manager;
use App\Models\Setting;
use App\Services\Mailer;
use App\Services\UploadService;
use App\Services\Validator;

class ManagerController extends Controller
{
    public function index(): void
    {
        $this->view('managers/index', [
            'pageTitle' => 'Managers',
            'managers'  => Manager::listForAdmin(100),
        ]);
    }

    public function create(): void
    {
        $this->view('managers/form', [
            'pageTitle' => 'Add Manager',
            'manager'   => null,
            'specializations' => Manager::specializationOptions(),
        ]);
    }

    public function store(): void
    {
        $this->requireCsrf();
        $data = $this->validated();
        $code = 'MGR-' . str_pad((string) ((int) Database::scalar('SELECT COUNT(*) FROM managers') + 1), 3, '0', STR_PAD_LEFT);
        $data['manager_code'] = $code;

        try {
            $mgrId = $this->createManagerUser($data, $code);
        } catch (\PDOException $e) {
            flash('error', 'Unable to save manager. Check for duplicate email.');
            back('managers/create');
        }

        $this->audit('managers.create', 'Managers', $mgrId, "Created manager $code");
        flash('success', 'Manager successfully added.');
        redirect('managers');
    }

    public function show(array $params): void
    {
        $manager = Database::fetch('SELECT * FROM managers WHERE id = ? AND deleted_at IS NULL', [(int) $params['id']]);
        if (!$manager) {
            abort(404, 'Manager not found.');
        }
        $students = Database::fetchAll(
            'SELECT st.*, b.name batch_name FROM students st
             LEFT JOIN batches b ON b.id = st.batch_id
             WHERE st.primary_manager_id = ? AND st.deleted_at IS NULL ORDER BY st.id DESC',
            [(int) $params['id']]
        );
        $avgProgress = (float) (Database::scalar(
            'SELECT AVG(p.score) FROM progress p JOIN students st ON st.id = p.student_id
             WHERE st.primary_manager_id = ? AND p.score IS NOT NULL',
            [(int) $params['id']]
        ) ?: 0);
        $avgScore = (float) (Database::scalar(
            'SELECT AVG(ar.percentage) FROM assessment_results ar JOIN students st ON st.id = ar.student_id
             WHERE st.primary_manager_id = ?',
            [(int) $params['id']]
        ) ?: 0);

        $this->view('managers/show', [
            'pageTitle'     => $manager['full_name'],
            'manager'       => $manager,
            'students'      => $students,
            'activeCount'   => count(array_filter($students, fn($s) => $s['training_status'] === 'active')),
            'completedCount'=> count(array_filter($students, fn($s) => $s['training_status'] === 'completed')),
            'avgProgress'   => round($avgProgress),
            'avgScore'      => round($avgScore),
        ]);
    }

    public function edit(array $params): void
    {
        $manager = Database::fetch('SELECT * FROM managers WHERE id = ? AND deleted_at IS NULL', [(int) $params['id']]);
        if (!$manager) {
            abort(404, 'Manager not found.');
        }
        $this->view('managers/form', [
            'pageTitle' => 'Edit Manager',
            'manager'   => $manager,
            'specializations' => Manager::specializationOptions(),
        ]);
    }

    public function update(array $params): void
    {
        $this->requireCsrf();
        $manager = Database::fetch('SELECT * FROM managers WHERE id = ?', [(int) $params['id']]);
        if (!$manager) {
            abort(404, 'Manager not found.');
        }
        $data = $this->validated();
        Database::update('managers', $data, 'id = ?', [(int) $params['id']]);
        if (!empty($manager['user_id'])) {
            Database::update('users', ['name' => $data['full_name'], 'email' => $data['email']], 'id = ?', [(int) $manager['user_id']]);
        }
        $this->audit('managers.update', 'Managers', (int) $params['id'], 'Updated manager');
        flash('success', 'Manager updated successfully.');
        redirect('managers/' . $params['id']);
    }

    public function destroy(array $params): void
    {
        $this->requireCsrf();
        $manager = Database::fetch('SELECT * FROM managers WHERE id = ?', [(int) $params['id']]);
        if (!$manager) {
            abort(404, 'Manager not found.');
        }
        Database::update('students', ['primary_manager_id' => null], 'primary_manager_id = ?', [(int) $params['id']]);
        Manager::softDelete((int) $params['id']);
        if ($manager['user_id']) {
            Database::update('users', ['status' => 'inactive'], 'id = ?', [(int) $manager['user_id']]);
        }
        $this->audit('managers.delete', 'Managers', (int) $params['id'], 'Deleted manager');
        flash('success', 'Manager deleted successfully.');
        redirect('managers');
    }

    /* ===================================================================== */

    private function validated(): array
    {
        $v = Validator::make($_POST)
            ->required('full_name', 'email')
            ->email('email')
            ->phone('phone')
            ->date('date_joined');

        if ($v->fails()) {
            $_SESSION['old_input'] = $_POST;
            flash('error', array_values($v->errors())[0]);
            back('managers/create');
        }

        $data = [
            'full_name'      => trim((string) $_POST['full_name']),
            'email'          => trim((string) $_POST['email']),
            'phone'          => trim((string) ($_POST['phone'] ?? '')),
            'department'     => trim((string) ($_POST['department'] ?? '')),
            'specialization' => (string) ($_POST['specialization'] ?? ''),
            'status'         => $_POST['status'] ?? 'active',
            'max_students'   => (int) ($_POST['max_students'] ?? 20),
            'date_joined'    => $_POST['date_joined'] ?? null,
        ];

        try {
            $photo = UploadService::image('photo', 'managers');
            if ($photo) {
                $data['photo'] = $photo;
            }
        } catch (\RuntimeException $e) {
            flash('error', $e->getMessage());
        }

        return $data;
    }

    private function createManagerUser(array $data, string $code): int
    {
        $mgrId = Database::transaction(function () use ($data, $code) {
            $row = Database::fetch('SELECT id FROM managers WHERE manager_code = ?', [$code]);
            if ($row) {
                return $row['id'];
            }
            $userId = null;
            $managerId = Database::insert('managers', array_merge($data, ['manager_code' => $code]));

            $roleId = (int) Database::scalar('SELECT id FROM roles WHERE slug = "manager"');
            $exists = Database::fetch('SELECT id FROM users WHERE email = ?', [$data['email']]);
            if (!$exists) {
                $base = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $data['full_name']));
                $username = substr($base, 0, 24) . '-' . strtolower(substr($code, -3));
                $tempPassword = \App\Services\AuthService::temporaryPassword();
                $userId = Database::insert('users', [
                    'name'                 => $data['full_name'],
                    'username'             => $username,
                    'email'                => $data['email'],
                    'password_hash'        => password_hash($tempPassword, PASSWORD_DEFAULT),
                    'status'               => $data['status'],
                    'must_change_password' => 1,
                ]);
                if ($roleId) {
                    Database::insert('user_roles', ['user_id' => $userId, 'role_id' => $roleId]);
                }
                Database::update('managers', ['user_id' => $userId], 'id = ?', [$managerId]);

                $appName = (string) Setting::get('app.name', 'S&I IT Partners');
                Mailer::send(
                    $data['email'],
                    'Your ' . $appName . ' manager account',
                    '<p>Hello ' . e($data['full_name']) . ',</p>'
                        . '<p>An account has been created for you on ' . e($appName) . '.</p>'
                        . '<p>Username: <strong>' . e($username) . '</strong><br>Temporary password: <strong>' . e($tempPassword) . '</strong></p>'
                        . '<p>Please log in and change your password immediately.</p>',
                    "Username: $username" . PHP_EOL . "Temporary password: $tempPassword" . PHP_EOL . 'Please change it on first login.'
                );

                flash('credentials', 'Manager added. Temporary login — username: ' . $username . ' | password: ' . $tempPassword . ' (must be changed on first login)');
            }
            return $managerId;
        });
        return (int) $mgrId;
    }
}