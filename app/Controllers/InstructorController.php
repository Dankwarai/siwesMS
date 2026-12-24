<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Controller;
use App\Database;
use App\Models\Instructor;
use App\Models\Setting;
use App\Services\Mailer;
use App\Services\UploadService;
use App\Services\Validator;

class InstructorController extends Controller
{
    public function index(): void
    {
        $this->view('instructors/index', [
            'pageTitle'   => 'Instructors',
            'instructors' => Instructor::listForAdmin(100),
        ]);
    }

    public function create(): void
    {
        $this->view('instructors/form', [
            'pageTitle'       => 'Add Instructor',
            'instructor'      => null,
            'specializations' => Instructor::specializationOptions(),
        ]);
    }

    public function store(): void
    {
        $this->requireCsrf();
        $data = $this->validated();
        $code = 'INS-' . str_pad((string) ((int) Database::scalar('SELECT COUNT(*) FROM instructors') + 1), 3, '0', STR_PAD_LEFT);
        $data['instructor_code'] = $code;

        try {
            $id = $this->createInstructorUser($data, $code);
        } catch (\PDOException $e) {
            flash('error', 'Unable to save instructor. Check for duplicate email.');
            back('instructors/create');
        }

        $this->audit('instructors.create', 'Instructors', $id, "Created instructor $code");
        flash('success', 'Instructor successfully added.');
        redirect('instructors');
    }

    public function edit(array $params): void
    {
        $instructor = Database::fetch('SELECT * FROM instructors WHERE id = ? AND deleted_at IS NULL', [(int) $params['id']]);
        if (!$instructor) {
            abort(404, 'Instructor not found.');
        }
        $this->view('instructors/form', [
            'pageTitle'       => 'Edit Instructor',
            'instructor'      => $instructor,
            'specializations' => Instructor::specializationOptions(),
        ]);
    }

    public function update(array $params): void
    {
        $this->requireCsrf();
        $instructor = Database::fetch('SELECT * FROM instructors WHERE id = ?', [(int) $params['id']]);
        if (!$instructor) {
            abort(404, 'Instructor not found.');
        }
        $data = $this->validated();
        Database::update('instructors', $data, 'id = ?', [(int) $params['id']]);
        if (!empty($instructor['user_id'])) {
            Database::update('users', ['name' => $data['full_name'], 'email' => $data['email']], 'id = ?', [(int) $instructor['user_id']]);
        }
        $this->audit('instructors.update', 'Instructors', (int) $params['id'], "Updated instructor {$instructor['full_name']}");
        flash('success', 'Instructor updated successfully.');
        redirect('instructors');
    }

    public function destroy(array $params): void
    {
        $this->requireCsrf();
        $instructor = Database::fetch('SELECT * FROM instructors WHERE id = ?', [(int) $params['id']]);
        if (!$instructor) {
            abort(404, 'Instructor not found.');
        }
        Database::update('students', ['secondary_instructor_id' => null], 'secondary_instructor_id = ?', [(int) $params['id']]);
        Instructor::softDelete((int) $params['id']);
        if ($instructor['user_id']) {
            Database::update('users', ['status' => 'inactive'], 'id = ?', [(int) $instructor['user_id']]);
        }
        $this->audit('instructors.delete', 'Instructors', (int) $params['id'], "Deleted instructor {$instructor['full_name']}");
        flash('success', 'Instructor deleted successfully.');
        redirect('instructors');
    }

    private function validated(): array
    {
        $v = Validator::make($_POST)->required('full_name', 'email')->email('email')->phone('phone');
        if ($v->fails()) {
            $_SESSION['old_input'] = $_POST;
            flash('error', array_values($v->errors())[0]);
            back('instructors/create');
        }
        $data = [
            'full_name'      => trim((string) $_POST['full_name']),
            'email'          => trim((string) $_POST['email']),
            'phone'          => trim((string) ($_POST['phone'] ?? '')),
            'specialization' => trim((string) ($_POST['specialization'] ?? '')),
            'status'         => $_POST['status'] ?? 'active',
        ];
        try {
            $photo = UploadService::image('photo', 'instructors');
            if ($photo) {
                $data['photo'] = $photo;
            }
        } catch (\RuntimeException $e) {
            flash('error', $e->getMessage());
        }
        return $data;
    }

    private function createInstructorUser(array $data, string $code): int
    {
        return (int) Database::transaction(function () use ($data, $code) {
            $id = Database::insert('instructors', array_merge($data, ['instructor_code' => $code]));
            $roleId = (int) Database::scalar('SELECT id FROM roles WHERE slug = "instructor"');
            $exists = Database::fetch('SELECT id FROM users WHERE email = ?', [$data['email']]);
            if (!$exists) {
                $base = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $data['full_name']));
                $username = substr($base, 0, 24) . '-' . strtolower(substr($code, -3));
                $tempPassword = \App\Services\AuthService::temporaryPassword();
                $uid = Database::insert('users', [
                    'name'                 => $data['full_name'],
                    'username'             => $username,
                    'email'                => $data['email'],
                    'password_hash'        => password_hash($tempPassword, PASSWORD_DEFAULT),
                    'status'               => $data['status'],
                    'must_change_password' => 1,
                ]);
                if ($roleId) {
                    Database::insert('user_roles', ['user_id' => $uid, 'role_id' => $roleId]);
                }
                Database::update('instructors', ['user_id' => $uid], 'id = ?', [$id]);

                $appName = (string) Setting::get('app.name', 'S&I IT Partners');
                Mailer::send(
                    $data['email'],
                    'Your ' . $appName . ' instructor account',
                    '<p>Hello ' . e($data['full_name']) . ',</p>'
                        . '<p>An account has been created for you on ' . e($appName) . '.</p>'
                        . '<p>Username: <strong>' . e($username) . '</strong><br>Temporary password: <strong>' . e($tempPassword) . '</strong></p>'
                        . '<p>Please log in and change your password immediately.</p>',
                    "Username: $username" . PHP_EOL . "Temporary password: $tempPassword" . PHP_EOL . 'Please change it on first login.'
                );

                flash('credentials', 'Instructor added. Temporary login — username: ' . $username . ' | password: ' . $tempPassword . ' (must be changed on first login)');
            }
            return $id;
        });
    }
}