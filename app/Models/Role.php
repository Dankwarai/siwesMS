<?php

declare(strict_types=1);

namespace App\Models;

use App\Database;

class Role extends BaseModel
{
    protected static string $table = 'roles';

    public static function allWithCount(): array
    {
        return Database::fetchAll(
            'SELECT r.*, COUNT(ur.user_id) user_count
             FROM roles r LEFT JOIN user_roles ur ON ur.role_id = r.id
             GROUP BY r.id ORDER BY r.id'
        );
    }

    public static function permissionIds(int $roleId): array
    {
        $rows = Database::fetchAll('SELECT permission_id FROM role_permissions WHERE role_id = ?', [$roleId]);
        return array_map('intval', array_column($rows, 'permission_id'));
    }

    public static function syncPermissions(int $roleId, array $permissionIds): void
    {
        Database::transaction(function () use ($roleId, $permissionIds) {
            Database::delete('role_permissions', 'role_id = ?', [$roleId]);
            foreach ($permissionIds as $pid) {
                Database::insert('role_permissions', ['role_id' => $roleId, 'permission_id' => (int) $pid]);
            }
        });
    }
}

class Permission extends BaseModel
{
    protected static string $table = 'permissions';

    public static function grouped(): array
    {
        $rows = Database::fetchAll('SELECT * FROM permissions ORDER BY module, id');
        $groups = [];
        foreach ($rows as $row) {
            $groups[$row['module']][] = $row;
        }
        return $groups;
    }
}