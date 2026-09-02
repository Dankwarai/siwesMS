<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Controller;
use App\Database;
use App\Models\Permission;
use App\Models\Role;

class RoleController extends Controller
{
    public function index(): void
    {
        $this->view('roles/index', [
            'pageTitle' => 'Roles & Permissions',
            'roles'     => Role::allWithCount(),
        ]);
    }

    public function show(array $params): void
    {
        $role = Database::fetch('SELECT * FROM roles WHERE id = ?', [(int) $params['id']]);
        if (!$role) {
            abort(404, 'Role not found.');
        }
        $rolePermissions = Role::permissionIds((int) $params['id']);

        $this->view('roles/show', [
            'pageTitle'       => $role['name'],
            'role'            => $role,
            'permissionGroups'=> Permission::grouped(),
            'rolePermissions' => $rolePermissions,
        ]);
    }

    public function updatePermissions(array $params): void
    {
        $this->requireCsrf();
        $role = Database::fetch('SELECT * FROM roles WHERE id = ?', [(int) $params['id']]);
        if (!$role) {
            abort(404, 'Role not found.');
        }
        $permissions = array_map('intval', (array) ($_POST['permissions'] ?? []));
        Role::syncPermissions((int) $params['id'], $permissions);
        $this->audit('roles.permissions', 'Roles', (int) $params['id'], 'Updated permissions for ' . $role['name']);
        flash('success', 'Permissions updated successfully.');
        redirect('roles/' . $params['id']);
    }
}