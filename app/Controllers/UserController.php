<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Controller;
use App\Database;
use App\Models\User;
use App\Services\Validator;

class UserController extends Controller
{
    public function index(): void
    {
        $pagination = User::paginateUsers(20, (int) ($_GET['page'] ?? 1));
        $this->view('users/index', [
            'pageTitle'  => 'Users',
            'pagination' => $pagination,
        ]);
    }

    public function create(): void
    {
        $this->view('users/form', [
            'pageTitle' => 'Add User',
            'user'      => null,
            'roles'     => Database::fetchAll('SELECT * FROM roles ORDER BY id'),
        ]);
    }

    public function store(): void
    {
        $this->requireCsrf();
        $v = Validator::make($_POST)->required('name', 'username', 'email', 'password')->email('email')->minLength('password', 8);
        if ($v->fails()) {
            $_SESSION['old_input'] = $_POST;
            flash('error', array_values($v->errors())[0]);
            back('users/create');
        }

        $exists = Database::fetch('SELECT id FROM users WHERE username = ? OR email = ?', [$_POST['username'], $_POST['email']]);
        if ($exists) {
            flash('error', 'A user with that username or email already exists.');
            back('users/create');
        }

        try {
            $id = (int) Database::insert('users', [
                'name'          => trim((string) $_POST['name']),
                'username'      => trim((string) $_POST['username']),
                'email'         => trim((string) $_POST['email']),
                'password_hash' => password_hash((string) $_POST['password'], PASSWORD_DEFAULT),
                'status'        => $_POST['status'] ?? 'active',
            ]);
            if (!empty($_POST['roles'])) {
                foreach ((array) $_POST['roles'] as $roleId) {
                    Database::insert('user_roles', ['user_id' => $id, 'role_id' => (int) $roleId]);
                }
            }
        } catch (\PDOException $e) {
            flash('error', 'Unable to create user.');
            back('users/create');
        }

        $this->audit('users.create', 'Users', $id, 'Created user ' . $_POST['username']);
        flash('success', 'User created successfully.');
        redirect('users');
    }

    public function edit(array $params): void
    {
        $user = Database::fetch('SELECT * FROM users WHERE id = ? AND deleted_at IS NULL', [(int) $params['id']]);
        if (!$user) {
            abort(404, 'User not found.');
        }
        $userRoles = Database::fetchAll('SELECT role_id FROM user_roles WHERE user_id = ?', [(int) $params['id']]);
        $this->view('users/form', [
            'pageTitle' => 'Edit User',
            'user'      => $user,
            'roles'     => Database::fetchAll('SELECT * FROM roles ORDER BY id'),
            'userRoles' => array_map('intval', array_column($userRoles, 'role_id')),
        ]);
    }

    public function update(array $params): void
    {
        $this->requireCsrf();
        $user = Database::fetch('SELECT * FROM users WHERE id = ?', [(int) $params['id']]);
        if (!$user) {
            abort(404, 'User not found.');
        }

        $v = Validator::make($_POST)->required('name', 'email')->email('email');
        if (!empty($_POST['password'])) {
            $v->minLength('password', 8);
        }
        if ($v->fails()) {
            flash('error', array_values($v->errors())[0]);
            back('users/' . $params['id'] . '/edit');
        }

        if (Database::fetch('SELECT id FROM users WHERE email = ? AND id <> ?', [trim((string) $_POST['email']), (int) $params['id']])) {
            flash('error', 'That email is already in use.');
            back('users/' . $params['id'] . '/edit');
        }

        $data = [
            'name'   => trim((string) $_POST['name']),
            'email'  => trim((string) $_POST['email']),
            'status' => $_POST['status'] ?? 'active',
        ];
        if (!empty($_POST['password'])) {
            $data['password_hash'] = password_hash((string) $_POST['password'], PASSWORD_DEFAULT);
        }
        Database::update('users', $data, 'id = ?', [(int) $params['id']]);

        // Sync roles (never remove admin's own last role)
        Database::delete('user_roles', 'user_id = ?', [(int) $params['id']]);
        if (!empty($_POST['roles'])) {
            foreach ((array) $_POST['roles'] as $roleId) {
                Database::insert('user_roles', ['user_id' => (int) $params['id'], 'role_id' => (int) $roleId]);
            }
        }

        $this->audit('users.update', 'Users', (int) $params['id'], 'Updated user');
        flash('success', 'User updated successfully.');
        redirect('users');
    }

    public function destroy(array $params): void
    {
        $this->requireCsrf();
        if ((int) $params['id'] === auth_id()) {
            flash('error', 'You cannot delete your own account.');
            back('users');
        }
        $user = Database::fetch('SELECT * FROM users WHERE id = ?', [(int) $params['id']]);
        if (!$user) {
            abort(404, 'User not found.');
        }
        if (Database::scalar('SELECT COUNT(*) FROM users WHERE deleted_at IS NULL AND id IN (SELECT user_id FROM user_roles WHERE role_id = (SELECT id FROM roles WHERE slug = "super_admin"))') <= 1
            && (int) $params['id'] === (int) Database::scalar('SELECT user_id FROM user_roles WHERE role_id = (SELECT id FROM roles WHERE slug = "super_admin") LIMIT 1')) {
            flash('error', 'Cannot delete the last super admin.');
            back('users');
        }
        Database::update('users', ['deleted_at' => date('Y-m-d H:i:s'), 'status' => 'inactive'], 'id = ?', [(int) $params['id']]);
        $this->audit('users.delete', 'Users', (int) $params['id'], 'Deleted user');
        flash('success', 'User deleted successfully.');
        redirect('users');
    }
}