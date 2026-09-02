<?php

declare(strict_types=1);

namespace App\Services;

use App\Database;
use App\Models\User;
use App\Models\Setting;

/**
 * Authentication service: login, logout, sessions, remember-me, rate limiting.
 */
class AuthService
{
    /**
     * Generate a random one-time password (no ambiguous characters).
     */
    public static function temporaryPassword(int $length = 12): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789!@#$%&*';
        $max = strlen($alphabet) - 1;
        $out = '';
        for ($i = 0; $i < $length; $i++) {
            $out .= $alphabet[random_int(0, $max)];
        }
        // Ensure at least one letter, one digit and one symbol to satisfy password rules.
        if (!preg_match('/[A-Za-z]/', $out)) {
            $out[0] = 'A';
        }
        if (!preg_match('/[0-9]/', $out)) {
            $out[1] = '7';
        }
        if (!preg_match('/[!@#$%&*]/', $out)) {
            $out[2] = '!';
        }
        return $out;
    }

    public static function attempt(string $login, string $password, bool $remember = false): array
    {
        if (self::isLockedOut($login)) {
            return ['error' => 'Too many failed attempts. Please try again later.'];
        }

        $user = User::findByUsernameOrEmail($login);

        if (!$user || !password_verify($password, $user['password_hash'])) {
            self::recordFailure($login);
            return ['error' => 'Invalid email/username or password.'];
        }

        if ($user['status'] !== 'active') {
            return ['error' => 'This account is inactive. Contact the administrator.'];
        }

        // Rate limiting entry removed on success
        Database::delete('login_attempts', 'email = ?', [$login]);

        // Regenerate session id to prevent fixation
        session_regenerate_id(true);

        $roles = User::rolesFor((int) $user['id']);
        $permissions = User::permissionSlugs((int) $user['id']);

        $_SESSION['user'] = [
            'id'        => (int) $user['id'],
            'name'      => $user['name'],
            'username'  => $user['username'],
            'email'     => $user['email'],
            'avatar'    => $user['avatar'],
            'theme'     => $user['theme'],
        ];
        $_SESSION['roles'] = array_column($roles, 'slug');
        $_SESSION['permissions'] = $permissions;
        $_SESSION['login_time'] = time();
        $_SESSION['must_change_password'] = (bool) ($user['must_change_password'] ?? false);

        User::updateLoginMeta((int) $user['id'], self::clientIp());

        if ($remember) {
            $token = bin2hex(random_bytes(32));
            User::setRememberToken((int) $user['id'], hash('sha256', $token), date('Y-m-d H:i:s', strtotime('+30 days')));
            setcookie('siwesms_remember', $token, [
                'expires'  => time() + (86400 * 30),
                'path'     => '/',
                'httponly' => true,
                'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
                'samesite' => 'Lax',
            ]);
        }

        return ['success' => true, 'user' => $user];
    }

    public static function tryRememberMe(): bool
    {
        $token = $_COOKIE['siwesms_remember'] ?? null;
        if (!$token) {
            return false;
        }
        $user = User::findByRememberToken(hash('sha256', $token));
        if (!$user) {
            return false;
        }

        session_regenerate_id(true);
        $roles = User::rolesFor((int) $user['id']);
        $_SESSION['user'] = [
            'id'       => (int) $user['id'],
            'name'     => $user['name'],
            'username' => $user['username'],
            'email'    => $user['email'],
            'avatar'   => $user['avatar'],
            'theme'    => $user['theme'],
        ];
        $_SESSION['roles'] = array_column($roles, 'slug');
        $_SESSION['permissions'] = User::permissionSlugs((int) $user['id']);
        $_SESSION['login_time'] = time();
        $_SESSION['must_change_password'] = (bool) ($user['must_change_password'] ?? false);
        User::updateLoginMeta((int) $user['id'], self::clientIp());
        return true;
    }

    /**
     * Redirect authenticated users who must change their password.
     */
    public static function enforcePasswordChange(): void
    {
        if (!empty($_SESSION['must_change_password'])) {
            $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
            if (!str_contains($path, 'change-password') && !str_starts_with($path, '/logout')) {
                redirect('change-password?forced=1');
            }
        }
    }

    public static function logout(): void
    {
        $userId = auth_id();
        if ($userId) {
            User::setRememberToken($userId, null, null);
        }
        setcookie('siwesms_remember', '', time() - 3600, '/', '', (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'), true);
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
    }

    /**
     * Returns true and auto-logs-out when session has expired.
     */
    public static function checkSessionTimeout(): bool
    {
        $timeoutMins = (int) (Setting::get('security.session_timeout_minutes', 60) ?: 60);
        $loginTime = $_SESSION['login_time'] ?? 0;
        if ($loginTime && (time() - $loginTime) > ($timeoutMins * 60)) {
            self::logout();
            $_SESSION['expired'] = true;
            redirect('login');
        }
        return true;
    }

    public static function clientIp(): string
    {
        return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    }

    private static function isLockedOut(string $login): bool
    {
        $limit = (int) (Setting::get('security.login_attempt_limit', 5) ?: 5);
        $window = (int) (Setting::get('security.login_attempt_window_minutes', 15) ?: 15);
        $count = (int) Database::scalar(
            'SELECT COUNT(*) FROM login_attempts WHERE email = :e AND ip_address = :i AND attempted_at > (NOW() - INTERVAL ' . (int) $window . ' MINUTE)',
            ['e' => strtolower($login), 'i' => self::clientIp()]
        );
        return $count >= $limit;
    }

    private static function recordFailure(string $login): void
    {
        Database::insert('login_attempts', [
            'email'     => strtolower($login),
            'ip_address'=> self::clientIp(),
        ]);
    }
}