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

    /**
     * Includes deleted users, because users.email stays unique after deletion.
     */
    public static function findByEmail(string $email): ?array
    {
        return Database::fetch('SELECT * FROM users WHERE email = ?', [$email]);
    }

    /**
     * True when the login has no role other than student and no other current student uses it.
     */
    public static function isFreeStudentLogin(int $userId, int $exceptStudentId = 0): bool
    {
        return !Database::fetch(
            'SELECT 1 FROM user_roles ur JOIN roles r ON r.id = ur.role_id WHERE ur.user_id = ? AND r.slug <> "student" LIMIT 1',
            [$userId]
        ) && !Database::fetch(
            'SELECT 1 FROM students WHERE user_id = ? AND id <> ? AND deleted_at IS NULL LIMIT 1',
            [$userId, $exceptStudentId]
        );
    }

    /**
     * Give a returning student their old login back with a new one-time password.
     */
    public static function reactivate(int $userId, string $name, string $password): void
    {
        Database::update('users', [
            'name'                 => $name,
            'password_hash'        => password_hash($password, PASSWORD_DEFAULT),
            'must_change_password' => 1,
            'status'               => 'active',
            'deleted_at'           => null,
            'remember_token'       => null,
            'remember_expires_at'  => null,
        ], 'id = ?', [$userId]);
        if (!self::rolesFor($userId)) {
            Database::insert('user_roles', [
                'user_id' => $userId,
                'role_id' => (int) Database::scalar('SELECT id FROM roles WHERE slug = "student"'),
            ]);
        }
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