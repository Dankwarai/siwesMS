<?php

declare(strict_types=1);

namespace App\Models;

use App\Database;

/**
 * User model + authentication helpers.
 */
class User extends BaseModel
{
    protected static string $table = 'users';
    protected static array $searchable = ['name', 'username', 'email'];

    public static function findByUsernameOrEmail(string $login): ?array
    {
        return Database::fetch(
            'SELECT * FROM users WHERE (username = :l1 OR email = :l2) AND deleted_at IS NULL LIMIT 1',
            ['l1' => $login, 'l2' => $login]
        );
    }

    public static function rolesFor(int $userId): array
    {
        return Database::fetchAll(
            'SELECT r.id, r.name, r.slug FROM roles r
             JOIN user_roles ur ON ur.role_id = r.id
             WHERE ur.user_id = ?',
            [$userId]
        );
    }

    public static function permissionSlugs(int $userId): array
    {
        $rows = Database::fetchAll(
            'SELECT DISTINCT p.slug FROM permissions p
             JOIN role_permissions rp ON rp.permission_id = p.id
             JOIN user_roles ur ON ur.role_id = rp.role_id
             WHERE ur.user_id = ?',
            [$userId]
        );
        return array_column($rows, 'slug');
    }

    public static function isActive(int $userId): bool
    {
        return (bool) Database::fetch('SELECT id FROM users WHERE id = ? AND status = "active" AND deleted_at IS NULL', [$userId]);
    }

    public static function updateLoginMeta(int $userId, string $ip): void
    {
        Database::update('users', [
            'last_login_at' => date('Y-m-d H:i:s'),
            'last_login_ip' => $ip,
        ], 'id = ?', [$userId]);
    }

    public static function setRememberToken(int $userId, ?string $token, ?string $expires): void
    {
        Database::update('users', [
            'remember_token'       => $token,
            'remember_expires_at'  => $expires,
        ], 'id = ?', [$userId]);
    }

    public static function findByRememberToken(string $token): ?array
    {
        return Database::fetch(
            'SELECT * FROM users WHERE remember_token = ? AND remember_expires_at > NOW() AND status = "active" AND deleted_at IS NULL LIMIT 1',
            [$token]
        );
    }

    public static function paginateUsers(int $perPage = 15, int $page = 1): array
    {
        return static::paginate([
            'search'    => $_GET['search'] ?? '',
            'order_col' => 'id',
            'order_dir' => 'desc',
        ], $perPage, $page);
    }
}